{{--
  Course Management — TAR UMT Institutional List View
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', 'Academic Courses')
@section('header', 'Academic Courses')
@section('breadcrumb')
    <span>Module 2</span> <span>/</span> <span>Courses</span>
@endsection

@section('content')
<div class="ifa-bar {{ !$enrollmentApi['available'] ? 'offline' : '' }}">
    <div>
        <span class="ifa-status-dot"></span>
        <strong>Module 1 Web Service (Enrollment API):</strong>
        @if($enrollmentApi['available'])
            Connected (Status <code>{{ $enrollmentApi['status'] }}</code>) · Live student enrollment counts loaded from Port 8001.
        @else
            {{ $enrollmentApi['message'] }}
        @endif
    </div>
    <div class="ifa-meta">
        <span>RequestID: <code>{{ $enrollmentApi['requestID'] }}</code></span>
        <span>Time: <code>{{ $enrollmentApi['timeStamp'] }}</code></span>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">TAR UMT Academic Programmes</div>
            <div class="card-subtitle">Manage degree &amp; diploma courses via <code>CourseSubjectManagementFacade</code>.</div>
        </div>
        <a href="{{ route('admin.courses.create') }}" class="btn btn-crimson">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Add Course</span>
        </a>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('admin.courses.index') }}" class="search-bar">
            <div class="search-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search ID, code, programme, faculty...">
            </div>
            <select name="status">
                <option value="">All Statuses</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;">Apply Filter</button>
            @if($search || $status)
                <a href="{{ route('admin.courses.index') }}" class="btn btn-secondary btn-sm" style="height:38px;padding:0 14px;">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Course ID</th>
                    <th>Programme</th>
                    <th>Faculty</th>
                    <th>Subjects</th>
                    <th>Enrolled (M1 API)</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($courses as $course)
                    @php
                        $countInfo = $enrollmentCounts[$course->courseId] ?? null;
                        $studentCount = is_array($countInfo) ? ($countInfo['total'] ?? 0) : 0;
                    @endphp
                    <tr>
                        <td><span class="badge badge-navy">{{ $course->courseId }}</span></td>
                        <td>
                            <div class="cell-primary">
                                <span class="badge badge-info" style="margin-right:6px;">{{ $course->courseCode }}</span>
                                {{ $course->courseName }}
                            </div>
                        </td>
                        <td><strong>{{ $course->faculty }}</strong></td>
                        <td>{{ $course->course_subjects_count }} mapped</td>
                        <td>
                            @if($enrollmentApi['available'])
                                <span class="badge badge-core">{{ $studentCount }} {{ $studentCount === 1 ? 'student' : 'students' }}</span>
                            @else
                                <span style="color:#94A3B8;font-size:0.8rem;">API offline</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $course->status === 'active' ? 'badge-active' : 'badge-inactive' }}">
                                {{ ucfirst($course->status) }}
                            </span>
                        </td>
                        <td>
                            <div class="actions-cell">
                                <a href="{{ route('admin.courses.show', $course->courseId) }}" class="btn btn-secondary btn-sm">Details</a>
                                <a href="{{ route('admin.courses.edit', $course->courseId) }}" class="btn btn-primary btn-sm">Edit</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:#64748B;padding:30px;">No academic courses match your search criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">
        {{ $courses->links() }}
    </div>
</div>
@endsection
