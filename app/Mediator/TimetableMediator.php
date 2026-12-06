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

use App\Models\ClassGroup;
use App\Models\CourseEnrollment;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Venue;
use App\Services\TimetableModule\SchedulingApiClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimetableMediator implements SchedulingMediatorInterface
{
    public function __construct(private readonly SchedulingApiClient $api) {}

    /** Validate peer-module references and persist a slot atomically. */
    public function save(array $data, ?Timetable $existing = null): Timetable
    {
        $group = ClassGroup::find($data['classGroupId'] ?? '');
        if (!$group || $group->status !== 'active') {
            throw ValidationException::withMessages(['classGroupId' => 'Choose an active class group.']);
        }

        $mapping = $this->api->courseSubject((string) ($data['courseSubjectId'] ?? ''));
        if (!$mapping || (string) ($mapping['courseId'] ?? '') !== (string) $group->courseId) {
            throw ValidationException::withMessages(['courseSubjectId' => 'Choose a course-subject mapping belonging to this group’s course.']);
        }
        if (($mapping['subject']['status'] ?? null) !== 'active') {
            throw ValidationException::withMessages(['courseSubjectId' => 'The selected subject is inactive in the academic registry.']);
        }
        $course = $this->api->course((string) $group->courseId);
        if (!$course || ($course['status'] ?? null) !== 'active') {
            throw ValidationException::withMessages(['classGroupId' => 'The group’s course is not active in the academic registry.']);
        }

        $lecturers = $this->api->lecturers();
        $lecturerId = (string) ($data['lecturerId'] ?? '');
        $lecturer = $lecturers->first(fn ($user) => (string) ($user['userId'] ?? '') === $lecturerId);
        if (!$lecturer) {
            throw ValidationException::withMessages(['lecturerId' => 'Choose an active lecturer from the user module.']);
        }

        $studentRows = $this->api->enrollmentsForGroup($group->classGroupId)
            ->filter(fn ($enrollment) => ($enrollment['status'] ?? null) === 'active');
        $studentIds = $studentRows->pluck('userId')->map(fn ($id) => (string) $id)->filter()->unique()->values()->all();
        if (count($studentIds) > $group->capacity) {
            throw ValidationException::withMessages(['classGroupId' => 'The group currently exceeds its saved capacity. Update the group before scheduling it.']);
        }

        $venues = $this->api->venues();
        $venueId = (string) ($data['venueId'] ?? '');
        $venueData = $venues->first(fn ($venue) => (string) ($venue['venueId'] ?? '') === $venueId);
        if (!$venueData || ($venueData['status'] ?? null) !== 'available') {
            throw ValidationException::withMessages(['venueId' => 'Choose an available venue from the venue module.']);
        }
        if ((int) ($venueData['capacity'] ?? 0) < count($studentIds)) {
            throw ValidationException::withMessages(['venueId' => 'The venue capacity is below the class group’s enrolled student count.']);
        }

        $this->validateSlot($data);

        return DB::transaction(function () use ($data, $existing, $group, $lecturerId, $venueId, $studentIds) {
            ClassGroup::query()->whereKey($group->classGroupId)->lockForUpdate()->firstOrFail();
            $lecturer = User::query()->whereKey($lecturerId)->lockForUpdate()->first();
            $venue = Venue::query()->whereKey($venueId)->lockForUpdate()->first();
            if (!$lecturer || $lecturer->role !== 'lecturer' || $lecturer->status !== 'active') {
                throw ValidationException::withMessages(['lecturerId' => 'The lecturer is no longer active. Refresh the form and try again.']);
            }
            if (!$venue || $venue->status !== 'available') {
                throw ValidationException::withMessages(['venueId' => 'The venue is no longer available. Refresh the form and try again.']);
            }
            if ($studentIds) {
                User::query()->whereIn('userId', $studentIds)->orderBy('userId')->lockForUpdate()->get();
            }

            $conflicts = $this->findConflicts($data, $studentIds, $existing?->timetableId);
            if ($conflicts) {
                throw ValidationException::withMessages(['startTime' => implode(' ', $conflicts)]);
            }

            $slot = $existing ?? new Timetable();
            $slot->fill($data);
            if (!$existing) {
                $slot->timetableId = $this->nextTimetableId();
            }
            $slot->save();

            return $slot->load(['courseSubject.course', 'courseSubject.subject', 'classGroup', 'lecturer', 'venue']);
        }, 3);
    }

    public function checkScheduleConflicts(array $proposedSlot): array
    {
        $group = ClassGroup::find($proposedSlot['classGroupId'] ?? '');
        if (!$group) {
            return ['hasClash' => true, 'conflicts' => ['The selected class group no longer exists.']];
        }

        $studentIds = $this->api->enrollmentsForGroup($group->classGroupId)
            ->filter(fn ($enrollment) => ($enrollment['status'] ?? null) === 'active')
            ->pluck('userId')->map(fn ($id) => (string) $id)->filter()->unique()->values()->all();
        $conflicts = $this->findConflicts($proposedSlot, $studentIds, $proposedSlot['timetableId'] ?? null);

        return [
            'hasClash' => (bool) $conflicts,
            'conflicts' => $conflicts,
        ];
    }

    private function validateSlot(array $data): void
    {
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        if (!in_array($data['dayOfWeek'] ?? null, $days, true)) {
            throw ValidationException::withMessages(['dayOfWeek' => 'Choose a valid teaching day.']);
        }
        if (($data['startTime'] ?? '') >= ($data['endTime'] ?? '')) {
            throw ValidationException::withMessages(['endTime' => 'End time must be later than start time.']);
        }
        if (!in_array($data['sessionType'] ?? null, ['Lecture', 'Practical', 'Tutorial'], true)) {
            throw ValidationException::withMessages(['sessionType' => 'Choose a valid class type.']);
        }
    }

    private function findConflicts(array $slot, array $studentIds, ?string $ignoreTimetableId = null): array
    {
        $start = substr((string) $slot['startTime'], 0, 8);
        $start = strlen($start) === 5 ? $start.':00' : $start;
        $end = substr((string) $slot['endTime'], 0, 8);
        $end = strlen($end) === 5 ? $end.':00' : $end;

        $overlaps = Timetable::query()
            ->where('dayOfWeek', $slot['dayOfWeek'])
            ->where('startTime', '<', $end)
            ->where('endTime', '>', $start)
            ->when($ignoreTimetableId, fn ($query) => $query->where('timetableId', '<>', $ignoreTimetableId));

        $conflicts = [];
        if ((clone $overlaps)->where('lecturerId', $slot['lecturerId'])->exists()) {
            $conflicts[] = 'This lecturer already has a class during that time.';
        }
        if ((clone $overlaps)->where('classGroupId', $slot['classGroupId'])->exists()) {
            $conflicts[] = 'This class group already has a class during that time.';
        }
        if ((clone $overlaps)->where('venueId', $slot['venueId'])->exists()) {
            $conflicts[] = 'This venue is already reserved for a class during that time.';
        }

        if ($studentIds) {
            $otherGroupIds = CourseEnrollment::query()
                ->whereIn('userId', $studentIds)
                ->where('status', 'active')
                ->whereNotNull('classGroupId')
                ->where('classGroupId', '<>', $slot['classGroupId'])
                ->pluck('classGroupId')->unique();

            if ($otherGroupIds->isNotEmpty()) {
                $overlappingStudentGroups = (clone $overlaps)->whereIn('classGroupId', $otherGroupIds)->get();
                foreach ($overlappingStudentGroups as $otherSlot) {
                    $sharedStudents = CourseEnrollment::query()
                        ->whereIn('userId', $studentIds)
                        ->where('classGroupId', $otherSlot->classGroupId)
                        ->where('status', 'active')->count();
                    if ($sharedStudents > 0) {
                        $conflicts[] = "One or more enrolled students have a conflicting class in group {$otherSlot->classGroupId}.";
                    }
                }
            }
        }

        return array_values(array_unique($conflicts));
    }

    private function nextTimetableId(): string
    {
        $maximum = Timetable::query()->lockForUpdate()->pluck('timetableId')
            ->map(fn (string $id) => (int) preg_replace('/\\D/', '', $id))->max() ?? 0;

        return 'T'.str_pad((string) ($maximum + 1), 4, '0', STR_PAD_LEFT);
    }
}
