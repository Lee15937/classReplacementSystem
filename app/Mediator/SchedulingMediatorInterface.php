<?php
/**
 * Design Pattern: Mediator Pattern Interface (Behavioral)
 * Module 3: Class Group & Timetable Scheduling
 *
 * @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
 */

namespace App\Mediator;

interface SchedulingMediatorInterface
{
    /**
     * Coordinate clash checks across lecturer, venue, and ClassGroup students.
     *
     * @return array{hasClash: bool, conflicts: array<int, string>}
     */
    public function checkScheduleConflicts(array $proposedSlot): array;
}
