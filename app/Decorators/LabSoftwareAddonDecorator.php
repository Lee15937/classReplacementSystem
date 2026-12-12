<?php
/**
 * Design Pattern: Decorator Pattern — LabSoftwareAddonDecorator (Structural)
 * Module 4: Campus Venue & Facility Allocation
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 */

namespace App\Decorators;

class LabSoftwareAddonDecorator extends VenueAllocationDecorator
{
    public function getDescription(): string
    {
        return $this->wrapped->getDescription() . ' with lab software';
    }

    public function getAddons(): array
    {
        return [...$this->wrapped->getAddons(), 'lab_software'];
    }
}