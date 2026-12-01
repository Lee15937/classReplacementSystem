{{--
  Course-Subject Mapping — Detail View (Visual Timetable Session Cards from Module 3 API)
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', $mapping->courseSubjectId . ' — Scheduled Timetables')
@section('header', 'Curriculum Mapping · ' . $mapping->courseSubjectId)
@section('breadcrumb')
    <a href="{{ route('admin.courseSubjects.index') }}">Course-Subject Map</a> <span>/</span> <span>{{ $mapping->courseSubjectId }}</span>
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

<div class="hero-banner">
    <div>
        <div class="hero-eyebrow">{{ $mapping->courseSubjectId }} · {{ $mapping->course?->faculty ?? 'TAR UMT' }} Curriculum Link</div>
        <div class="hero-title">{{ $mapping->course?->courseCode }} ↔ {{ $mapping->subject?->subjectCode }} · {{ $mapping->subject?->subjectName }}</div>
        <p class="hero-desc">
            Programme: {{ $mapping->course?->courseName }} &nbsp;|&nbsp;
            {{ $mapping->subject?->creditHours }} Credit Hours ({{ $mapping->subject?->category }})
        </p>
    </div>
    <div class="hero-actions">
        <a href="{{ route('admin.courseSubjects.edit', $mapping->courseSubjectId) }}" class="btn btn-crimson">Edit Mapping</a>
        <a href="{{ route('admin.courseSubjects.index') }}" class="btn btn-ghost">← All Mappings</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Active Weekly Timetable Sessions</div>
            <div class="card-subtitle">Live schedule sessions fetched from Module 3 Timetable REST API on Port 8001</div>
        </div>
        <span class="badge badge-navy">{{ $timetableApi['available'] ? count($timetables) : 0 }} Scheduled</span>
    </div>

    @if(!$timetableApi['available'])
        <div class="alert alert-warning" style="margin-bottom:0;">
            {{ $timetableApi['message'] }}
        </div>
    @elseif(count($timetables) === 0)
        <p style="text-align:center;color:#64748B;padding:28px 0;font-size:0.9rem;">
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
                        <span style="font-weight:500;color:#64748B;margin-left:6px;">({{ $slot['timetableId'] ?? '-' }})</span>
                    </div>
                    <div class="slot-meta">
                        <div><strong>Class Group:</strong> <span class="badge badge-core">{{ $slot['classGroup']['groupCode'] ?? ($slot['classGroupId'] ?? '-') }}</span></div>
                        <div><strong>Lecturer:</strong> {{ $slot['lecturer']['name'] ?? ($slot['lecturerId'] ?? '-') }}</div>
                        <div>
                            <strong>Venue:</strong> {{ $slot['venue']['venueCode'] ?? ($slot['venueId'] ?? '-') }}
                            @if(!empty($slot['venue']['building']))
                                <span style="color:#64748B;">· {{ $slot['venue']['building'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
