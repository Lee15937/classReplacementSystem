<?php
/**
 * Starter Design Pattern: Concrete TimetableMediator (Behavioral)
 * Folder: app/Mediator/ (Module 3 — Choi Kah Wai)
 *
 * TODO (Choi Kah Wai - 25WMR09822):
 * Implement conflict verification across:
 *   1. Lecturer availability (Module 1 API: GET /api/users/lecturers)
 *   2. Course-Subject validity (Module 2 API: GET /api/courseSubject/{id})
 *   3. Venue availability (Module 4 API: GET /api/venues/available-slots)
 *   4. Students in the ClassGroup (Module 1 API: GET /api/enrollments/byClassGroup/{groupId})
 *
 * @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
 */

namespace App\Mediator;

class TimetableMediator implements SchedulingMediatorInterface
{
    public function checkScheduleConflicts(array $proposedSlot): array
    {
        // TODO: Implement lecturer, venue, and student ClassGroup clash checks.
        return [
            'hasClash' => false,
            'conflicts' => [],
        ];
    }
}
