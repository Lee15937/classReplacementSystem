<?php
/**
 * Controller: UserController (Module 1 — User Identity & Course Enrollment)
 *
 * NOTE TO TEAMMATE (Edison Wong Ka Wang):
 * - The read-only IFA REST API endpoints below (apiShow, apiLecturers, apiEnrollmentsByStudent,
 *   apiEnrollmentsByCourse, apiEnrollmentCountsByCourse) are pre-built so Module 2 (Course & Subject)
 *   and Module 3 (Timetable) can consume live enrollment & ClassGroup data right away.
 * Module 1 includes user management, Factory Method account creation,
 * course/class-group enrollment, password recovery, profile and analytics.
 *
 * @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
 * @coauthor Ko Soon Lee (25WMR12907) - Pre-built IFA APIs for cross-module integration
 */

namespace App\Http\Controllers\UserModule;

use App\Http\Controllers\Controller;
use App\Factories\AdminAccountFactory;
use App\Factories\LecturerAccountFactory;
use App\Factories\StudentAccountFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use App\Models\CourseEnrollment;
use App\Models\User;
use App\Support\IfaResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class UserController extends Controller
{
    /* =========================================================================
     * Starter Web Views (Expand with your full Module 1 UI)
     * ========================================================================= */

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:admin,lecturer,student'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);
        $search = trim($filters['search'] ?? '');
        $role = $filters['role'] ?? '';
        $status = $filters['status'] ?? '';

        $query = User::with(['enrollments.course', 'enrollments.classGroup']);

        if ($search !== '') {
            // Group OR conditions so role and status apply to both search fields.
            $query->where(function ($query) use ($search) {
                $query->where('userId', 'like', '%' . $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%');
            });
        }

        if ($role !== '') {
            $query->where('role', $role);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $users = $query->orderBy('userId')->paginate(10)->withQueryString();

        return view('admin.userModule.index', compact('users', 'search', 'role', 'status'));
    }

    public function create(): View
    {
        return view('admin.userModule.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'email' => is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', 'in:admin,lecturer,student'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:active,inactive'],
            'password' => ['required', 'string', 'max:72', new \App\Rules\MaxPasswordBytes(), 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        $factory = match ($attributes['role']) {
            'admin' => new AdminAccountFactory(),
            'lecturer' => new LecturerAccountFactory(),
            'student' => new StudentAccountFactory(),
        };
        try {
            $user = $factory->provision($attributes);
        } catch (UniqueConstraintViolationException $exception) {
            if (User::where('email', $attributes['email'])->exists()) {
                throw ValidationException::withMessages(['email' => 'This email address is already registered.']);
            }
            throw $exception;
        }
        return redirect()->route('admin.users.index')->with('success', "User {$user->userId} created successfully.");
    }

    public function edit(string $id): View
    {
        return view('admin.userModule.edit', ['user' => User::findOrFail($id)]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'email' => is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', 'in:admin,lecturer,student'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:active,inactive'],
            'password' => ['nullable', 'string', 'max:72', new \App\Rules\MaxPasswordBytes(), 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        if ($request->user()->getKey() === $user->getKey()
            && ($attributes['role'] !== 'admin' || $attributes['status'] !== 'active')) {
            throw ValidationException::withMessages(['status' => 'You cannot deactivate your own account or remove your own admin access.']);
        }
        if ($attributes['role'] !== $user->role
            && ($user->enrollments()->exists() || $user->teachingTimetables()->exists())) {
            throw ValidationException::withMessages(['role' => 'This user has enrollment or teaching records. Resolve those assignments before changing their role.']);
        }
        if (empty($attributes['password'])) {
            unset($attributes['password']);
        }
        try {
            $user->update($attributes);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => 'This email address is already registered.']);
        }
        return redirect()->route('admin.users.index')->with('success', "User {$user->userId} updated successfully.");
    }

    public function lecturerDashboard(): View
    {
        $user = Auth::user();

        return view('lecturer.dashboard', [
            'user' => $user,
        ]);
    }

    public function studentDashboard(\App\Services\UserModule\StudentAppealClient $appealClient): View
    {
        $user = Auth::user()->load(['enrollments.course', 'enrollments.classGroup']);

        return view('student.dashboard', [
            'user' => $user,
            'appealSummary' => $appealClient->forCurrentStudent(),
        ]);
    }

    /* =========================================================================
     * Working IFA REST APIs (Consumed by Module 2 & Module 3 on Port 8001)
     * ========================================================================= */

    /**
     * GET /api/users/{id}
     */
    public function apiShow(Request $request, string $id): JsonResponse
    {
        if ($request->attributes->get('api_role') === 'student'
            && $request->attributes->get('api_user_id') !== $id) {
            return IfaResponse::fail('You may only access your own records.', null, $request, 403);
        }
        try {
            $user = User::find($id);
            if (!$user) {
                return IfaResponse::fail("User '{$id}' not found.", null, $request, 404);
            }

            return IfaResponse::success($user, 'User retrieved successfully.', $request, 200, 1);
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve user.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/users/lecturers
     */
    public function apiLecturers(Request $request): JsonResponse
    {
        try {
            $lecturers = User::where('role', 'lecturer')
                ->where('status', 'active')
                ->orderBy('userId')
                ->get();

            return IfaResponse::success(
                $lecturers,
                'Active lecturers retrieved successfully.',
                $request,
                200,
                $lecturers->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve lecturers.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/enrollments/student/{id}
     * Returns all course + ClassGroup enrollments for a student (Tutor Review Point #1).
     */
    public function apiEnrollmentsByStudent(Request $request, string $id): JsonResponse
    {
        if ($request->attributes->get('api_role') === 'student'
            && $request->attributes->get('api_user_id') !== $id) {
            return IfaResponse::fail('You may only access your own records.', null, $request, 403);
        }
        try {
            $enrollments = CourseEnrollment::with(['course', 'classGroup'])
                ->where('userId', $id)
                ->orderBy('enrollmentId')
                ->get();

            return IfaResponse::success(
                $enrollments,
                "Enrollments for student '{$id}' retrieved successfully.",
                $request,
                200,
                $enrollments->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve student enrollments.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/enrollments/byCourse/{courseId}
     * Consumed by Module 2 (Course & Subject) Course Detail page via EnrollmentApiClient.
     */
    public function apiEnrollmentsByCourse(Request $request, string $courseId): JsonResponse
    {
        if ($request->attributes->get('api_role') === 'student') {
            return IfaResponse::fail('Student rosters are restricted to staff.', null, $request, 403);
        }
        try {
            $enrollments = CourseEnrollment::with(['student', 'classGroup'])
                ->where('courseId', $courseId)
                ->orderBy('enrollmentId')
                ->get()
                ->map(fn (CourseEnrollment $enr) => [
                    'enrollmentId' => $enr->enrollmentId,
                    'userId' => $enr->userId,
                    'courseId' => $enr->courseId,
                    'classGroupId' => $enr->classGroupId,
                    'year' => $enr->year,
                    'semester' => $enr->semester,
                    'status' => $enr->status,
                    'student' => $enr->student ? [
                        'userId' => $enr->student->userId,
                        'name' => $enr->student->name,
                        'email' => $enr->student->email,
                    ] : null,
                    'classGroup' => $enr->classGroup ? [
                        'classGroupId' => $enr->classGroup->classGroupId,
                        'groupCode' => $enr->classGroup->groupCode,
                    ] : null,
                ]);

            return IfaResponse::success(
                $enrollments,
                "Course enrollments for '{$courseId}' retrieved successfully.",
                $request,
                200,
                $enrollments->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve course enrollments.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/enrollments/byClassGroup/{groupId}
     * Returns all students assigned to a ClassGroup for timetable clash checking (Tutor Review Point #1).
     */
    public function apiEnrollmentsByClassGroup(Request $request, string $groupId): JsonResponse
    {
        if ($request->attributes->get('api_role') === 'student') {
            return IfaResponse::fail('Student rosters are restricted to staff.', null, $request, 403);
        }
        try {
            $enrollments = CourseEnrollment::with(['student', 'course'])
                ->where('classGroupId', $groupId)
                ->orderBy('enrollmentId')
                ->get();

            return IfaResponse::success(
                $enrollments,
                "Enrollments for class group '{$groupId}' retrieved successfully.",
                $request,
                200,
                $enrollments->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve class group enrollments.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/enrollments/course-counts
     * Consumed by Module 2 (Course & Subject) Course Index page via EnrollmentApiClient.
     */
    public function apiEnrollmentCountsByCourse(Request $request): JsonResponse
    {
        try {
            $rows = CourseEnrollment::query()
                ->selectRaw('courseId, COUNT(*) as total')
                ->where('status', 'active')
                ->groupBy('courseId')
                ->get();

            $map = [];
            foreach ($rows as $row) {
                $map[$row->courseId] = [
                    'total' => (int) $row->total,
                ];
            }

            return IfaResponse::success(
                $map,
                'Course enrollment counts retrieved successfully.',
                $request,
                200,
                count($map)
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve course enrollment counts.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }
}
