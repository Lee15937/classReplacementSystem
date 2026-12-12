<?php
/**
 * Design Pattern: Decorator Pattern — ProjectorAddonDecorator (Structural)
 * Module 4: Campus Venue & Facility Allocation
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 */

namespace App\Decorators;

class ProjectorAddonDecorator extends VenueAllocationDecorator
{
    public function getDescription(): string
    {
        return $this->wrapped->getDescription() . ' with projector';
    }

    public function getAddons(): array
    {
        return [...$this->wrapped->getAddons(), 'projector'];
    }
}