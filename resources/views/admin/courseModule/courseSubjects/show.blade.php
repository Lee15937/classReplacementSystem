{{--
  Course-Subject Mapping — Ant Design Detail View (Descriptions + Weekly Schedule Cards)
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', $mapping->courseSubjectId . ' — Scheduled Timetables')
@section('header', 'Curriculum Mapping · ' . $mapping->courseSubjectId)
@section('breadcrumb')
    <a href="{{ route('admin.courseSubjects.index') }}">Course-Subject Map</a> <span>/</span> <span>{{ $mapping->courseSubjectId }}</span>
@endsection
@section('header_actions')
    <a href="{{ route('admin.courseSubjects.edit', $mapping->courseSubjectId) }}" class="btn btn-primary">Edit Mapping</a>
    <a href="{{ route('admin.courseSubjects.index') }}" class="btn btn-secondary">Back to Mappings</a>
@endsection

@section('content')
<div class="ifa-bar {{ !$timetableApi['available'] ? 'offline' : '' }}">
    <div>
        <span class="ifa-status-dot"></span>
        <strong>Consumed API (Module 3):</strong>
        <code>GET /api/timetables/byCourseSubject/{{ $mapping->courseSubjectId }}</code>
        — Status <strong>{{ $timetableApi['status'] }}</strong>
        @if(!$timetableApi['available']) ({{ $timetableApi['message'] }}) @endif
    </div>
    <div class="ifa-meta">
        <span>RequestID: <code>{{ $timetableApi['requestID'] }}</code></span>
        <span>Time: <code>{{ $timetableApi['timeStamp'] }}</code></span>
    </div>
</div>

<!-- Ant Design Bordered Descriptions -->
<div class="card">
    <div class="card-header">
        <div class="card-title">Curriculum Association Summary</div>
        <span class="badge badge-info">{{ $mapping->course?->faculty ?? 'TAR UMT' }}</span>
    </div>

    <table class="ant-descriptions">
        <tbody>
            <tr>
                <th>Mapping ID</th>
                <td><span class="badge badge-navy">{{ $mapping->courseSubjectId }}</span></td>
                <th>Course</th>
                <td><span class="badge badge-info" style="margin-right:6px;">{{ $mapping->course?->courseCode }}</span> {{ $mapping->course?->courseName }}</td>
            </tr>
            <tr>
                <th>Subject</th>
                <td><span class="badge badge-core" style="margin-right:6px;">{{ $mapping->subject?->subjectCode }}</span> {{ $mapping->subject?->subjectName }}</td>
                <th>Credits / Category</th>
                <td>{{ $mapping->subject?->creditHours }} Credit Hours · {{ $mapping->subject?->category }}</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Active Weekly Timetable Sessions (Module 3 API)</div>
            <div class="card-subtitle">Live schedule sessions fetched from Port 8001</div>
        </div>
        <span class="badge badge-navy">{{ $timetableApi['available'] ? count($timetables) : 0 }} Scheduled</span>
    </div>

    @if(!$timetableApi['available'])
        <div class="alert alert-warning" style="margin-bottom:0;">
            {{ $timetableApi['message'] }}
        </div>
    @elseif(count($timetables) === 0)
        <p style="text-align:center;color:var(--text-muted);padding:28px 0;font-size:14px;">
            No timetable sessions have been scheduled yet for this Course-Subject mapping.
        </p>
    @else
        <div class="slot-grid">
            @foreach($timetables as $slot)
                @php $type = $slot['sessionType'] ?? 'Lecture'; @endphp
                <div class="slot-card type-{{ $type }}">
                    <div class="slot-header">
                        <span class="slot-day">{{ $slot['dayOfWeek'] ?? '-' }}</span>
                        <span class="badge {{ $type === 'Practical' ? 'badge-inactive' : ($type === 'Tutorial' ? 'badge-elective' : 'badge-info') }}">
                            {{ $type }}
                        </span>
                    </div>
                    <div class="slot-time">
                        {{ $slot['startTime'] ?? '' }} – {{ $slot['endTime'] ?? '' }}
                        <span style="font-weight:400;color:var(--text-muted);margin-left:6px;">({{ $slot['timetableId'] ?? '-' }})</span>
                    </div>
                    <div class="slot-meta">
                        <div><strong>Class Group:</strong> <span class="badge badge-core">{{ $slot['classGroup']['groupCode'] ?? ($slot['classGroupId'] ?? '-') }}</span></div>
                        <div><strong>Lecturer:</strong> {{ $slot['lecturer']['name'] ?? ($slot['lecturerId'] ?? '-') }}</div>
                        <div>
                            <strong>Venue:</strong> {{ $slot['venue']['venueCode'] ?? ($slot['venueId'] ?? '-') }}
                            @if(!empty($slot['venue']['building']))
                                <span style="color:var(--text-muted);">· {{ $slot['venue']['building'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
