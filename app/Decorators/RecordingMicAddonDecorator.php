<?php
/**
 * Design Pattern: Decorator Pattern — RecordingMicAddonDecorator (Structural)
 * Module 4: Campus Venue & Facility Allocation
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 */

namespace App\Decorators;

class RecordingMicAddonDecorator extends VenueAllocationDecorator
{
    public function getDescription(): string
    {
        return $this->wrapped->getDescription() . ' with recording mic';
    }

    public function getAddons(): array
    {
        return [...$this->wrapped->getAddons(), 'recording_mic'];
    }
}