<?php
/**
 * Controller: UserController (Module 1 — User Identity & Course Enrollment)
 *
 * NOTE TO TEAMMATE (Edison Wong Ka Wang):
 * - The read-only IFA REST API endpoints below (apiShow, apiLecturers, apiEnrollmentsByStudent,
 *   apiEnrollmentsByCourse, apiEnrollmentCountsByCourse) are pre-built so Module 2 (Course & Subject)
 *   and Module 3 (Timetable) can consume live enrollment & ClassGroup data right away.
 * - Your TODOs for Module 1:
 *   1. Implement User CRUD (Admin, Lecturer, Student) using the Factory Method pattern in
 *      app/Patterns/UserModule/UserAccountFactory.php.
 *   2. Implement Course & ClassGroup Enrollment management (assigning students to courses + classGroups).
 *   3. Implement Forgot Password / Email Reset workflow & Enrollment Analytics dashboard.
 *   4. Add your own Secure Coding defenses (e.g. brute-force lockout, strong password policy, audit logging).
 *
 * @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
 * @coauthor Ko Soon Lee (25WMR12907) - Pre-built IFA APIs for cross-module integration
 */

namespace App\Http\Controllers\UserModule;

use App\Http\Controllers\Controller;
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

    public function index(): View
    {
        $users = User::with(['enrollments.course', 'enrollments.classGroup'])
            ->orderBy('userId')
            ->paginate(10);

        return view('admin.userModule.index', [
            'users' => $users,
        ]);
    }

    public function lecturerDashboard(): View
    {
        $user = Auth::user();

        return view('lecturer.dashboard', [
            'user' => $user,
        ]);
    }

    public function studentDashboard(): View
    {
        $user = Auth::user()->load(['enrollments.course', 'enrollments.classGroup']);

        return view('student.dashboard', [
            'user' => $user,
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
                ->where('status', 'enrolled')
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
