<?php
/**
 * Design Pattern: Decorator Pattern — BaseVenueAllocation Concrete Component (Structural)
 * Module 4: Campus Venue & Facility Allocation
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