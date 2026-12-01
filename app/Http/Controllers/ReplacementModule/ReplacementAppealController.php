<?php
/**
 * Controller: ReplacementAppealController (Module 5 — Class Replacement & Appeal)
 *
 * NOTE TO TEAMMATE (Lee Mee Liang):
 * This is your starter controller. Your TODOs for Module 5:
 *   1. Implement Lecturer Replacement Request submission & approval lifecycle.
 *   2. Implement Student Replacement Appeal submission & Admin review workflow.
 *   3. Implement the Observer Pattern in app/Patterns/ReplacementModule/ReplacementAppealObserver.php
 *      to notify affected students/lecturers when a replacement or appeal status changes.
 *   4. Consume Module 2 (GET /api/subject/byCourseSubject/{id}), Module 3 (GET /api/timetables/{id}),
 *      and Module 4 (POST /api/venues/allocate) REST APIs via Port 8001.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 * @coauthor Ko Soon Lee (25WMR12907) - Starter scaffold
 */

namespace App\Http\Controllers\ReplacementModule;

use App\Http\Controllers\Controller;
use App\Models\Replacement;
use App\Models\ReplacementAppeal;
use App\Support\IfaResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class ReplacementAppealController extends Controller
{
    public function index(): View
    {
        $replacements = Replacement::with(['timetable.courseSubject.subject', 'requester', 'venueAllocation.venue'])
            ->orderBy('replacementId')
            ->paginate(10);

        $appeals = ReplacementAppeal::with(['replacement', 'student'])
            ->orderBy('appealId')
            ->get();

        return view('admin.replacementModule.index', [
            'replacements' => $replacements,
            'appeals' => $appeals,
        ]);
    }

    /**
     * GET /api/replacements
     */
    public function apiReplacements(Request $request): JsonResponse
    {
        try {
            $replacements = Replacement::with(['timetable', 'requester', 'venueAllocation'])
                ->orderBy('replacementId')
                ->get();

            return IfaResponse::success(
                $replacements,
                'Class replacements retrieved successfully.',
                $request,
                200,
                $replacements->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve replacements.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/replacements/{id}
     */
    public function apiShowReplacement(Request $request, string $id): JsonResponse
    {
        try {
            $replacement = Replacement::with(['timetable', 'requester', 'venueAllocation', 'appeals'])
                ->find($id);

            if (!$replacement) {
                return IfaResponse::fail("Replacement '{$id}' not found.", null, $request, 404);
            }

            return IfaResponse::success($replacement, 'Replacement retrieved successfully.', $request, 200, 1);
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve replacement.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/appeals/student/{studentId}
     */
    public function apiAppealsByStudent(Request $request, string $studentId): JsonResponse
    {
        try {
            $appeals = ReplacementAppeal::with('replacement')
                ->where('studentId', $studentId)
                ->orderBy('appealId')
                ->get();

            return IfaResponse::success(
                $appeals,
                "Appeals for student '{$studentId}' retrieved successfully.",
                $request,
                200,
                $appeals->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve student appeals.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }
}
