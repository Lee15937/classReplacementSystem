@extends('layouts.app')

@section('title', 'My Class Timetable')
@section('header', 'My Weekly Class Timetable')
@section('breadcrumb')<span>Student Portal</span><span>/</span><span>Weekly Timetable</span>@endsection
@section('subtitle', 'Your weekly schedule is based on your active course and class-group enrollments.')
@section('content')
<section class="card">
    <form class="filter-form" method="get">
        <div class="form-grid">
            <div class="form-group">
                <label for="courseId">Course</label>
                <select id="courseId" name="courseId" onchange="document.getElementById('classGroupId').value=''">
                    <option value="">All my courses</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->courseId }}" @selected($selectedCourse === $course->courseId)>{{ $course->courseCode }} · {{ $course->courseName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="classGroupId">Class group</label>
                <select id="classGroupId" name="classGroupId">
                    <option value="">All my groups</option>
                    @foreach($groups as $group)
                        <option value="{{ $group->classGroupId }}" @selected($selectedGroup === $group->classGroupId)>{{ $group->groupCode }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="align-self:end">
                <button class="btn btn-primary" type="submit">Apply Filters</button>
                <a class="btn btn-secondary" href="{{ route('student.timetable') }}">Clear</a>
            </div>
        </div>
    </form>

    <div class="table-wrap">
        <table class="weekly-timetable">
            <thead><tr><th>Time</th>@foreach($days as $day)<th>{{ $day }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($timeRanges as $range)
                <tr>
                    <th scope="row">{{ $range['start'] }}–{{ $range['end'] }}</th>
                    @foreach($days as $day)
                        <td>
                            @foreach($weeklyGrid[$range['key']][$day] ?? [] as $slot)
                                <article class="timetable-cell">
                                    <strong>{{ $slot->courseSubject?->subject?->subjectCode }}</strong>
                                    <span>{{ $slot->courseSubject?->subject?->subjectName }}</span>
                                    <small>{{ $slot->classGroup?->groupCode }} · {{ $slot->sessionType }}</small>
                                    <small>{{ $slot->lecturer?->name }} · {{ $slot->venue?->venueCode }}</small>
                                </article>
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:24px;">No classes are scheduled for your selected courses or groups.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
<style>
    .weekly-timetable { min-width: 900px; }
    .weekly-timetable th:first-child { min-width: 110px; }
    .weekly-timetable td { min-width: 150px; height: 92px; vertical-align: top; }
    .timetable-cell { display: grid; gap: 3px; padding: 8px; border-radius: 8px; background: #eef4fb; color: #18324f; }
    .timetable-cell span, .timetable-cell small { font-size: .78rem; }
</style>
@endsection
