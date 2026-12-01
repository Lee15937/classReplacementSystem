{{--
  Course Management — Detail View (Curriculum + Live Module 1 Enrolled Students & ClassGroups)
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', $course->courseCode . ' — Programme Details')
@section('header', $course->courseCode . ' · ' . $course->courseName)
@section('breadcrumb')
    <a href="{{ route('admin.courses.index') }}">Courses</a> <span>/</span> <span>{{ $course->courseId }}</span>
@endsection

@section('content')
<div class="ifa-bar {{ !$enrollmentApi['available'] ? 'offline' : '' }}">
    <div>
        <span class="ifa-status-dot"></span>
        <strong>Consumed API (Module 1):</strong>
        <code>GET /api/enrollments/byCourse/{{ $course->courseId }}</code>
        — Status <strong>{{ $enrollmentApi['status'] }}</strong>
        @if(!$enrollmentApi['available']) ({{ $enrollmentApi['message'] }}) @endif
    </div>
    <div class="ifa-meta">
        <span>RequestID: <code>{{ $enrollmentApi['requestID'] }}</code></span>
        <span>Time: <code>{{ $enrollmentApi['timeStamp'] }}</code></span>
    </div>
</div>

<div class="hero-banner">
    <div>
        <div class="hero-eyebrow">{{ $course->faculty }} · {{ $course->courseId }} · {{ ucfirst($course->status) }}</div>
        <div class="hero-title">{{ $course->courseCode }} — {{ $course->courseName }}</div>
        <p class="hero-desc">Curriculum overview combining local Course-Subject mappings with live enrolled students &amp; ClassGroup rosters from Module 1.</p>
    </div>
    <div class="hero-actions">
        <a href="{{ route('admin.courses.edit', $course->courseId) }}" class="btn btn-crimson">Edit Course</a>
        <a href="{{ route('admin.courses.index') }}" class="btn btn-ghost">← All Courses</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div>
            <div class="stat-label">Mapped Subjects</div>
            <div class="stat-value">{{ $course->courseSubjects->count() }}</div>
            <div class="stat-meta">Curriculum offerings</div>
        </div>
        <div class="stat-icon icon-navy">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Class Groups</div>
            <div class="stat-value">{{ $course->classGroups->count() }}</div>
            <div class="stat-meta">Registered tutorial/practical groups</div>
        </div>
        <div class="stat-icon icon-amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Enrolled Students (M1 API)</div>
            <div class="stat-value">{{ $enrollmentApi['available'] ? count($enrollments) : 'N/A' }}</div>
            <div class="stat-meta">Live count from Port 8001</div>
        </div>
        <div class="stat-icon icon-emerald">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Curriculum Subjects Mapped to {{ $course->courseCode }}</div>
            <div class="card-subtitle">Click Timetable Slots on any mapping to inspect live Module 3 sessions</div>
        </div>
        <a href="{{ route('admin.courseSubjects.create') }}" class="btn btn-primary btn-sm">+ Map Subject</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mapping ID</th>
                    <th>Subject</th>
                    <th>Credits</th>
                    <th>Category</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($course->courseSubjects as $cs)
                    @php
                        $catClass = match($cs->subject?->category) {
                            'Core' => 'badge-core',
                            'General' => 'badge-general',
                            default => 'badge-elective',
                        };
                    @endphp
                    <tr>
                        <td><span class="badge badge-navy">{{ $cs->courseSubjectId }}</span></td>
                        <td>
                            <div class="cell-primary">
                                <span class="badge badge-info" style="margin-right:6px;">{{ $cs->subject?->subjectCode }}</span>
                                {{ $cs->subject?->subjectName }}
                            </div>
                            <div class="cell-sub">{{ $cs->subject?->subjectId }}</div>
                        </td>
                        <td><strong>{{ $cs->subject?->creditHours }}</strong> hrs</td>
                        <td><span class="badge {{ $catClass }}">{{ $cs->subject?->category }}</span></td>
                        <td>
                            <a href="{{ route('admin.courseSubjects.show', $cs->courseSubjectId) }}" class="btn btn-secondary btn-sm">Timetable Slots</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;color:#64748B;padding:24px;">No subjects mapped to this course yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Enrolled Students &amp; Assigned Class Groups</div>
            <div class="card-subtitle">Fetched dynamically from Module 1 REST API (resolves ClassGroup clash tracking)</div>
        </div>
    </div>

    @if(!$enrollmentApi['available'])
        <div class="alert alert-warning" style="margin-bottom:0;">
            {{ $enrollmentApi['message'] }}
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Enrollment ID</th>
                        <th>Student</th>
                        <th>Assigned Class Group</th>
                        <th>Year / Sem</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($enrollments as $enr)
                        <tr>
                            <td><span class="badge badge-navy">{{ $enr['enrollmentId'] ?? '-' }}</span></td>
                            <td>
                                <div class="cell-primary">{{ $enr['student']['name'] ?? '-' }}</div>
                                <div class="cell-sub">{{ $enr['student']['userId'] ?? ($enr['userId'] ?? '-') }} · {{ $enr['student']['email'] ?? '-' }}</div>
                            </td>
                            <td>
                                @if(!empty($enr['classGroup']['groupCode']))
                                    <span class="badge badge-core">{{ $enr['classGroup']['groupCode'] }} ({{ $enr['classGroup']['classGroupId'] }})</span>
                                @else
                                    <span style="color:#94A3B8;">Unassigned</span>
                                @endif
                            </td>
                            <td>Year {{ $enr['year'] ?? '-' }}, Sem {{ $enr['semester'] ?? '-' }}</td>
                            <td><span class="badge badge-active">{{ ucfirst($enr['status'] ?? 'enrolled') }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;color:#64748B;padding:24px;">No students currently enrolled in this course.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
