<?php
/**
 * Controller: SubjectController (Web + Exposed IFA REST API)
 *
 * Delegates all business operations through CourseSubjectManagementFacade (GoF Facade).
 * Security Defenses:
 * - Server-side input validation (creditHours range 1-6, category whitelist)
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

class SubjectController extends Controller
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
        $category = $request->query('category');
        $status = $request->query('status');

        $subjects = $this->facade->getSubjectList($search, $category, $status, 10);

        return view('admin.courseModule.subjects.index', [
            'subjects' => $subjects,
            'search' => $search,
            'category' => $category,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.courseModule.subjects.create', [
            'nextSubjectId' => $this->facade->generateNextSubjectId(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subjectCode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', 'unique:subjects,subjectCode'],
            'subjectName' => ['required', 'string', 'min:3', 'max:150'],
            'creditHours' => ['required', 'integer', 'min:1', 'max:6'],
            'category' => ['required', Rule::in(['Core', 'General', 'Elective'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $subject = $this->facade->createSubject($validated);

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', "Subject {$subject->subjectId} ({$subject->subjectCode}) created successfully.");
    }

    public function edit(string $subjectId): View
    {
        $subject = $this->facade->findSubject($subjectId);
        if (!$subject) {
            abort(404, 'Subject not found.');
        }

        return view('admin.courseModule.subjects.edit', [
            'subject' => $subject,
            'activeTimetableCount' => $this->facade->countScheduledTimetablesForSubject($subjectId),
        ]);
    }

    public function update(Request $request, string $subjectId): RedirectResponse
    {
        $subject = $this->facade->findSubject($subjectId);
        if (!$subject) {
            abort(404, 'Subject not found.');
        }

        $validated = $request->validate([
            'subjectCode' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('subjects', 'subjectCode')->ignore($subject->subjectId, 'subjectId'),
            ],
            'subjectName' => ['required', 'string', 'min:3', 'max:150'],
            'creditHours' => ['required', 'integer', 'min:1', 'max:6'],
            'category' => ['required', Rule::in(['Core', 'General', 'Elective'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            $updated = $this->facade->updateSubject($subjectId, $validated);
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', "Subject {$updated->subjectId} ({$updated->subjectCode}) updated successfully.");
    }

    /* =========================================================================
     * Exposed REST API Actions (Port 8001 - IFA Compliant)
     * ========================================================================= */

    /**
     * GET /api/subjects
     */
    public function apiIndex(Request $request): JsonResponse
    {
        try {
            $subjects = $this->facade->getAllSubjects(
                $request->query('search'),
                $request->query('category'),
                $request->query('status')
            );

            return IfaResponse::success(
                $subjects,
                'Subjects retrieved successfully.',
                $request,
                200,
                $subjects->count()
            );
        } catch (Throwable $e) {
            Log::error('SubjectController::apiIndex error', ['error' => $e->getMessage()]);

            return IfaResponse::error('Unable to retrieve subjects.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/subjects/{subjectId}
     */
    public function apiShow(Request $request, string $subjectId): JsonResponse
    {
        try {
            $subject = $this->facade->findSubject($subjectId);
            if (!$subject) {
                return IfaResponse::fail("Subject '{$subjectId}' not found.", null, $request, 404);
            }

            return IfaResponse::success($subject, 'Subject retrieved successfully.', $request, 200, 1);
        } catch (Throwable $e) {
            Log::error('SubjectController::apiShow error', ['subjectId' => $subjectId, 'error' => $e->getMessage()]);

            return IfaResponse::error('Unable to retrieve subject details.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/subject/byCourseSubject/{courseSubjectId}
     * Consumed by Timetable & Class Replacement modules to display Subject name/code.
     */
    public function apiGetByCourseSubject(Request $request, string $courseSubjectId): JsonResponse
    {
        try {
            $subject = $this->facade->getSubjectByCourseSubjectId($courseSubjectId);
            if (!$subject) {
                return IfaResponse::fail(
                    "No subject found for courseSubjectId '{$courseSubjectId}'.",
                    null,
                    $request,
                    404
                );
            }

            return IfaResponse::success($subject, 'Subject resolved by CourseSubject ID.', $request, 200, 1);
        } catch (Throwable $e) {
            Log::error('SubjectController::apiGetByCourseSubject error', [
                'courseSubjectId' => $courseSubjectId,
                'error' => $e->getMessage(),
            ]);

            return IfaResponse::error('Unable to resolve subject by courseSubjectId.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * POST /api/subjects
     */
    public function apiStore(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'subjectCode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', 'unique:subjects,subjectCode'],
                'subjectName' => ['required', 'string', 'min:3', 'max:150'],
                'creditHours' => ['required', 'integer', 'min:1', 'max:6'],
                'category' => ['nullable', Rule::in(['Core', 'General', 'Elective'])],
                'status' => ['nullable', Rule::in(['active', 'inactive'])],
            ]);

            if ($validator->fails()) {
                return IfaResponse::fail(
                    'Validation failed for subject creation.',
                    $validator->errors(),
                    $request,
                    422
                );
            }

            $subject = $this->facade->createSubject($validator->validated());

            return IfaResponse::success($subject, 'Subject created successfully.', $request, 201, 1);
        } catch (Throwable $e) {
            Log::error('SubjectController::apiStore error', ['error' => $e->getMessage()]);

            return IfaResponse::error('Unable to create subject.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * PUT /api/subjects/{subjectId}
     */
    public function apiUpdate(Request $request, string $subjectId): JsonResponse
    {
        try {
            $existing = $this->facade->findSubject($subjectId);
            if (!$existing) {
                return IfaResponse::fail("Subject '{$subjectId}' not found.", null, $request, 404);
            }

            $validator = Validator::make($request->all(), [
                'subjectCode' => [
                    'required',
                    'string',
                    'max:20',
                    'regex:/^[A-Za-z0-9\-]+$/',
                    Rule::unique('subjects', 'subjectCode')->ignore($existing->subjectId, 'subjectId'),
                ],
                'subjectName' => ['required', 'string', 'min:3', 'max:150'],
                'creditHours' => ['required', 'integer', 'min:1', 'max:6'],
                'category' => ['nullable', Rule::in(['Core', 'General', 'Elective'])],
                'status' => ['nullable', Rule::in(['active', 'inactive'])],
            ]);

            if ($validator->fails()) {
                return IfaResponse::fail(
                    'Validation failed for subject update.',
                    $validator->errors(),
                    $request,
                    422
                );
            }

            try {
                $updated = $this->facade->updateSubject($subjectId, $validator->validated());
            } catch (InvalidArgumentException $e) {
                return IfaResponse::fail($e->getMessage(), ['status' => [$e->getMessage()]], $request, 409);
            }

            return IfaResponse::success($updated, 'Subject updated successfully.', $request, 200, 1);
        } catch (Throwable $e) {
            Log::error('SubjectController::apiUpdate error', ['subjectId' => $subjectId, 'error' => $e->getMessage()]);

            return IfaResponse::error('Unable to update subject.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }
}
