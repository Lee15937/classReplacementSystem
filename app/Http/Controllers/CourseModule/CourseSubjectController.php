<?php
/**
 * Controller: CourseSubjectController (Web + Exposed IFA REST API)
 *
 * Manages Course-Subject curriculum mappings (CS0001 format) through
 * CourseSubjectManagementFacade and consumes live timetable slot data
 * from Module 3 (Timetable Scheduling API on Port 8001).
 *
 * Security Defenses:
 * - Duplicate-pair prevention & foreign-key existence validation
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

class CourseSubjectController extends Controller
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
        $courseId = $request->query('courseId');

        $payload = $this->facade->getCourseSubjectListWithSchedules($search, $courseId, 10);

        return view('admin.courseModule.courseSubjects.index', [
            'mappings' => $payload['mappings'],
            'courses' => $payload['courses'],
            'timetableCounts' => $payload['timetableCounts'],
            'timetableApi' => $payload['timetableApi'],
            'search' => $search,
            'selectedCourseId' => $courseId,
        ]);
    }

    public function show(string $courseSubjectId): View
    {
        $payload = $this->facade->getCourseSubjectDetailsWithTimetables($courseSubjectId);
        if (!$payload) {
            abort(404, 'Course-Subject mapping not found.');
        }

        return view('admin.courseModule.courseSubjects.show', $payload);
    }

    public function create(): View
    {
        $options = $this->facade->getMappingFormOptions();

        return view('admin.courseModule.courseSubjects.create', [
            'nextMappingId' => $options['nextId'],
            'courses' => $options['courses'],
            'subjects' => $options['subjects'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'courseId' => ['required', 'string', Rule::exists('courses', 'courseId')->where('status', 'active')],
            'subjectId' => ['required', 'string', Rule::exists('subjects', 'subjectId')->where('status', 'active')],
        ], [
            'courseId.exists' => 'Selected course must exist and be active.',
            'subjectId.exists' => 'Selected subject must exist and be active.',
        ]);

        try {
            $mapping = $this->facade->createCourseSubject($validated);
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['subjectId' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.courseSubjects.index')
            ->with('success', "Mapping {$mapping->courseSubjectId} ({$mapping->courseId} ↔ {$mapping->subjectId}) created successfully.");
    }

    public function edit(string $courseSubjectId): View
    {
        $mapping = $this->facade->findCourseSubject($courseSubjectId);
        if (!$mapping) {
            abort(404, 'Course-Subject mapping not found.');
        }

        $options = $this->facade->getEditMappingFormOptions($mapping);

        return view('admin.courseModule.courseSubjects.edit', [
            'mapping' => $mapping,
            'courses' => $options['courses'],
            'subjects' => $options['subjects'],
        ]);
    }

    public function update(Request $request, string $courseSubjectId): RedirectResponse
    {
        $existing = $this->facade->findCourseSubject($courseSubjectId);
        if (!$existing) {
            abort(404, 'Course-Subject mapping not found.');
        }

        $courseRule = Rule::exists('courses', 'courseId');
        if ($request->input('courseId') !== $existing->courseId) {
            $courseRule->where('status', 'active');
        }

        $subjectRule = Rule::exists('subjects', 'subjectId');
        if ($request->input('subjectId') !== $existing->subjectId) {
            $subjectRule->where('status', 'active');
        }

        $validated = $request->validate([
            'courseId' => ['required', 'string', $courseRule],
            'subjectId' => ['required', 'string', $subjectRule],
        ], [
            'courseId.exists' => 'Only active courses can be assigned to a mapping.',
            'subjectId.exists' => 'Only active subjects can be assigned to a mapping.',
        ]);

        try {
            $updated = $this->facade->updateCourseSubject($courseSubjectId, $validated);
            if (!$updated) {
                abort(404, 'Course-Subject mapping not found.');
            }
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['subjectId' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.courseSubjects.index')
            ->with('success', "Mapping {$updated->courseSubjectId} updated successfully.");
    }

    /* =========================================================================
     * Exposed REST API Actions (Port 8001 - IFA Compliant)
     * ========================================================================= */

    /**
     * GET /api/courseSubject
     */
    public function apiIndex(Request $request): JsonResponse
    {
        try {
            $mappings = $this->facade->getAllCourseSubjects();

            return IfaResponse::success(
                $mappings,
                'Course-Subject mappings retrieved successfully.',
                $request,
                200,
                $mappings->count()
            );
        } catch (Throwable $e) {
            Log::error('CourseSubjectController::apiIndex error', ['error' => $e->getMessage()]);

            return IfaResponse::error('Unable to retrieve Course-Subject mappings.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/courseSubject/fetchCourseSubjectWithForeignKeys?courseId=C0001&subjectId=S0001
     * IMPORTANT: Registered before /api/courseSubject/{courseSubjectId} to avoid route shadowing.
     */
    public function apiFetchWithForeignKeys(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'courseId' => ['required', 'string'],
                'subjectId' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return IfaResponse::fail(
                    'Both courseId and subjectId query parameters are required.',
                    $validator->errors(),
                    $request,
                    422
                );
            }

            $mapping = $this->facade->fetchCourseSubjectByForeignKeys(
                $request->query('courseId'),
                $request->query('subjectId')
            );

            if (!$mapping) {
                return IfaResponse::fail('No Course-Subject mapping found for the given foreign keys.', null, $request, 404);
            }

            return IfaResponse::success($mapping, 'Course-Subject mapping resolved by foreign keys.', $request, 200, 1);
        } catch (Throwable $e) {
            Log::error('CourseSubjectController::apiFetchWithForeignKeys error', ['error' => $e->getMessage()]);

            return IfaResponse::error('Unable to fetch Course-Subject mapping by foreign keys.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/courseSubjects/byCourse/{courseId}
     */
    public function apiGetByCourse(Request $request, string $courseId): JsonResponse
    {
        try {
            $mappings = $this->facade->getCourseSubjectsByCourse($courseId);

            return IfaResponse::success(
                $mappings,
                "Course-Subject mappings for course '{$courseId}' retrieved successfully.",
                $request,
                200,
                $mappings->count()
            );
        } catch (Throwable $e) {
            Log::error('CourseSubjectController::apiGetByCourse error', ['courseId' => $courseId, 'error' => $e->getMessage()]);

            return IfaResponse::error('Unable to retrieve Course-Subject mappings for course.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/courseSubject/{courseSubjectId}
     */
    public function apiShow(Request $request, string $courseSubjectId): JsonResponse
    {
        try {
            $mapping = $this->facade->findCourseSubject($courseSubjectId);
            if (!$mapping) {
                return IfaResponse::fail("Course-Subject mapping '{$courseSubjectId}' not found.", null, $request, 404);
            }

            return IfaResponse::success($mapping, 'Course-Subject mapping retrieved successfully.', $request, 200, 1);
        } catch (Throwable $e) {
            Log::error('CourseSubjectController::apiShow error', [
                'courseSubjectId' => $courseSubjectId,
                'error' => $e->getMessage(),
            ]);

            return IfaResponse::error('Unable to retrieve Course-Subject mapping.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * POST /api/courseSubject
     */
    public function apiStore(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'courseId' => ['required', 'string', Rule::exists('courses', 'courseId')->where('status', 'active')],
                'subjectId' => ['required', 'string', Rule::exists('subjects', 'subjectId')->where('status', 'active')],
            ], [
                'courseId.exists' => 'Selected course must exist and be active.',
                'subjectId.exists' => 'Selected subject must exist and be active.',
            ]);

            if ($validator->fails()) {
                return IfaResponse::fail(
                    'Validation failed for Course-Subject mapping.',
                    $validator->errors(),
                    $request,
                    422
                );
            }

            try {
                $mapping = $this->facade->createCourseSubject($validator->validated());
            } catch (InvalidArgumentException $e) {
                return IfaResponse::fail($e->getMessage(), ['subjectId' => [$e->getMessage()]], $request, 409);
            }

            return IfaResponse::success($mapping, 'Course-Subject mapping created successfully.', $request, 201, 1);
        } catch (Throwable $e) {
            Log::error('CourseSubjectController::apiStore error', ['error' => $e->getMessage()]);

            return IfaResponse::error('Unable to create Course-Subject mapping.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * PUT /api/courseSubject/{courseSubjectId}
     */
    public function apiUpdate(Request $request, string $courseSubjectId): JsonResponse
    {
        try {
            $existing = $this->facade->findCourseSubject($courseSubjectId);
            if (!$existing) {
                return IfaResponse::fail("Course-Subject mapping '{$courseSubjectId}' not found.", null, $request, 404);
            }

            $courseRule = Rule::exists('courses', 'courseId');
            if ($request->input('courseId') !== $existing->courseId) {
                $courseRule->where('status', 'active');
            }

            $subjectRule = Rule::exists('subjects', 'subjectId');
            if ($request->input('subjectId') !== $existing->subjectId) {
                $subjectRule->where('status', 'active');
            }

            $validator = Validator::make($request->all(), [
                'courseId' => ['required', 'string', $courseRule],
                'subjectId' => ['required', 'string', $subjectRule],
            ], [
                'courseId.exists' => 'Only active courses can be assigned to a mapping.',
                'subjectId.exists' => 'Only active subjects can be assigned to a mapping.',
            ]);

            if ($validator->fails()) {
                return IfaResponse::fail(
                    'Validation failed for Course-Subject update.',
                    $validator->errors(),
                    $request,
                    422
                );
            }

            try {
                $updated = $this->facade->updateCourseSubject($courseSubjectId, $validator->validated());
            } catch (InvalidArgumentException $e) {
                return IfaResponse::fail($e->getMessage(), ['subjectId' => [$e->getMessage()]], $request, 409);
            }

            return IfaResponse::success($updated, 'Course-Subject mapping updated successfully.', $request, 200, 1);
        } catch (Throwable $e) {
            Log::error('CourseSubjectController::apiUpdate error', [
                'courseSubjectId' => $courseSubjectId,
                'error' => $e->getMessage(),
            ]);

            return IfaResponse::error('Unable to update Course-Subject mapping.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }
}
