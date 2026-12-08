{{-- Admin timetable and class-group workspace. Uses the shared Ant Design portal shell. --}}
@extends('layouts.app')

@section('title', 'Class Groups & Timetables')
@section('header', 'Class Groups & Timetable Scheduling')
@section('breadcrumb')<span>Operations</span><span>/</span><span>Class Groups &amp; Timetables</span>@endsection
@section('subtitle', 'Manage student group assignments and recurring weekly teaching slots.')
@section('header_actions')
    <a class="btn btn-secondary" href="{{ route('admin.timetables.groups.create') }}">Add Class Group</a>
    <a class="btn btn-primary" href="{{ route('admin.timetables.create') }}">Assign Timetable Slot</a>
@endsection

@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<section class="card">
    <div class="card-header">
        <div><div class="card-title">Class Groups</div><div class="card-subtitle">Groups connect academic enrollments to recurring classes.</div></div>
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.timetables.groups.create') }}">Create Group</a>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>Group ID</th><th>Group Code</th><th>Course</th><th>Year / Semester</th><th>Students</th><th>Capacity</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($classGroups as $group)
            <tr>
                <td><span class="badge badge-navy">{{ $group->classGroupId }}</span></td>
                <td><strong>{{ $group->groupCode }}</strong></td>
                <td>{{ $group->course?->courseCode }} · {{ $group->course?->courseName }}</td>
                <td>Year {{ $group->year }} · Semester {{ $group->semester }}</td>
                <td>{{ $group->enrollments_count }} / {{ $group->capacity }}</td>
                <td>{{ $group->capacity }}</td>
                <td><span class="badge {{ $group->status === 'active' ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($group->status) }}</span></td>
                <td><a class="btn btn-secondary btn-sm" href="{{ route('admin.timetables.groups.edit', $group->classGroupId) }}">Edit</a></td>
            </tr>
        @empty
            <tr><td colspan="8" style="text-align:center;padding:24px;">No class groups are available.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>

<section class="card">
    <div class="card-header">
        <div><div class="card-title">Weekly Teaching Slots</div><div class="card-subtitle">Clash checks cover lecturers, rooms, class groups, and their enrolled students.</div></div>
    </div>
    <form class="filter-form" method="get" action="{{ route('admin.timetables.index') }}">
        <div class="form-grid">
            <div class="form-group"><label for="search">Search</label><input id="search" type="search" name="search" value="{{ $search }}" placeholder="Slot, course-subject, lecturer, venue, or group"></div>
            <div class="form-group"><label for="day">Teaching day</label><select id="day" name="day"><option value="">All days</option>@foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $option)<option value="{{ $option }}" @selected($day === $option)>{{ $option }}</option>@endforeach</select></div>
            <div class="form-group"><label for="classGroupId">Class group</label><select id="classGroupId" name="classGroupId"><option value="">All groups</option>@foreach($classGroups as $group)<option value="{{ $group->classGroupId }}" @selected($groupId === $group->classGroupId)>{{ $group->groupCode }} ({{ $group->classGroupId }})</option>@endforeach</select></div>
            <div class="form-group" style="align-self:end;display:flex;gap:8px;"><button class="btn btn-primary" type="submit">Apply filters</button><a class="btn btn-secondary" href="{{ route('admin.timetables.index') }}">Clear</a></div>
        </div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Slot</th><th>Day &amp; Time</th><th>Course / Subject</th><th>Group</th><th>Lecturer</th><th>Venue</th><th>Type</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($timetables as $slot)
            <tr>
                <td><span class="badge badge-navy">{{ $slot->timetableId }}</span></td>
                <td>{{ $slot->dayOfWeek }}<br><strong>{{ substr($slot->startTime, 0, 5) }}–{{ substr($slot->endTime, 0, 5) }}</strong></td>
                <td>{{ $slot->courseSubject?->course?->courseCode }} · {{ $slot->courseSubject?->subject?->subjectCode }}<br><span class="text-muted">{{ $slot->courseSubjectId }}</span></td>
                <td>{{ $slot->classGroup?->groupCode }}<br><span class="text-muted">{{ $slot->classGroupId }}</span></td>
                <td>{{ $slot->lecturer?->name }}<br><span class="text-muted">{{ $slot->lecturerId }}</span></td>
                <td>{{ $slot->venue?->venueCode }}<br><span class="text-muted">{{ $slot->venue?->venueName }}</span></td>
                <td><span class="badge badge-info">{{ $slot->sessionType }}</span></td>
                <td><a class="btn btn-secondary btn-sm" href="{{ route('admin.timetables.edit', $slot->timetableId) }}">Edit</a></td>
            </tr>
        @empty
            <tr><td colspan="8" style="text-align:center;padding:24px;">No timetable slots match these filters.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pagination-wrap">{{ $timetables->links() }}</div>
</section>
@endsection
