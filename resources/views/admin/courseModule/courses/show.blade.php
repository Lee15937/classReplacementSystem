{{--
  Course Management — Ant Design Detail View (Descriptions + Curriculum & M1 Enrollments)
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', $course->courseCode . ' — Programme Details')
@section('header', $course->courseCode . ' — ' . $course->courseName)
@section('breadcrumb')
    <a href="{{ route('admin.courses.index') }}">Courses</a> <span>/</span> <span>{{ $course->courseId }}</span>
@endsection
@section('header_actions')
    <a href="{{ route('admin.courses.edit', $course->courseId) }}" class="btn btn-primary">Edit Course</a>
    <a href="{{ route('admin.courses.index') }}" class="btn btn-secondary">Back to Courses</a>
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

<!-- Ant Design Bordered Descriptions -->
<div class="card">
    <div class="card-header">
        <div class="card-title">Programme Metadata</div>
        <span class="badge {{ $course->status === 'active' ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($course->status) }}</span>
    </div>

    <table class="ant-descriptions">
        <tbody>
            <tr>
                <th>Course ID</th>
                <td><span class="badge badge-navy">{{ $course->courseId }}</span></td>
                <th>Course Code</th>
                <td><span class="badge badge-info">{{ $course->courseCode }}</span></td>
                <th>Faculty</th>
                <td><strong>{{ $course->faculty }}</strong></td>
            </tr>
            <tr>
                <th>Programme Name</th>
                <td colspan="3">{{ $course->courseName }}</td>
                <th>Mapped Subjects</th>
                <td>{{ $course->courseSubjects->count() }} subjects · {{ $course->classGroups->count() }} class groups</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Mapped Curriculum Subjects</div>
            <div class="card-subtitle">Click Timetable Slots on any mapping to inspect live Module 3 schedule sessions</div>
        </div>
        <a href="{{ route('admin.courseSubjects.create') }}" class="btn btn-primary btn-sm">+ Map Subject</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mapping ID</th>
                    <th>Subject</th>
                    <th>Credit Hours</th>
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
                        <td>{{ $cs->subject?->creditHours }} credits</td>
                        <td><span class="badge {{ $catClass }}">{{ $cs->subject?->category }}</span></td>
                        <td>
                            <a href="{{ route('admin.courseSubjects.show', $cs->courseSubjectId) }}" class="btn btn-secondary btn-sm">Timetable Slots</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No subjects mapped to this course yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Enrolled Students &amp; Assigned Class Groups (Module 1 API)</div>
            <div class="card-subtitle">Live student roster and ClassGroup assignments supporting student clash verification</div>
        </div>
        <span class="badge badge-info">{{ $enrollmentApi['available'] ? count($enrollments) : 'N/A' }} Enrolled</span>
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
                        <th>Year / Semester</th>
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
                                    <span style="color:var(--text-muted);">Unassigned</span>
                                @endif
                            </td>
                            <td>Year {{ $enr['year'] ?? '-' }}, Sem {{ $enr['semester'] ?? '-' }}</td>
                            <td><span class="badge badge-active">{{ ucfirst($enr['status'] ?? 'enrolled') }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No students currently enrolled in this course.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
