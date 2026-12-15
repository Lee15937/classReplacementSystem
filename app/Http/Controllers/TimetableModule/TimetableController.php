<?php

/**
 * Class Group & Timetable Scheduling Controller (Web Portal & IFA REST APIs).
 *
 * @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
 */

namespace App\Http\Controllers\TimetableModule;

use App\Http\Controllers\Controller;
use App\Mediator\TimetableMediator;
use App\Models\ClassGroup;
use App\Models\CourseEnrollment;
use App\Models\Replacement;
use App\Models\Timetable;
use App\Models\User;
use App\Services\TimetableModule\SchedulingApiClient;
use App\Support\IfaResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class TimetableController extends Controller
{
    public function __construct(
        private readonly TimetableMediator $mediator,
        private readonly SchedulingApiClient $api,
    ) {}

    public function index(Request $request): View
    {
        $day = $request->query('day');
        $groupId = $request->query('classGroupId');
        $search = trim((string) $request->query('search', ''));

        $timetables = Timetable::with(['courseSubject.course', 'courseSubject.subject', 'classGroup', 'lecturer', 'venue'])
            ->when(in_array($day, ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], true),
                fn (Builder $query) => $query->where('dayOfWeek', $day))
            ->when($groupId, fn (Builder $query) => $query->where('classGroupId', $groupId))
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(fn (Builder $nested) => $nested
                    ->where('timetableId', 'like', "%{$search}%")
                    ->orWhere('courseSubjectId', 'like', "%{$search}%")
                    ->orWhere('lecturerId', 'like', "%{$search}%")
                    ->orWhere('venueId', 'like', "%{$search}%")
                    ->orWhereHas('classGroup', fn (Builder $group) => $group->where('groupCode', 'like', "%{$search}%")));
            })
            ->orderByRaw("CASE dayOfWeek WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END")
            ->orderBy('startTime')->paginate(12)->withQueryString();

        $classGroups = ClassGroup::with('course')->withCount('enrollments')->orderBy('classGroupId')->get();

        return view('admin.timetableModule.index', compact('timetables', 'classGroups', 'day', 'groupId', 'search'));
    }

    public function createGroup(): View
    {
        return view('admin.timetableModule.group-form', $this->groupFormData(new ClassGroup()));
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $this->validatedGroup($request);
        $this->assertActiveCourse($data['courseId']);
        $studentIds = $this->validatedEnrollmentIds($request, $data);

        DB::transaction(function () use ($data, $studentIds) {
            $group = new ClassGroup($data);
            $group->classGroupId = $this->nextClassGroupId();
            $group->save();
            $this->syncGroupEnrollments($group, $studentIds);
        }, 3);

        return redirect()->route('admin.timetables.index')->with('success', 'Class group created and student assignments saved.');
    }

    public function editGroup(string $classGroupId): View
    {
        $group = ClassGroup::findOrFail($classGroupId);
        return view('admin.timetableModule.group-form', $this->groupFormData($group));
    }

    public function updateGroup(Request $request, string $classGroupId): RedirectResponse
    {
        $group = ClassGroup::findOrFail($classGroupId);
        $data = $this->validatedGroup($request, $group);
        $this->assertActiveCourse($data['courseId']);
        $studentIds = $this->validatedEnrollmentIds($request, $data, $group);

        DB::transaction(function () use ($group, $data, $studentIds) {
            $group->newQuery()->whereKey($group->classGroupId)->lockForUpdate()->firstOrFail();
            if ($data['capacity'] < count($studentIds)) {
                throw ValidationException::withMessages(['capacity' => 'Capacity cannot be below the number of students selected for this update.']);
            }
            $hasEnrollments = CourseEnrollment::query()->where('classGroupId', $group->classGroupId)->exists();
            if ($hasEnrollments && ($data['courseId'] !== $group->courseId || (int) $data['year'] !== (int) $group->year || (int) $data['semester'] !== (int) $group->semester)) {
                throw ValidationException::withMessages(['courseId' => 'Course, year, and semester cannot change while this group has student enrollments.']);
            }

            $group->fill($data)->save();
            $this->syncGroupEnrollments($group, $studentIds);
        }, 3);

        return redirect()->route('admin.timetables.index')->with('success', 'Class group and student assignments updated.');
    }

    public function destroyGroup(string $classGroupId): RedirectResponse
    {
        DB::transaction(function () use ($classGroupId) {
            $group = ClassGroup::query()->whereKey($classGroupId)->lockForUpdate()->firstOrFail();

            if (Timetable::query()->where('classGroupId', $classGroupId)->exists()) {
                throw ValidationException::withMessages([
                    'classGroupId' => 'This group has scheduled classes. Remove or reassign those classes before deleting the group.',
                ]);
            }

            CourseEnrollment::query()->where('classGroupId', $classGroupId)
                ->update(['classGroupId' => null, 'updated_at' => now()]);
            $group->delete();
        }, 3);

        return redirect()->route('admin.timetables.index')->with('success', 'Class group deleted; student course enrollments were kept and unassigned.');
    }

    public function create(): View
    {
        return view('admin.timetableModule.timetable-form', $this->timetableFormData(new Timetable()));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedTimetable($request);
        $slot = $this->mediator->save($data);

        return redirect()->route('admin.timetables.index')->with('success', "Timetable slot {$slot->timetableId} was scheduled successfully.");
    }

    public function edit(string $timetableId): View
    {
        $slot = Timetable::findOrFail($timetableId);
        return view('admin.timetableModule.timetable-form', $this->timetableFormData($slot));
    }

    public function update(Request $request, string $timetableId): RedirectResponse
    {
        $slot = Timetable::findOrFail($timetableId);
        $updated = $this->mediator->save($this->validatedTimetable($request), $slot);

        return redirect()->route('admin.timetables.index')->with('success', "Timetable slot {$updated->timetableId} was updated successfully.");
    }

    public function destroy(string $timetableId): RedirectResponse
    {
        $slot = Timetable::findOrFail($timetableId);
        if (Replacement::query()->where('timetableId', $slot->timetableId)->exists()) {
            throw ValidationException::withMessages([
                'timetableId' => 'This slot is referenced by replacement requests and cannot be deleted.',
            ]);
        }

        $slot->delete();

        return redirect()->route('admin.timetables.index')->with('success', "Timetable slot {$timetableId} was deleted.");
    }

    public function lecturerTimetable(Request $request): View
    {
        $lecturerId = (string) $request->user()->userId;
        $slots = Timetable::with(['courseSubject.course', 'courseSubject.subject', 'classGroup', 'venue'])
            ->where('lecturerId', $lecturerId)
            ->when($request->query('day'), fn (Builder $query, $day) => $query->where('dayOfWeek', $day))
            ->orderByRaw("CASE dayOfWeek WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END")
            ->orderBy('startTime')->get();

        $weeklyMinutes = $slots->sum(fn (Timetable $slot) => $this->slotMinutes($slot));

        return view('lecturer.timetableModule.index', [
            'slots' => $slots,
            'weeklyMinutes' => $weeklyMinutes,
            'days' => $this->days(),
            'selectedDay' => $request->query('day'),
        ]);
    }

    public function studentTimetable(Request $request): View
    {
        $studentId = (string) $request->user()->userId;
        $groupIds = CourseEnrollment::query()->where('userId', $studentId)->where('status', 'active')
            ->whereNotNull('classGroupId')->pluck('classGroupId')->unique()->values();

        $enrolledGroups = ClassGroup::with('course')->whereIn('classGroupId', $groupIds)->orderBy('groupCode')->get();
        $courses = $enrolledGroups->pluck('course')->filter()->unique('courseId')->values();
        $requestedCourse = $request->query('courseId');
        if ($requestedCourse && !$courses->contains('courseId', $requestedCourse)) {
            abort(404);
        }
        $courseFilter = $requestedCourse ?: null;
        $visibleGroups = $enrolledGroups->when($courseFilter, fn ($groups) => $groups->where('courseId', $courseFilter)->values());
        $visibleGroupIds = $visibleGroups->pluck('classGroupId');

        $requestedGroup = $request->query('classGroupId');
        if ($requestedGroup && !$visibleGroupIds->contains($requestedGroup)) {
            abort(404);
        }

        $groupFilter = $requestedGroup ?: null;
        $slots = Timetable::with(['courseSubject.course', 'courseSubject.subject', 'classGroup', 'lecturer', 'venue'])
            ->whereIn('classGroupId', $groupFilter ? [$groupFilter] : $visibleGroupIds)
            ->orderByRaw("CASE dayOfWeek WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END")
            ->orderBy('startTime')->get();

        $days = $this->days();
        $timeRanges = $slots->map(fn (Timetable $slot) => [
            'key' => substr($slot->startTime, 0, 5).'|'.substr($slot->endTime, 0, 5),
            'start' => substr($slot->startTime, 0, 5),
            'end' => substr($slot->endTime, 0, 5),
        ])->unique('key')->sortBy('start')->values();
        $weeklyGrid = [];
        foreach ($timeRanges as $range) {
            foreach ($days as $day) {
                $weeklyGrid[$range['key']][$day] = $slots->filter(fn (Timetable $slot) =>
                    $slot->dayOfWeek === $day
                    && substr($slot->startTime, 0, 5) === $range['start']
                    && substr($slot->endTime, 0, 5) === $range['end']
                )->values();
            }
        }

        return view('student.timetableModule.index', [
            'slots' => $slots,
            'groups' => $visibleGroups,
            'courses' => $courses,
            'selectedGroup' => $groupFilter,
            'selectedCourse' => $courseFilter,
            'days' => $days,
            'timeRanges' => $timeRanges,
            'weeklyGrid' => $weeklyGrid,
        ]);
    }

    private function groupFormData(ClassGroup $group): array
    {
        $enrollments = CourseEnrollment::with(['student', 'course'])
            ->where('status', 'active')
            ->where(fn (Builder $query) => $query->whereNull('classGroupId')->orWhere('classGroupId', $group->classGroupId))
            ->when($group->exists, fn (Builder $query) => $query->where('courseId', $group->courseId)
                ->where('year', $group->year)->where('semester', $group->semester))
            ->orderBy('courseId')->orderBy('userId')->get();

        return [
            'group' => $group,
            'courses' => $this->api->courses()->where('status', 'active'),
            'enrollments' => $enrollments,
            'assignedEnrollmentIds' => $group->exists ? $group->enrollments()->where('status', 'active')->pluck('enrollmentId')->all() : [],
            'groupCount' => $group->exists ? $group->enrollments()->where('status', 'active')->count() : 0,
        ];
    }

    private function timetableFormData(Timetable $slot): array
    {
        $groups = ClassGroup::with('course')->withCount(['enrollments' => fn (Builder $query) => $query->where('status', 'active')])
            ->where('status', 'active')->orderBy('groupCode')->get();

        $mappings = $this->api->courseSubjects();
        $lecturers = $this->api->lecturers();
        $venues = $this->api->venues()->filter(fn ($venue) => ($venue['status'] ?? null) === 'available');

        return compact('slot', 'groups', 'mappings', 'lecturers', 'venues') + ['days' => $this->days()];
    }

    private function validatedGroup(Request $request, ?ClassGroup $group = null): array
    {
        return $request->validate([
            'groupCode' => ['required', 'string', 'max:30', Rule::unique('class_groups', 'groupCode')->ignore($group?->classGroupId, 'classGroupId')],
            'courseId' => ['required', 'string', 'max:20', 'exists:courses,courseId'],
            'year' => ['required', 'integer', 'min:2000', 'max:2200'],
            'semester' => ['required', 'integer', 'between:1,3'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }

    private function validatedTimetable(Request $request): array
    {
        $data = $request->validate([
            'courseSubjectId' => ['required', 'string', 'max:20', 'exists:course_subjects,courseSubjectId'],
            'classGroupId' => ['required', 'string', 'max:20', 'exists:class_groups,classGroupId'],
            'lecturerId' => ['required', 'string', 'max:20', 'exists:users,userId'],
            'venueId' => ['required', 'string', 'max:20', 'exists:venues,venueId'],
            'dayOfWeek' => ['required', Rule::in($this->days())],
            'startTime' => ['required', 'date_format:H:i', 'regex:/^(?:(?:0[89]|1[0-8]):(?:00|30)|19:00)$/'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime', 'regex:/^(?:(?:0[89]|1[0-9]):(?:00|30)|20:00)$/', 'before_or_equal:20:00'],
            'sessionType' => ['required', Rule::in(['Lecture', 'Practical', 'Tutorial'])],
        ], [
            'startTime.regex' => 'Start time must be between 8:00 AM and 7:00 PM in 30-minute intervals.',
            'endTime.regex' => 'End time must use 30-minute intervals and be no later than 8:00 PM.',
        ]);

        $startMinutes = ((int) substr($data['startTime'], 0, 2) * 60) + (int) substr($data['startTime'], 3, 2);
        $endMinutes = ((int) substr($data['endTime'], 0, 2) * 60) + (int) substr($data['endTime'], 3, 2);
        if (!in_array($endMinutes - $startMinutes, [60, 120], true)) {
            throw ValidationException::withMessages(['endTime' => 'A class must be exactly 1 or 2 hours long.']);
        }

        return $data;
    }

    private function assertActiveCourse(string $courseId): void
    {
        $course = $this->api->course($courseId);
        if (!$course || ($course['status'] ?? null) !== 'active') {
            throw ValidationException::withMessages(['courseId' => 'Choose an active course from the course module.']);
        }
    }

    private function validatedEnrollmentIds(Request $request, array $groupData, ?ClassGroup $group = null): array
    {
        $data = $request->validate(['enrollmentIds' => ['nullable', 'array'], 'enrollmentIds.*' => ['required', 'string', 'exists:course_enrollments,enrollmentId']]);
        $ids = collect($data['enrollmentIds'] ?? [])->map(fn ($id) => (string) $id)->unique()->values();
        if ($ids->count() > (int) $groupData['capacity']) {
            throw ValidationException::withMessages(['enrollmentIds' => 'The selected students exceed the group capacity.']);
        }

        $eligible = CourseEnrollment::query()->whereIn('enrollmentId', $ids)
            ->where('courseId', $groupData['courseId'])
            ->where('year', $groupData['year'])->where('semester', $groupData['semester'])
            ->where('status', 'active')
            ->where(fn (Builder $query) => $query->whereNull('classGroupId')->orWhere('classGroupId', $group?->classGroupId))
            ->count();
        if ($eligible !== $ids->count()) {
            throw ValidationException::withMessages(['enrollmentIds' => 'Every selected student must have an active enrollment in this course, year, and semester and be unassigned or already in this group.']);
        }

        return $ids->all();
    }

    private function syncGroupEnrollments(ClassGroup $group, array $enrollmentIds): void
    {
        CourseEnrollment::query()->where('classGroupId', $group->classGroupId)
            ->where('status', 'active')->whereNotIn('enrollmentId', $enrollmentIds ?: ['__none__'])
            ->update(['classGroupId' => null, 'updated_at' => now()]);

        if ($enrollmentIds) {
            CourseEnrollment::query()->whereIn('enrollmentId', $enrollmentIds)
                ->update(['classGroupId' => $group->classGroupId, 'updated_at' => now()]);
        }
    }

    private function nextClassGroupId(): string
    {
        $maximum = ClassGroup::query()->lockForUpdate()->pluck('classGroupId')
            ->map(fn (string $id) => (int) preg_replace('/\\D/', '', $id))->max() ?? 0;
        return 'CG'.str_pad((string) ($maximum + 1), 4, '0', STR_PAD_LEFT);
    }

    private function slotMinutes(Timetable $slot): int
    {
        return (strtotime($slot->endTime) - strtotime($slot->startTime)) / 60;
    }

    private function days(): array
    {
        return ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    }

    /* Read-only IFA APIs shared with Modules 2 and 5. */
    public function apiClassGroups(Request $request): JsonResponse
    {
        try {
            $groups = ClassGroup::with('course')->withCount('enrollments')->orderBy('classGroupId')->get();
            return IfaResponse::success($groups, 'Class groups retrieved successfully.', $request, 200, $groups->count());
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve class groups.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    public function apiShow(Request $request, string $id): JsonResponse
    {
        try {
            $slot = Timetable::with(['courseSubject.course', 'courseSubject.subject', 'classGroup', 'lecturer', 'venue'])->find($id);
            if (!$slot) return IfaResponse::fail("Timetable slot '{$id}' not found.", null, $request, 404);
            return IfaResponse::success($this->formatSlot($slot), 'Timetable slot retrieved successfully.', $request, 200, 1);
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve timetable slot.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    public function apiByGroup(Request $request, string $groupId): JsonResponse
    {
        try {
            $slots = Timetable::with(['courseSubject.subject', 'classGroup', 'lecturer', 'venue'])->where('classGroupId', $groupId)
                ->orderBy('timetableId')->get()->map(fn (Timetable $t) => $this->formatSlot($t));
            return IfaResponse::success($slots, "Timetables for class group '{$groupId}' retrieved successfully.", $request, 200, $slots->count());
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve class group timetables.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    public function apiByLecturer(Request $request, string $lecturerId): JsonResponse
    {
        try {
            $slots = Timetable::with(['courseSubject.subject', 'classGroup', 'lecturer', 'venue'])->where('lecturerId', $lecturerId)
                ->orderBy('timetableId')->get()->map(fn (Timetable $t) => $this->formatSlot($t));
            return IfaResponse::success($slots, "Timetables for lecturer '{$lecturerId}' retrieved successfully.", $request, 200, $slots->count());
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve lecturer timetables.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    public function apiByCourseSubject(Request $request, string $courseSubjectId): JsonResponse
    {
        try {
            $slots = Timetable::with(['classGroup', 'lecturer', 'venue'])->where('courseSubjectId', $courseSubjectId)
                ->orderBy('timetableId')->get()->map(fn (Timetable $t) => $this->formatSlot($t));
            return IfaResponse::success($slots, "Timetable slots for courseSubjectId '{$courseSubjectId}' retrieved successfully.", $request, 200, $slots->count());
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve timetable slots by courseSubjectId.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    public function apiCountsByCourseSubject(Request $request): JsonResponse
    {
        try {
            $rows = Timetable::query()->selectRaw('courseSubjectId, COUNT(*) as total')->groupBy('courseSubjectId')->get();
            $map = [];
            foreach ($rows as $row) $map[$row->courseSubjectId] = (int) $row->total;
            return IfaResponse::success($map, 'Timetable slot counts per Course-Subject retrieved successfully.', $request, 200, count($map));
        } catch (Throwable $e) {
            return IfaResponse::error('Unable to retrieve timetable counts.', $request, 500);
        } finally {
            DB::disconnect();
        }
    }

    private function formatSlot(Timetable $t): array
    {
        return [
            'timetableId' => $t->timetableId,
            'courseSubjectId' => $t->courseSubjectId,
            'classGroupId' => $t->classGroupId,
            'lecturerId' => $t->lecturerId,
            'venueId' => $t->venueId,
            'dayOfWeek' => $t->dayOfWeek,
            'startTime' => $t->startTime,
            'endTime' => $t->endTime,
            'sessionType' => $t->sessionType,
            'classGroup' => $t->classGroup ? ['classGroupId' => $t->classGroup->classGroupId, 'groupCode' => $t->classGroup->groupCode] : null,
            'lecturer' => $t->lecturer ? ['userId' => $t->lecturer->userId, 'name' => $t->lecturer->name] : null,
            'venue' => $t->venue ? ['venueId' => $t->venue->venueId, 'venueCode' => $t->venue->venueCode, 'building' => $t->venue->block] : null,
        ];
    }
}
