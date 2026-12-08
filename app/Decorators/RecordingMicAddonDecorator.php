<?php
/**
 * Starter Design Pattern: Decorator Pattern (Structural)
 * Folder: app/Decorators/ (Module 4 — Gan Jue Yu)
 *
 * TODO (Gan Jue Yu - 25WMR01003):
 * Implement AllocationComponent interface, BaseVenueAllocation, and concrete decorators
 * (e.g., ProjectorAddon, LabSoftwareAddon) extending this abstract decorator.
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