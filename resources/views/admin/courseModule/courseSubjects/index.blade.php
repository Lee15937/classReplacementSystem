{{--
  Course-Subject Mapping — TAR UMT Institutional List View
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', 'Course-Subject Mapping')
@section('header', 'Course-Subject Curriculum Mapping')
@section('breadcrumb')
    <span>Module 2</span> <span>/</span> <span>Course-Subject Mapping</span>
@endsection

@section('content')
<div class="ifa-bar {{ !$timetableApi['available'] ? 'offline' : '' }}">
    <div>
        <span class="ifa-status-dot"></span>
        <strong>Module 3 Web Service (Timetable API):</strong>
        @if($timetableApi['available'])
            Connected (Status <code>{{ $timetableApi['status'] }}</code>) · Live scheduled timetable counts loaded from Port 8001.
        @else
            {{ $timetableApi['message'] }}
        @endif
    </div>
    <div class="ifa-meta">
        <span>RequestID: <code>{{ $timetableApi['requestID'] }}</code></span>
        <span>Time: <code>{{ $timetableApi['timeStamp'] }}</code></span>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Curriculum Mappings (Course ↔ Subject)</div>
            <div class="card-subtitle">Associate TAR UMT subjects to academic programmes and inspect live scheduled timetable sessions.</div>
        </div>
        <a href="{{ route('admin.courseSubjects.create') }}" class="btn btn-crimson">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Add Mapping</span>
        </a>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('admin.courseSubjects.index') }}" class="search-bar">
            <div class="search-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search CS ID, course, or subject...">
            </div>
            <select name="courseId">
                <option value="">All Courses</option>
                @foreach($courses as $c)
                    <option value="{{ $c->courseId }}" {{ $selectedCourseId === $c->courseId ? 'selected' : '' }}>
                        {{ $c->courseId }} — {{ $c->courseCode }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;">Apply Filter</button>
            @if($search || $selectedCourseId)
                <a href="{{ route('admin.courseSubjects.index') }}" class="btn btn-secondary btn-sm" style="height:38px;padding:0 14px;">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mapping ID</th>
                    <th>Academic Course</th>
                    <th>Mapped Subject</th>
                    <th>Credits</th>
                    <th>Scheduled Slots (M3 API)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mappings as $m)
                    @php
                        $slotCount = (int) ($timetableCounts[$m->courseSubjectId] ?? 0);
                    @endphp
                    <tr>
                        <td><span class="badge badge-navy">{{ $m->courseSubjectId }}</span></td>
                        <td>
                            <div class="cell-primary">
                                <span class="badge badge-info" style="margin-right:6px;">{{ $m->course?->courseCode }}</span>
                                {{ $m->course?->courseName }}
                            </div>
                            <div class="cell-sub">{{ $m->courseId }} · {{ $m->course?->faculty }}</div>
                        </td>
                        <td>
                            <div class="cell-primary">
                                <span class="badge badge-core" style="margin-right:6px;">{{ $m->subject?->subjectCode }}</span>
                                {{ $m->subject?->subjectName }}
                            </div>
                            <div class="cell-sub">{{ $m->subjectId }} · {{ $m->subject?->category }}</div>
                        </td>
                        <td><strong>{{ $m->subject?->creditHours ?? '-' }}</strong></td>
                        <td>
                            @if($timetableApi['available'])
                                <span class="badge {{ $slotCount > 0 ? 'badge-active' : 'badge-elective' }}">
                                    {{ $slotCount }} {{ $slotCount === 1 ? 'session' : 'sessions' }}
                                </span>
                            @else
                                <span style="color:#94A3B8;font-size:0.8rem;">API offline</span>
                            @endif
                        </td>
                        <td>
                            <div class="actions-cell">
                                <a href="{{ route('admin.courseSubjects.show', $m->courseSubjectId) }}" class="btn btn-secondary btn-sm">Timetables</a>
                                <a href="{{ route('admin.courseSubjects.edit', $m->courseSubjectId) }}" class="btn btn-primary btn-sm">Edit</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:#64748B;padding:30px;">No Course-Subject mappings found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">
        {{ $mappings->links() }}
    </div>
</div>
@endsection
