<?php

/**
 * Venue lookup and replacement reservation API.
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 */

namespace App\Http\Controllers\VenueModule;

use App\Http\Controllers\Controller;
use App\Models\Replacement;
use App\Models\Venue;
use App\Models\VenueAllocation;
use App\Services\VenueModule\ReplacementApiClient;
use App\Services\VenueModule\VenueAvailabilityService;
use App\Support\IfaResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class VenueController extends Controller
{
    public function __construct(
        private readonly VenueAvailabilityService $availability,
        private readonly ReplacementApiClient $replacementApiClient
    ) {}

    public function index(): View
    {
        return view('admin.venueModule.index', [
            'venues' => Venue::orderBy('venueId')->paginate(10),
            'allocations' => VenueAllocation::with(['venue', 'replacement'])
                ->orderBy('allocationId')
                ->get(),
        ]);
    }

    public function apiIndex(Request $request): JsonResponse
    {
        try {
            $venues = Venue::orderBy('venueId')->get();

            return IfaResponse::success($venues, 'Venues retrieved successfully.', $request, 200, $venues->count());
        } catch (Throwable $exception) {
            Log::error('Unable to retrieve venues.', ['exception' => $exception->getMessage()]);

            return IfaResponse::error('Unable to retrieve venues.', $request, 500);
        }
    }

    public function apiAvailableSlots(Request $request): JsonResponse
    {
        $validator = validator($request->all(), [
            'date' => ['required', 'date'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
            'headcount' => ['nullable', 'integer', 'min:0'],
        ]);
        if ($validator->fails()) {
            return IfaResponse::fail('Invalid availability query.', $validator->errors(), $request, 422);
        }

        try {
            $data = $validator->validated();
            $venues = Venue::query()->where('status', 'available')->orderBy('venueCode')->get()
                ->filter(fn (Venue $venue) => $this->availability->isAvailable(
                    $venue->venueId,
                    $data['date'],
                    $data['startTime'],
                    $data['endTime'],
                    isset($data['headcount']) ? (int) $data['headcount'] : null
                ))
                ->values();

            return IfaResponse::success($venues, 'Available venues retrieved successfully.', $request, 200, $venues->count());
        } catch (Throwable $exception) {
            Log::error('Unable to check venue availability.', ['exception' => $exception->getMessage()]);

            return IfaResponse::error('Unable to check venue availability.', $request, 500);
        }
    }

    public function apiAllocate(Request $request): JsonResponse
    {
        $validator = validator($request->all(), [
            'replacementId' => ['required', 'string', 'exists:replacements,replacementId'],
            'venueId' => ['required', 'string', 'exists:venues,venueId'],
        ]);
        if ($validator->fails()) {
            return IfaResponse::fail('Invalid venue allocation request.', $validator->errors(), $request, 422);
        }

        $data = $validator->validated();
        $replacement = Replacement::find($data['replacementId']);
        if (! $replacement) {
            return IfaResponse::fail('Replacement request not found.', null, $request, 404);
        }
        if (! $this->mayManageReplacement($request, $replacement)) {
            return IfaResponse::fail('Forbidden. You may only manage your own replacement requests.', null, $request, 403);
        }

        try {
            $replacementDetails = $this->replacementApiClient->getReplacement($replacement->replacementId);
        } catch (Throwable $exception) {
            Log::error('Unable to verify replacement details with Module 5 API.', [
                'replacementId' => $replacement->replacementId,
                'exception' => $exception->getMessage(),
            ]);

            return IfaResponse::error('Unable to verify replacement details.', $request, 502);
        }

        $expectedVenueId = $replacementDetails['requestedVenueId']
            ?? $replacement->venueAllocation()->where('status', 'locked')->value('venueId');
        if ($replacementDetails['status'] !== 'approved'
            || $expectedVenueId !== $data['venueId']
            || $replacementDetails['timetableId'] !== $replacement->timetableId
            || $replacementDetails['replacementDate'] !== $replacement->replacementDate
            || substr($replacementDetails['startTime'], 0, 5) !== substr((string) $replacement->startTime, 0, 5)
            || substr($replacementDetails['endTime'], 0, 5) !== substr((string) $replacement->endTime, 0, 5)
            || $replacementDetails['headcount'] !== (int) $replacement->headcount) {
            return IfaResponse::fail(
                'Module 5 replacement details do not match an approved allocation request.',
                null,
                $request,
                409
            );
        }

        try {
            $allocation = DB::transaction(function () use ($replacement, $data): VenueAllocation {
                return $this->availability->allocate($replacement, $data['venueId']);
            });

            return IfaResponse::success($allocation, 'Replacement venue allocated successfully.', $request, 201, 1);
        } catch (ValidationException $exception) {
            return IfaResponse::fail('Venue allocation was rejected.', $exception->errors(), $request, 409);
        } catch (Throwable $exception) {
            Log::error('Unable to allocate replacement venue.', ['exception' => $exception->getMessage()]);

            return IfaResponse::error('Unable to allocate replacement venue.', $request, 500);
        }
    }

    public function apiRelease(Request $request, string $id): JsonResponse
    {
        try {
            $allocation = VenueAllocation::query()
                ->where('allocationId', $id)
                ->orWhere('replacementId', $id)
                ->first();
            if (! $allocation) {
                return IfaResponse::fail("Venue allocation '{$id}' not found.", null, $request, 404);
            }

            $allocation->load('replacement');
            if ($allocation->replacement && ! $this->mayManageReplacement($request, $allocation->replacement)) {
                return IfaResponse::fail('Forbidden. You may only manage your own replacement requests.', null, $request, 403);
            }

            $allocation->update(['status' => 'released']);

            return IfaResponse::success($allocation->fresh(), 'Venue allocation released successfully.', $request, 200, 1);
        } catch (Throwable $exception) {
            Log::error('Unable to release venue allocation.', ['allocationId' => $id, 'exception' => $exception->getMessage()]);

            return IfaResponse::error('Unable to release venue allocation.', $request, 500);
        }
    }

    private function mayManageReplacement(Request $request, Replacement $replacement): bool
    {
        $role = $request->attributes->get('api_role') ?? $request->user()?->role;
        $userId = $request->attributes->get('api_user_id') ?? $request->user()?->userId;

        return $role !== 'lecturer' || $replacement->requestedBy === $userId;
    }
}
