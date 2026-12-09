@extends('layouts.app')

@section('title', $group->exists ? 'Edit Class Group' : 'Create Class Group')
@section('header', $group->exists ? 'Edit Class Group' : 'Create Class Group')
@section('breadcrumb')<a href="{{ route('admin.timetables.index') }}">Class Groups &amp; Timetables</a><span>/</span><span>{{ $group->exists ? $group->classGroupId : 'New Group' }}</span>@endsection
@section('content')
<section class="card form-card">
    <div class="card-header"><div><div class="card-title">Group Details</div><div class="card-subtitle">Students can only be assigned from active enrollments in the same course and term.</div></div></div>
    <form method="post" action="{{ $group->exists ? route('admin.timetables.groups.update', $group->classGroupId) : route('admin.timetables.groups.store') }}">
        @csrf @if($group->exists) @method('put') @endif
        <div class="form-grid">
            <div class="form-group"><label for="groupCode">Group code <span class="req">*</span></label><input id="groupCode" name="groupCode" type="text" maxlength="30" required value="{{ old('groupCode', $group->groupCode) }}" placeholder="RSD3S2G5"></div>
            <div class="form-group"><label for="courseId">Course <span class="req">*</span></label><select id="courseId" name="courseId" required><option value="">Choose a course</option>@foreach($courses as $course)<option value="{{ $course['courseId'] }}" @selected(old('courseId', $group->courseId) === $course['courseId'])>{{ $course['courseCode'] ?? $course['courseId'] }} · {{ $course['courseName'] ?? '' }}</option>@endforeach</select></div>
            <div class="form-group"><label for="year">Academic year <span class="req">*</span></label><input id="year" name="year" type="number" min="2000" max="2200" required value="{{ old('year', $group->year ?: now()->year) }}"></div>
            <div class="form-group"><label for="semester">Semester <span class="req">*</span></label><select id="semester" name="semester" required>@foreach([1,2,3] as $semester)<option value="{{ $semester }}" @selected((string)old('semester', $group->semester ?: 1) === (string)$semester)>Semester {{ $semester }}</option>@endforeach</select></div>
            <div class="form-group"><label for="capacity">Capacity <span class="req">*</span></label><input id="capacity" name="capacity" type="number" min="1" max="500" required value="{{ old('capacity', $group->capacity ?: 30) }}"><small>Cannot be lower than the current assigned student count ({{ $groupCount }}).</small></div>
            <div class="form-group"><label for="status">Status</label><select id="status" name="status"><option value="active" @selected(old('status', $group->status ?: 'active') === 'active')>Active</option><option value="inactive" @selected(old('status', $group->status) === 'inactive')>Inactive</option></select></div>
        </div>

        <div class="form-group">
            <label>Assign active student enrollments</label>
            <p class="card-subtitle">Choose students whose enrollment matches this group’s course, year, and semester. Assignments already in another group are locked.</p>
            <div id="enrollmentList" class="table-wrap"><table>
                <thead><tr><th>Assign</th><th>Student</th><th>Student ID</th><th>Course</th><th>Year / Semester</th></tr></thead>
                <tbody>
                @forelse($enrollments as $enrollment)
                    <tr class="enrollment-row" data-course="{{ $enrollment->courseId }}" data-year="{{ $enrollment->year }}" data-semester="{{ $enrollment->semester }}">
                        <td><input type="checkbox" name="enrollmentIds[]" value="{{ $enrollment->enrollmentId }}" @checked(in_array($enrollment->enrollmentId, old('enrollmentIds', $assignedEnrollmentIds), true))></td>
                        <td>{{ $enrollment->student?->name }}</td><td>{{ $enrollment->userId }}</td>
                        <td>{{ $enrollment->course?->courseCode }} · {{ $enrollment->courseId }}</td><td>{{ $enrollment->year }} / {{ $enrollment->semester }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;padding:18px;">No unassigned active enrollments are available.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>

        @if($errors->any())<div class="alert alert-danger"><div><strong>Please fix these fields:</strong><ul class="alert-list">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
        <div style="display:flex;gap:8px;"><button class="btn btn-primary" type="submit">{{ $group->exists ? 'Save Changes' : 'Create Group' }}</button><a class="btn btn-secondary" href="{{ route('admin.timetables.index') }}">Cancel</a></div>
    </form>
    @if($group->exists)
        <form method="post" action="{{ route('admin.timetables.groups.destroy', $group->classGroupId) }}" style="margin-top:12px;" data-confirm-title="Delete class group" data-confirm-message="Delete class group {{ $group->classGroupId }}? Its student enrollments will be kept but unassigned.">
            @csrf @method('delete')
            <button class="btn btn-danger" type="submit">Delete Class Group</button>
        </form>
    @endif
</section>
<script>
(() => {
    const course = document.getElementById('courseId');
    const year = document.getElementById('year');
    const semester = document.getElementById('semester');
    const rows = [...document.querySelectorAll('.enrollment-row')];
    const filter = () => rows.forEach(row => {
        const match = row.dataset.course === course.value && row.dataset.year === year.value && row.dataset.semester === semester.value;
        row.hidden = !match;
        if (!match) row.querySelector('input').checked = false;
    });
    [course, year, semester].forEach(control => control.addEventListener('change', filter));
    filter();
})();
</script>
@endsection
