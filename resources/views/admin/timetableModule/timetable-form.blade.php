@extends('layouts.app')

@section('title', $slot->exists ? 'Edit Timetable Slot' : 'Assign Timetable Slot')
@section('header', $slot->exists ? 'Edit Timetable Slot' : 'Assign Timetable Slot')
@section('breadcrumb')<a href="{{ route('admin.timetables.index') }}">Class Groups &amp; Timetables</a><span>/</span><span>{{ $slot->exists ? $slot->timetableId : 'New Slot' }}</span>@endsection
@section('content')
<section class="card form-card">
    <div class="card-header"><div><div class="card-title">Recurring Weekly Class</div><div class="card-subtitle">The scheduler checks lecturers, venues, groups, and enrolled students before saving.</div></div></div>
    <form method="post" action="{{ $slot->exists ? route('admin.timetables.update', $slot->timetableId) : route('admin.timetables.store') }}">
        @csrf @if($slot->exists) @method('put') @endif
        <div class="form-grid">
            <div class="form-group"><label for="classGroupId">Class group <span class="req">*</span></label><select id="classGroupId" name="classGroupId" required><option value="">Choose a class group</option>@foreach($groups as $group)<option value="{{ $group->classGroupId }}" data-course="{{ $group->courseId }}" @selected(old('classGroupId', $slot->classGroupId) === $group->classGroupId)>{{ $group->groupCode }} — {{ $group->course?->courseCode }} ({{ $group->enrollments_count }} students)</option>@endforeach</select></div>
            <div class="form-group"><label for="courseSubjectId">Course-subject <span class="req">*</span></label><select id="courseSubjectId" name="courseSubjectId" required><option value="">Choose a subject mapping</option>@foreach($mappings as $mapping)<option value="{{ $mapping['courseSubjectId'] }}" data-course="{{ $mapping['courseId'] ?? '' }}" @selected(old('courseSubjectId', $slot->courseSubjectId) === $mapping['courseSubjectId'])>{{ $mapping['course']['courseCode'] ?? $mapping['courseId'] }} · {{ $mapping['subject']['subjectCode'] ?? $mapping['subjectId'] }} — {{ $mapping['subject']['subjectName'] ?? '' }} ({{ $mapping['courseSubjectId'] }})</option>@endforeach</select></div>
            <div class="form-group"><label for="lecturerId">Lecturer <span class="req">*</span></label><select id="lecturerId" name="lecturerId" required><option value="">Choose a lecturer</option>@foreach($lecturers as $lecturer)<option value="{{ $lecturer['userId'] }}" @selected(old('lecturerId', $slot->lecturerId) === $lecturer['userId'])>{{ $lecturer['name'] }} ({{ $lecturer['userId'] }})</option>@endforeach</select></div>
            <div class="form-group"><label for="venueId">Venue <span class="req">*</span></label><select id="venueId" name="venueId" required><option value="">Choose a venue</option>@foreach($venues as $venue)<option value="{{ $venue['venueId'] }}" @selected(old('venueId', $slot->venueId) === $venue['venueId'])>{{ $venue['venueCode'] }} · {{ $venue['venueName'] }} (capacity {{ $venue['capacity'] }})</option>@endforeach</select></div>
            <div class="form-group"><label for="dayOfWeek">Day <span class="req">*</span></label><select id="dayOfWeek" name="dayOfWeek" required>@foreach($days as $day)<option value="{{ $day }}" @selected(old('dayOfWeek', $slot->dayOfWeek) === $day)>{{ $day }}</option>@endforeach</select></div>
            <div class="form-group"><label for="sessionType">Session type <span class="req">*</span></label><select id="sessionType" name="sessionType" required>@foreach(['Lecture','Practical','Tutorial'] as $type)<option value="{{ $type }}" @selected(old('sessionType', $slot->sessionType ?: 'Lecture') === $type)>{{ $type }}</option>@endforeach</select></div>
            <div class="form-group"><label for="startTime">Start time <span class="req">*</span></label><input id="startTime" name="startTime" type="time" min="08:00" max="21:30" step="1800" required value="{{ old('startTime', $slot->startTime ? substr($slot->startTime, 0, 5) : '') }}"><small>Classes can start from 8:00 AM, in 30-minute intervals.</small></div>
            <div class="form-group"><label for="endTime">End time <span class="req">*</span></label><input id="endTime" name="endTime" type="time" min="08:00" max="22:00" step="1800" required value="{{ old('endTime', $slot->endTime ? substr($slot->endTime, 0, 5) : '') }}"><small>End time must use a 30-minute interval and be no later than 10:00 PM.</small></div>
        </div>
        @if($errors->any())<div class="alert alert-danger"><div><strong>The slot could not be saved:</strong><ul class="alert-list">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
        <div style="display:flex;gap:8px;"><button class="btn btn-primary" type="submit">{{ $slot->exists ? 'Save Changes' : 'Schedule Class' }}</button><a class="btn btn-secondary" href="{{ route('admin.timetables.index') }}">Cancel</a></div>
    </form>
    @if($slot->exists)
        <form method="post" action="{{ route('admin.timetables.destroy', $slot->timetableId) }}" style="margin-top:12px;" data-confirm-title="Delete timetable slot" data-confirm-message="Delete timetable slot {{ $slot->timetableId }}? Replacement requests linked to it must be resolved separately.">
            @csrf @method('delete')
            <button class="btn btn-danger" type="submit">Delete Timetable Slot</button>
        </form>
    @endif
</section>
<script>
(() => {
    const group = document.getElementById('classGroupId');
    const subject = document.getElementById('courseSubjectId');
    const filter = () => {
        const courseId = group.selectedOptions[0]?.dataset.course;
        for (const option of [...subject.options].slice(1)) {
            const visible = !courseId || option.dataset.course === courseId;
            option.hidden = !visible;
            option.disabled = !visible;
            if (!visible && option.selected) subject.value = '';
        }
    };
    group.addEventListener('change', filter);
    filter();
})();
</script>
@endsection
