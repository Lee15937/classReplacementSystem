<?php

/**
 * Venue lookup, CRUD management, and replacement reservation API.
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class VenueController extends Controller
{
    public function __construct(
        private readonly VenueAvailabilityService $availability,
        private readonly ReplacementApiClient $replacementApiClient
    ) {}

    /* =========================================================================
     * Web MVC Actions (Admin Portal)
     * ========================================================================= */

    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status');

        $query = Venue::query();

        // 1. Search by ID, code, name, or location/block (matches UI item #1)
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('venueId', 'like', "%{$search}%")
                  ->orWhere('venueCode', 'like', "%{$search}%")
                  ->orWhere('block', 'like', "%{$search}%")
                  ->orWhere('venueName', 'like', "%{$search}%")
                  ->orWhere('venueType', 'like', "%{$search}%")
                  ->orWhere('amenities', 'like', "%{$search}%");
            });
        }

        // 2. Filter by status (matches UI item #2 & #3)
        if ($status) {
            $query->where('status', $status);
        }

        return view('admin.venueModule.index', [
            'venues' => $query->orderBy('venueId')->paginate(10)->withQueryString(),
            'allocations' => VenueAllocation::with(['venue', 'replacement'])
                ->orderBy('allocationId')
                ->get(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    // 4. Add Venue form (matches UI item #4: "+ Add Venue")
    public function create(): View
    {
        return view('admin.venueModule.create', [
            'nextVenueId' => $this->generateNextVenueId(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'venueCode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', 'unique:venues,venueCode'],
            'venueName' => ['required', 'string', 'min:3', 'max:120'],
            'venueType' => ['required', Rule::in(['Lecture Hall', 'Computer Lab', 'Tutorial Room'])],
            'block' => ['required', 'string', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1', 'max:65535'],
            'amenities' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['available','booked', 'maintenance', 'inactive'])],
            'maintenanceReason' => ['nullable', 'required_if:status,maintenance', 'string', 'max:500'],
        ]);

        $validated['maintenanceReason'] = $validated['status'] === 'maintenance'
        ? $validated['maintenanceReason']
        : null;

        $venue = DB::transaction(function () use ($validated): Venue {
            $validated['venueId'] = $this->generateNextVenueId();

            return Venue::create($validated);
        });

        return redirect()
            ->route('admin.venues.index')
            ->with('success', "Venue {$venue->venueId} ({$venue->venueCode}) created successfully.");
    }

    public function edit(string $venueId): View
    {
        $venue = Venue::where('venueId', $venueId)->first();
        if (! $venue) {
            abort(404, 'Venue not found.');
        }

        return view('admin.venueModule.edit', [
            'venue' => $venue,
        ]);
    }

    public function update(Request $request, string $venueId): RedirectResponse
    {
        $venue = Venue::where('venueId', $venueId)->first();
        if (! $venue) {
            abort(404, 'Venue not found.');
        }

        $validated = $request->validate([
            'venueCode' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('venues', 'venueCode')->ignore($venue->venueId, 'venueId'),
            ],
            'venueName' => ['required', 'string', 'min:3', 'max:150'],
            'venueType' => ['required', Rule::in(['Lecture Hall', 'Computer Lab', 'Tutorial Room'])],
            'block' => ['required', 'string', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status' => ['required', Rule::in(['available','booked', 'maintenance', 'inactive'])],
            'amenities' => ['nullable', 'string'],
            'maintenanceReason' => ['nullable', 'required_if:status,maintenance', 'string', 'max:500'],
        ]);

        $validated['maintenanceReason'] = $validated['status'] === 'maintenance'
        ? $validated['maintenanceReason']
        : null;

        $isBeingMadeUnavailable = in_array(
            $validated['status'],
            ['maintenance', 'inactive'],
            true
        );

        $hasUpcomingLockedAllocation = $venue->allocations()
            ->where('status', 'locked')
            ->whereDate('allocationDate', '>=', now()->toDateString())
            ->exists();

        if ($isBeingMadeUnavailable && $hasUpcomingLockedAllocation) {
            throw ValidationException::withMessages([
            'status' => 'This venue has a locked booking today or in the future. Release or reschedule the booking before changing its status.',
            ]);
        }
        $venue->update($validated);

        return redirect()
            ->route('admin.venues.index')
            ->with('success', "Venue {$venue->venueId} ({$venue->venueCode}) updated successfully.");
    }
    
    public function destroy(string $venueId): RedirectResponse
    {
        $venue = Venue::where('venueId', $venueId)->first();
        if (! $venue) {
            abort(404, 'Venue not found.');
        }

        // Prevent deletion if the venue is referenced in replacement allocations
        $hasAllocations = VenueAllocation::where('venueId', $venueId)->exists();
        if ($hasAllocations) {
            return redirect()
                ->route('admin.venues.index')
                ->with('error', "Cannot delete venue {$venue->venueId} ({$venue->venueCode}) because it has existing allocations.");
        }

        $isMaintenanceOrUnavailable = in_array(
            $venue->status,
            ['maintenance', 'inactive'],
            true
        );

        $hasAllocations = $venue->allocations()->exists();

        if ($isMaintenanceOrUnavailable || $hasAllocations) {
        return redirect()
            ->route('admin.venues.index')
            ->with(
                'error',
                "Cannot delete {$venue->venueCode}: maintenance, unavailable, or allocated venues cannot be deleted."
            );
        }

        $venueCode = $venue->venueCode;
        $venue->delete();

        return redirect()
            ->route('admin.venues.index')
            ->with('success', "Venue {$venueId} ({$venueCode}) deleted successfully.");
    }

    /* =========================================================================
     * Exposed REST API Actions
     * ========================================================================= */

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
            'addons' => ['array'],
            'addons.*' => ['string', Rule::in(['projector', 'lab_software', 'recording_mic'])],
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
                return $this->availability->allocate(
                    $replacement,
                    $data['venueId'],
                    $data['addons'] ?? []
                    );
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

    private function generateNextVenueId(): string
    {
        $latest = Venue::query()
            ->orderByDesc('venueId')
            ->lockForUpdate()
            ->first();
        $nextNumber = $latest ? ((int) preg_replace('/\D/', '', $latest->venueId)) + 1 : 1;

        return 'V' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
    
    /* =========================================================================
     * Venue Availability Matrix (Admin Portal)
     * ========================================================================= */
    public function availabilityMatrix(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = $validated['date'] ?? now()->toDateString();

        // Standard campus timetable periods in H:i format (adjust to match your team's timetable slots)
        $slots = [
            ['label' => '08:00 – 10:00', 'start' => '08:00', 'end' => '10:00'],
            ['label' => '10:00 – 12:00', 'start' => '10:00', 'end' => '12:00'],
            ['label' => '12:00 – 14:00', 'start' => '12:00', 'end' => '14:00'],
            ['label' => '14:00 – 16:00', 'start' => '14:00', 'end' => '16:00'],
            ['label' => '16:00 – 18:00', 'start' => '16:00', 'end' => '18:00'],
            ['label' => '18:00 – 20:00', 'start' => '18:00', 'end' => '20:00'],
        ];

        $venues = Venue::orderBy('venueCode')->get();

        $matrix = [];
        foreach ($venues as $venue) {
            foreach ($slots as $index => $slot) {
                $matrix[$venue->venueId][$index] = $this->availability->isAvailable(
                    $venue->venueId,
                    $date,
                    $slot['start'],
                    $slot['end']
                );
            }
        }

        return view('admin.venueModule.venueAvailability', [
            'date' => $date,
            'slots' => $slots,
            'venues' => $venues,
            'matrix' => $matrix,
        ]);
    }
}
