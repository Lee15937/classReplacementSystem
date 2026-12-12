<?php
/**
 * Design Pattern: Decorator Pattern — AllocationComponent Interface (Structural)
 * Module 4: Campus Venue & Facility Allocation
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 */

namespace App\Decorators;

interface AllocationComponent
{
    public function getDescription(): string;

    /** @return array<int, string> */
    public function getAddons(): array;
}