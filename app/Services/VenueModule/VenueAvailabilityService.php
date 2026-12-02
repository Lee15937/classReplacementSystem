<?php

/**
 * Shared availability and atomic allocation logic for campus venues.
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 */

namespace App\Services\VenueModule;

use App\Models\Replacement;
use App\Models\Timetable;
use App\Models\Venue;
use App\Models\VenueAllocation;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class VenueAvailabilityService
{
    public function isAvailable(
        string $venueId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $headcount = null,
        ?string $ignoreReplacementId = null
    ): bool {
        $venue = Venue::query()->whereKey($venueId)->lockForUpdate()->first();
        if (! $venue || $venue->status !== 'available' || ($headcount !== null && $venue->capacity < $headcount)) {
            return false;
        }

        $dayOfWeek = Carbon::parse($date)->format('l');
        $start = $this->normalizeTime($startTime);
        $end = $this->normalizeTime($endTime);

        $regularClassConflict = Timetable::query()
            ->where('venueId', $venueId)
            ->where('dayOfWeek', $dayOfWeek)
            ->where('startTime', '<', $end)
            ->where('endTime', '>', $start)
            ->exists();

        if ($regularClassConflict) {
            return false;
        }

        return ! VenueAllocation::query()
            ->where('venueId', $venueId)
            ->where('allocationDate', $date)
            ->where('status', 'locked')
            ->where('startTime', '<', $end)
            ->where('endTime', '>', $start)
            ->when(
                $ignoreReplacementId !== null,
                fn ($query) => $query->where('replacementId', '!=', $ignoreReplacementId)
            )
            ->exists();
    }

    public function allocate(Replacement $replacement, string $venueId): VenueAllocation
    {
        $replacement = Replacement::query()
            ->whereKey($replacement->replacementId)
            ->lockForUpdate()
            ->firstOrFail();

        if ($replacement->status !== 'approved') {
            throw ValidationException::withMessages([
                'replacementId' => 'A venue can only be allocated to an approved replacement.',
            ]);
        }

        if (! $this->isAvailable(
            $venueId,
            $replacement->replacementDate,
            $replacement->startTime,
            $replacement->endTime,
            $replacement->headcount,
            $replacement->replacementId
        )) {
            throw ValidationException::withMessages([
                'venueId' => 'The selected venue is unavailable, has insufficient capacity, or conflicts with another class.',
            ]);
        }

        $allocation = VenueAllocation::query()
            ->where('replacementId', $replacement->replacementId)
            ->lockForUpdate()
            ->first();

        if ($allocation) {
            $allocation->update([
                'venueId' => $venueId,
                'allocationDate' => $replacement->replacementDate,
                'startTime' => $this->normalizeTime($replacement->startTime),
                'endTime' => $this->normalizeTime($replacement->endTime),
                'status' => 'locked',
            ]);

            return $allocation->fresh();
        }

        return VenueAllocation::create([
            'allocationId' => $this->nextAllocationId(),
            'replacementId' => $replacement->replacementId,
            'venueId' => $venueId,
            'allocationDate' => $replacement->replacementDate,
            'startTime' => $this->normalizeTime($replacement->startTime),
            'endTime' => $this->normalizeTime($replacement->endTime),
            'status' => 'locked',
        ]);
    }

    public function nextAllocationId(): string
    {
        $maxNumber = VenueAllocation::query()
            ->pluck('allocationId')
            ->map(fn (string $id) => (int) preg_replace('/\D/', '', $id))
            ->max() ?? 0;

        return 'VA'.str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    private function normalizeTime(string $time): string
    {
        return Carbon::parse($time)->format('H:i:s');
    }
}
