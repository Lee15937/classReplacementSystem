{{--
  Starter View: Module 3 — Class Group & Timetable Scheduling
  @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
  @coauthor Ko Soon Lee (25WMR12907) - Starter scaffold
--}}
@extends('layouts.app')

@section('title', 'Timetable & Class Groups (Module 3 Starter)')
@section('header', 'Class Groups & Timetable Scheduling')
@section('breadcrumb')
    <span>Module 3</span> <span>/</span> <span>Timetables &amp; Groups</span>
@endsection

@section('content')
<div class="alert alert-warning">
    <strong>Teammate Starter Page (Choi Kah Wai · 25WMR09822):</strong>
    Seeded ClassGroups &amp; Timetables are shown below and Module 3 IFA REST APIs are live on Port 8001.
    TODO: Implement ClassGroup CRUD, Timetable assignment forms, Mediator Pattern clash checking (including ClassGroup students), and schedule views.
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Class Groups</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Group ID</th>
                    <th>Group Code</th>
                    <th>Course ID</th>
                    <th>Year / Sem</th>
                    <th>Enrolled Students</th>
                    <th>Capacity</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($classGroups as $cg)
                    <tr>
                        <td><strong>{{ $cg->classGroupId }}</strong></td>
                        <td><span class="badge badge-core">{{ $cg->groupCode }}</span></td>
                        <td>{{ $cg->courseId }}</td>
                        <td>Y{{ $cg->year }} S{{ $cg->semester }}</td>
                        <td>{{ $cg->enrollments_count }}</td>
                        <td>{{ $cg->capacity }}</td>
                        <td><span class="badge badge-active">{{ ucfirst($cg->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;">No class groups found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Scheduled Timetable Slots</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Timetable ID</th>
                    <th>Mapping</th>
                    <th>Class Group</th>
                    <th>Lecturer</th>
                    <th>Venue</th>
                    <th>Day &amp; Time</th>
                    <th>Type</th>
                </tr>
            </thead>
            <tbody>
                @forelse($timetables as $t)
                    <tr>
                        <td><strong>{{ $t->timetableId }}</strong></td>
                        <td>{{ $t->courseSubject?->course?->courseCode }} · {{ $t->courseSubject?->subject?->subjectCode }}</td>
                        <td><span class="badge badge-core">{{ $t->classGroup?->groupCode }}</span></td>
                        <td>{{ $t->lecturer?->name }}</td>
                        <td>{{ $t->venue?->venueCode }}</td>
                        <td>{{ $t->dayOfWeek }} ({{ $t->startTime }}–{{ $t->endTime }})</td>
                        <td><span class="badge badge-info">{{ $t->sessionType }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;">No timetable slots found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $timetables->links() }}</div>
</div>
@endsection
