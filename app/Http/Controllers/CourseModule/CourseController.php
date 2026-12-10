<?php
/**
 * Controller: CourseController (Web + Exposed IFA REST API)
 *
 * Delegates all business operations through CourseSubjectManagementFacade (GoF Facade).
 * Security Defenses:
 * - Server-side input validation & unique checks
 * - Protected by auth + role:admin (Web) and api.auth + role:admin (API) [Threat 1]
 * - Explicit DB::disconnect() inside finally blocks on all API endpoints [Threat 2]
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Http\Controllers\CourseModule;

use App\Http\Controllers\Controller;
use App\Facades\CourseSubjectManagementFacade;
use App\Support\IfaResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class CourseController extends Controller
{
    public function __construct(
        private readonly CourseSubjectManagementFacade $facade
    ) {
    }

    /* =========================================================================
     * Web MVC Actions (Port 8000 - Admin Portal)
     * ========================================================================= */

    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status');

        $payload = $this->facade->getCourseListWithEnrollments($search, $status, 10);

        return view('admin.courseModule.courses.index', [
            'courses' => $payload['courses'],
            'enrollmentCounts' => $payload['enrollmentCounts'],
            'enrollmentApi' => $payload['enrollmentApi'],
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(string $courseId): View
    {
        $payload = $this->facade->getCourseDetailsWithCurriculumAndStudents($courseId);
        if (!$payload) {
            abort(404, 'Course not found.');
        }

        return view('admin.courseModule.courses.show', $payload);
    }

    public function create(): View
    {
        return view('admin.courseModule.courses.create', [
            'nextCourseId' => $this->facade->generateNextCourseId(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'courseCode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', 'unique:courses,courseCode'],
            'courseName' => ['required', 'string', 'min:3', 'max:150'],
            'faculty' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $course = $this->facade->createCourse($validated);

        return redirect()
            ->route('admin.courses.index')
            ->with('success', "Course {$course->courseId} ({$course->courseCode}) created successfully.");
    }

    public function edit(string $courseId): View
    {
        $course = $this->facade->findCourse($courseId);
        if (!$course) {
            abort(404, 'Course not found.');
        }

        return view('admin.courseModule.courses.edit', [
            'course' => $course,
            'activeTimetableCount' => $this->facade->countScheduledTimetablesForCourse($courseId),
        ]);
    }

    public function update(Request $request, string $courseId): RedirectResponse
    {
        $course = $this->facade->findCourse($courseId);
        if (!$course) {
            abort(404, 'Course not found.');
        }

        $validated = $request->validate([
            'courseCode' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('courses', 'courseCode')->ignore($course->courseId, 'courseId'),
            ],
            'courseName' => ['required', 'string', 'min:3', 'max:150'],
            'faculty' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            $updated = $this->facade->updateCourse($courseId, $validated);
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.courses.index')
            ->with('success', "Course {$updated->courseId} ({$updated->courseCode}) updated successfully.");
    }

    /* =========================================================================
     * Exposed REST API Actions (Port 8001 - IFA Compliant)
     * ========================================================================= */

    /**
     * GET /api/courses
     */
    public function apiIndex(Request $request): JsonResponse
    {
        try {
            $courses = $this->facade->getAllCourses(
                $request->query('search'),
                $request->query('status')
            );

            return IfaResponse::success(
                $courses,
                'Courses retrieved successfully.',
                $request,
                200,
                $courses->count()
            );
        } catch (Throwable $e) {
            Log::error('CourseController::apiIndex error', ['error' => $e->getMessage()]);

            return IfaResponse::error('Unable to retrieve courses.', $request, 500);
        } finally {
            // Threat 2 Mitigation: Explicitly release DB connection after API handling.
            DB::disconnect();
        }
    }

    /**
     * GET /api/courses/{courseId}
     */
    public function apiShow(Request $request, string $courseId): JsonResponse
    {
        try {
            $course = $this->facade->findCourse($courseId);
            if (!$course) {
                return IfaResponse::fail("Course '{$courseId}' not found.", null, $request, 404);
            }

            return IfaResponse::success($course, 'Course retrieved successfully.', $request, 200, 1);
        } catch (Throwable $e) {
            Log::error('CourseController::apiShow error', ['courseId' => $courseId, 'error' => $e->getMessage()]);

            return IfaResponse::error('Unable to retrieve course details.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * POST /api/courses
     */
    public function apiStore(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'courseCode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', 'unique:courses,courseCode'],
                'courseName' => ['required', 'string', 'min:3', 'max:150'],
                'faculty' => ['nullable', 'string', 'max:100'],
                'status' => ['nullable', Rule::in(['active', 'inactive'])],
            ]);

            if ($validator->fails()) {
                return IfaResponse::fail(
                    'Validation failed for course creation.',
                    $validator->errors(),
                    $request,
                    422
                );
            }

            $course = $this->facade->createCourse($validator->validated());

            return IfaResponse::success($course, 'Course created successfully.', $request, 201, 1);
        } catch (Throwable $e) {
            Log::error('CourseController::apiStore error', ['error' => $e->getMessage()]);

            return IfaResponse::error('Unable to create course.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * PUT /api/courses/{courseId}
     */
    public function apiUpdate(Request $request, string $courseId): JsonResponse
    {
        try {
            $existing = $this->facade->findCourse($courseId);
            if (!$existing) {
                return IfaResponse::fail("Course '{$courseId}' not found.", null, $request, 404);
            }

            $validator = Validator::make($request->all(), [
                'courseCode' => [
                    'required',
                    'string',
                    'max:20',
                    'regex:/^[A-Za-z0-9\-]+$/',
                    Rule::unique('courses', 'courseCode')->ignore($existing->courseId, 'courseId'),
                ],
                'courseName' => ['required', 'string', 'min:3', 'max:150'],
                'faculty' => ['nullable', 'string', 'max:100'],
                'status' => ['nullable', Rule::in(['active', 'inactive'])],
            ]);

            if ($validator->fails()) {
                return IfaResponse::fail(
                    'Validation failed for course update.',
                    $validator->errors(),
                    $request,
                    422
                );
            }

            try {
                $updated = $this->facade->updateCourse($courseId, $validator->validated());
            } catch (InvalidArgumentException $e) {
                return IfaResponse::fail($e->getMessage(), ['status' => [$e->getMessage()]], $request, 409);
            }

            return IfaResponse::success($updated, 'Course updated successfully.', $request, 200, 1);
        } catch (Throwable $e) {
            Log::error('CourseController::apiUpdate error', ['courseId' => $courseId, 'error' => $e->getMessage()]);

            return IfaResponse::error('Unable to update course.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }
}
