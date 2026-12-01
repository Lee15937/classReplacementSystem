<?php
/**
 * Controller: TimetableController (Module 3 — Class Group & Timetable Scheduling)
 *
 * NOTE TO TEAMMATE (Choi Kah Wai):
 * - The read-only IFA REST API endpoints below (apiShow, apiByGroup, apiByLecturer,
 *   apiByCourseSubject, apiCountsByCourseSubject) are pre-built so Module 2 (Course & Subject)
 *   and Module 5 (Class Replacement & Appeal) can consume live timetable slots right away.
 * - Your TODOs for Module 3:
 *   1. Implement full ClassGroup CRUD (with student assignment via course_enrollments.classGroupId).
 *   2. Implement Timetable slot assignment & real-time clash verification (lecturer, venue,
 *      AND enrolled students in the ClassGroup — Tutor Review Point #1!).
 *   3. Implement the Mediator Pattern in app/Patterns/TimetableModule/TimetableMediator.php
 *      to coordinate validation across Module 1, Module 2, and Module 4 APIs.
 *
 * @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
 * @coauthor Ko Soon Lee (25WMR12907) - Pre-built IFA APIs for cross-module integration
 */

namespace App\Http\Controllers\TimetableModule;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use App\Models\Timetable;
use App\Support\IfaResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class TimetableController extends Controller
{
    /* =========================================================================
     * Starter Web View (Expand with your full Module 3 UI)
     * ========================================================================= */

    public function index(): View
    {
        $timetables = Timetable::with(['courseSubject.course', 'courseSubject.subject', 'classGroup', 'lecturer', 'venue'])
            ->orderBy('timetableId')
            ->paginate(10);

        $classGroups = ClassGroup::withCount('enrollments')->orderBy('classGroupId')->get();

        return view('admin.timetableModule.index', [
            'timetables' => $timetables,
            'classGroups' => $classGroups,
        ]);
    }

    /* =========================================================================
     * Working IFA REST APIs (Consumed by Module 2 & Module 5 on Port 8001)
     * ========================================================================= */

    /**
     * GET /api/classGroups
     * Returns all ClassGroups with course details and enrolled student counts.
     */
    public function apiClassGroups(Request $request): JsonResponse
    {
        try {
            $groups = ClassGroup::with('course')
                ->withCount('enrollments')
                ->orderBy('classGroupId')
                ->get();

            return IfaResponse::success(
                $groups,
                'Class groups retrieved successfully.',
                $request,
                200,
                $groups->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve class groups.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/timetables/{id}
     */
    public function apiShow(Request $request, string $id): JsonResponse
    {
        try {
            $slot = Timetable::with(['courseSubject.course', 'courseSubject.subject', 'classGroup', 'lecturer', 'venue'])
                ->find($id);

            if (!$slot) {
                return IfaResponse::fail("Timetable slot '{$id}' not found.", null, $request, 404);
            }

            return IfaResponse::success($this->formatSlot($slot), 'Timetable slot retrieved successfully.', $request, 200, 1);
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve timetable slot.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/timetables/group/{groupId}
     */
    public function apiByGroup(Request $request, string $groupId): JsonResponse
    {
        try {
            $slots = Timetable::with(['courseSubject.subject', 'classGroup', 'lecturer', 'venue'])
                ->where('classGroupId', $groupId)
                ->orderBy('timetableId')
                ->get()
                ->map(fn (Timetable $t) => $this->formatSlot($t));

            return IfaResponse::success(
                $slots,
                "Timetables for class group '{$groupId}' retrieved successfully.",
                $request,
                200,
                $slots->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve class group timetables.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/timetables/lecturer/{lecturerId}
     */
    public function apiByLecturer(Request $request, string $lecturerId): JsonResponse
    {
        try {
            $slots = Timetable::with(['courseSubject.subject', 'classGroup', 'lecturer', 'venue'])
                ->where('lecturerId', $lecturerId)
                ->orderBy('timetableId')
                ->get()
                ->map(fn (Timetable $t) => $this->formatSlot($t));

            return IfaResponse::success(
                $slots,
                "Timetables for lecturer '{$lecturerId}' retrieved successfully.",
                $request,
                200,
                $slots->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve lecturer timetables.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/timetables/byCourseSubject/{courseSubjectId}
     * Consumed by Module 2 (Course & Subject) via TimetableApiClient.
     */
    public function apiByCourseSubject(Request $request, string $courseSubjectId): JsonResponse
    {
        try {
            $slots = Timetable::with(['classGroup', 'lecturer', 'venue'])
                ->where('courseSubjectId', $courseSubjectId)
                ->orderBy('timetableId')
                ->get()
                ->map(fn (Timetable $t) => $this->formatSlot($t));

            return IfaResponse::success(
                $slots,
                "Timetable slots for courseSubjectId '{$courseSubjectId}' retrieved successfully.",
                $request,
                200,
                $slots->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve timetable slots by courseSubjectId.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/timetables/course-subject-counts
     * Consumed by Module 2 (Course & Subject) Mapping Index page via TimetableApiClient.
     */
    public function apiCountsByCourseSubject(Request $request): JsonResponse
    {
        try {
            $rows = Timetable::query()
                ->selectRaw('courseSubjectId, COUNT(*) as total')
                ->groupBy('courseSubjectId')
                ->get();

            $map = [];
            foreach ($rows as $row) {
                $map[$row->courseSubjectId] = (int) $row->total;
            }

            return IfaResponse::success(
                $map,
                'Timetable slot counts per Course-Subject retrieved successfully.',
                $request,
                200,
                count($map)
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve timetable counts.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    private function formatSlot(Timetable $t): array
    {
        return [
            'timetableId' => $t->timetableId,
            'courseSubjectId' => $t->courseSubjectId,
            'classGroupId' => $t->classGroupId,
            'lecturerId' => $t->lecturerId,
            'venueId' => $t->venueId,
            'dayOfWeek' => $t->dayOfWeek,
            'startTime' => $t->startTime,
            'endTime' => $t->endTime,
            'sessionType' => $t->sessionType,
            'classGroup' => $t->classGroup ? [
                'classGroupId' => $t->classGroup->classGroupId,
                'groupCode' => $t->classGroup->groupCode,
            ] : null,
            'lecturer' => $t->lecturer ? [
                'userId' => $t->lecturer->userId,
                'name' => $t->lecturer->name,
            ] : null,
            'venue' => $t->venue ? [
                'venueId' => $t->venue->venueId,
                'venueCode' => $t->venue->venueCode,
                'building' => $t->venue->building,
            ] : null,
        ];
    }
}
