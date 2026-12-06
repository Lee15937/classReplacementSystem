@extends('layouts.app')

@section('title', 'My Class Timetable')
@section('header', 'My Weekly Class Timetable')
@section('breadcrumb')<span>Student Portal</span><span>/</span><span>Weekly Timetable</span>@endsection
@section('subtitle', 'Your schedule is based on your active course and class-group enrollments.')
@section('content')
<section class="card">
    <form class="filter-form" method="get">
        <div class="form-grid">
            <div class="form-group"><label for="classGroupId">Class group</label><select id="classGroupId" name="classGroupId"><option value="">All my groups</option>@foreach($groups as $group)<option value="{{ $group->classGroupId }}" @selected($selectedGroup === $group->classGroupId)>{{ $group->groupCode }}</option>@endforeach</select></div>
            <div class="form-group"><label for="courseSubjectId">Course-subject ID</label><input id="courseSubjectId" name="courseSubjectId" value="{{ $selectedCourseSubject }}" placeholder="For example CS0001"></div>
            <div class="form-group"><label for="day">Day</label><select id="day" name="day"><option value="">All days</option>@foreach($days as $day)<option value="{{ $day }}" @selected($selectedDay === $day)>{{ $day }}</option>@endforeach</select></div>
            <div class="form-group" style="align-self:end"><button class="btn btn-primary">Apply Filters</button> <a class="btn btn-secondary" href="{{ route('student.timetable') }}">Clear</a></div>
        </div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Day</th><th>Time</th><th>Course / Subject</th><th>Group</th><th>Lecturer</th><th>Venue</th><th>Session</th></tr></thead><tbody>
    @forelse($slots as $slot)<tr><td>{{ $slot->dayOfWeek }}</td><td>{{ substr($slot->startTime,0,5) }}–{{ substr($slot->endTime,0,5) }}</td><td>{{ $slot->courseSubject?->course?->courseCode }} · {{ $slot->courseSubject?->subject?->subjectCode }}</td><td>{{ $slot->classGroup?->groupCode }}</td><td>{{ $slot->lecturer?->name }}</td><td>{{ $slot->venue?->venueCode }}</td><td>{{ $slot->sessionType }}</td></tr>
    @empty<tr><td colspan="7" style="text-align:center;padding:24px;">No classes found for the selected filters.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
