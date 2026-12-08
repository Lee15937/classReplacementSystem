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

class BaseVenueAllocation implements AllocationComponent
{
    public function getDescription(): string
    {
        return 'Venue allocation';
    }

    public function getAddons(): array
    {
        return [];
    }
}