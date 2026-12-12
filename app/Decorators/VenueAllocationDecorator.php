<?php
/**
 * Design Pattern: Decorator Pattern — Abstract VenueAllocationDecorator (Structural)
 * Module 4: Campus Venue & Facility Allocation
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 */

namespace App\Decorators;

abstract class VenueAllocationDecorator implements AllocationComponent
{
    public function __construct(
        protected readonly AllocationComponent $wrapped
    ) {}

    public function getDescription(): string
    {
        return $this->wrapped->getDescription();
    }

    public function getAddons(): array
    {
        return $this->wrapped->getAddons();
    }
}