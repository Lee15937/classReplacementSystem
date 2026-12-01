<?php
/**
 * Controller: VenueController (Module 4 — Campus Venue & Facility Allocation)
 *
 * NOTE TO TEAMMATE (Gan Jue Yu):
 * This is your starter controller. Your TODOs for Module 4:
 *   1. Implement full Venue CRUD (lecture halls, tutorial rooms, labs, equipment, capacity).
 *   2. Implement real-time venue slot availability checks & atomic booking allocation
 *      using pessimistic DB locking (SELECT ... FOR UPDATE) to prevent double-booking.
 *   3. Implement the Decorator Pattern in app/Patterns/VenueModule/VenueAllocationDecorator.php
 *      for dynamically attaching facility add-ons (Projector, Microphone, Lab PCs, Recording Kit).
 *   4. Consume Module 3 & Module 5 APIs to validate replacement bookings.
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 * @coauthor Ko Soon Lee (25WMR12907) - Starter scaffold
 */

namespace App\Http\Controllers\VenueModule;

use App\Http\Controllers\Controller;
use App\Models\Venue;
use App\Models\VenueAllocation;
use App\Support\IfaResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class VenueController extends Controller
{
    public function index(): View
    {
        $venues = Venue::orderBy('venueId')->paginate(10);
        $allocations = VenueAllocation::with(['venue', 'replacement'])->orderBy('allocationId')->get();

        return view('admin.venueModule.index', [
            'venues' => $venues,
            'allocations' => $allocations,
        ]);
    }

    /**
     * GET /api/venues
     */
    public function apiIndex(Request $request): JsonResponse
    {
        try {
            $venues = Venue::orderBy('venueId')->get();

            return IfaResponse::success($venues, 'Venues retrieved successfully.', $request, 200, $venues->count());
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve venues.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * GET /api/venues/available-slots
     * TODO: Filter out venues booked in timetables & venue_allocations for the requested date/time.
     */
    public function apiAvailableSlots(Request $request): JsonResponse
    {
        try {
            $venues = Venue::where('status', 'available')->orderBy('venueId')->get();

            return IfaResponse::success(
                $venues,
                'Starter endpoint: returning available venues (TODO: filter by date & time range).',
                $request,
                200,
                $venues->count()
            );
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to check available venue slots.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    /**
     * POST /api/venues/allocate
     * TODO: Implement transactional allocation with VenueAllocationDecorator add-ons.
     */
    public function apiAllocate(Request $request): JsonResponse
    {
        return IfaResponse::fail(
            'Starter stub: Gan Jue Yu to implement venue allocation with Decorator pattern & locking.',
            null,
            $request,
            501
        );
    }

    /**
     * DELETE /api/venues/release/{id}
     * TODO: Release a VenueAllocation record when a replacement is cancelled or rejected.
     */
    public function apiRelease(Request $request, string $id): JsonResponse
    {
        return IfaResponse::fail(
            "Starter stub: Gan Jue Yu to implement release logic for allocation '{$id}'.",
            null,
            $request,
            501
        );
    }
}
