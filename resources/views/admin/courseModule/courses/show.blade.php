{{--
  Course Management — Course Details View
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', $course->courseCode . ' — Programme Details')
@section('header', $course->courseCode . ' — ' . $course->courseName)
@section('breadcrumb')
    <span>Curriculum</span> <span>/</span> <a href="{{ route('admin.courses.index') }}">Courses</a> <span>/</span> <span>{{ $course->courseId }}</span>
@endsection
@section('header_actions')
    <a href="{{ route('admin.courses.edit', $course->courseId) }}" class="btn btn-primary">Edit Course</a>
    <a href="{{ route('admin.courses.index') }}" class="btn btn-secondary">Back to Courses</a>
@endsection

@section('content')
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
            <div class="card-subtitle">Select Timetable Slots on any mapping to inspect weekly scheduled sessions.</div>
        </div>
        <a href="{{ route('admin.courseSubjects.create') }}" class="btn btn-primary btn-sm">+ Map Subject</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Course-Subject ID</th>
                    <th>Subject</th>
                    <th>Credit Hours</th>
                    <th>Category</th>
                    <th>Status</th>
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
                            <span class="badge {{ ($cs->subject?->status ?? 'active') === 'active' ? 'badge-active' : 'badge-inactive' }}">
                                {{ ucfirst($cs->subject?->status ?? 'active') }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.courseSubjects.show', $cs->courseSubjectId) }}" class="btn btn-secondary btn-sm">Timetable Slots</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No subjects mapped to this course yet.</td>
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
            <div class="card-subtitle">Active student roster and ClassGroup assignments for this programme.</div>
        </div>
        <span class="badge badge-info">{{ $enrollmentApi['available'] ? count($enrollments) : 'Unavailable' }} Enrolled</span>
    </div>

    @if(!$enrollmentApi['available'])
        <div class="alert alert-warning" style="margin-bottom:0;">
            Enrolled student records are temporarily unavailable. Please ensure the internal service server is running.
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
                            <td><span class="badge badge-active">{{ ucfirst($enr['status'] ?? 'active') }}</span></td>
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
