@extends('layouts.app')

@section('title', 'My Teaching Timetable')
@section('header', 'My Teaching Timetable')
@section('breadcrumb')<span>Lecturer Portal</span><span>/</span><span>Weekly Timetable</span>@endsection
@section('subtitle', 'Your recurring teaching schedule and weekly contact hours.')
@section('content')
<section class="card">
    <div class="card-header"><div><div class="card-title">Weekly teaching load</div><div class="card-subtitle">{{ intdiv($weeklyMinutes, 60) }} hours {{ $weeklyMinutes % 60 }} minutes per week</div></div></div>
    <form class="filter-form" method="get"><div class="form-grid"><div class="form-group"><label for="day">Filter by day</label><select id="day" name="day"><option value="">All teaching days</option>@foreach($days as $day)<option value="{{ $day }}" @selected($selectedDay === $day)>{{ $day }}</option>@endforeach</select></div><div class="form-group" style="align-self:end"><button class="btn btn-primary">Apply</button> <a class="btn btn-secondary" href="{{ route('lecturer.timetable') }}">Clear</a></div></div></form>
    <div class="table-wrap"><table><thead><tr><th>Day</th><th>Time</th><th>Course / Subject</th><th>Group</th><th>Venue</th><th>Session</th></tr></thead><tbody>
    @forelse($slots as $slot)<tr><td>{{ $slot->dayOfWeek }}</td><td>{{ substr($slot->startTime,0,5) }}–{{ substr($slot->endTime,0,5) }}</td><td>{{ $slot->courseSubject?->course?->courseCode }} · {{ $slot->courseSubject?->subject?->subjectCode }}</td><td>{{ $slot->classGroup?->groupCode }}</td><td>{{ $slot->venue?->venueCode }}</td><td>{{ $slot->sessionType }}</td></tr>
    @empty<tr><td colspan="6" style="text-align:center;padding:24px;">No teaching slots are assigned to your account.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
