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
use App\Decorators\BaseVenueAllocation;
use App\Decorators\LabSoftwareAddonDecorator;
use App\Decorators\ProjectorAddonDecorator;
use App\Decorators\RecordingMicAddonDecorator;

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

    public function allocate(
        Replacement $replacement,
        string $venueId,
        array $addons = []
    ): VenueAllocation {
            $resolvedAddons = $this->decorateAddons($addons);
            
            $replacement = Replacement::query()
            ->whereKey($replacement->replacementId)
            ->lockForUpdate()
            ->firstOrFail();

            if ($replacement->status !== 'approved') {
                throw ValidationException::withMessages([
                    'replacementId' => 'A venue can only be allocated to an approved replacement.',
                ]);
            }
            
            $venue = Venue::query()->whereKey($venueId)->first();
                
            if (! $venue) {
                throw ValidationException::withMessages([
                    'venueId' => 'The selected venue does not exist.',
                ]);                
            }
                
            $requiredAmenities = [
                'projector' => 'projector',
                'lab_software' => 'lab software',
                'recording_mic' => 'microphone',
            ];
                
            $venueAmenities = strtolower((string) $venue->amenities);
                
            foreach ($resolvedAddons as $addon) {
                if (! str_contains($venueAmenities, $requiredAmenities[$addon])) {
                    throw ValidationException::withMessages([
                        'addons' => "The selected venue does not provide the requested {$addon} add-on.",
                    ]);
                }
            }

            if (! $this->isAvailable(
                $venueId,$replacement->replacementDate,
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

                $allocationData = [
                    'venueId' => $venueId,
                    'allocationDate' => $replacement->replacementDate,
                    'startTime' => $this->normalizeTime($replacement->startTime),
                    'endTime' => $this->normalizeTime($replacement->endTime),
                    'status' => 'locked',
                    'addons' => $resolvedAddons,
                ];
                
                if ($allocation) {
                    $allocation->update($allocationData);
                    
                    return $allocation->fresh();
                }
                
                return VenueAllocation::create(array_merge([
                    'allocationId' => $this->nextAllocationId(),
                    'replacementId' => $replacement->replacementId,
                ], $allocationData));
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
    
    private function decorateAddons(array $addons): array
    {
        $component = new BaseVenueAllocation();
        
        foreach (array_unique($addons) as $addon) {
            $component = match ($addon) {
                'projector' => new ProjectorAddonDecorator($component),
                'lab_software' => new LabSoftwareAddonDecorator($component),
                'recording_mic' => new RecordingMicAddonDecorator($component),
                default => throw ValidationException::withMessages([
                    'addons' => 'Unsupported venue add-on.',
                ]),
            };
    }

    return array_values($component->getAddons());
}
}
