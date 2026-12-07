{{--
  Student Dashboard — Ant Design 5.x ProLayout (with Course & ClassGroup Enrollments)
  @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
  @coauthor Ko Soon Lee (25WMR12907) - Ant Design 5.x UI System
--}}
@extends('layouts.app')

@section('title', 'Student Dashboard')
@section('header', 'Student Academic Portal')
@section('breadcrumb')
    <span>Dashboard</span>
@endsection
@section('header_actions')
    <a href="{{ route('student.appeals.index') }}" class="btn btn-primary">My Replacement Appeals</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="card-title">Student Profile Summary</div>
        <span class="badge badge-active">Enrolled</span>
    </div>
    <table class="ant-descriptions">
        <tbody>
            <tr>
                <th>Student Name</th>
                <td><strong>{{ $user->name }}</strong></td>
                <th>Student ID</th>
                <td><span class="badge badge-navy">{{ $user->userId }}</span></td>
            </tr>
            <tr>
                <th>University Email</th>
                <td>{{ $user->email }}</td>
                <th>Faculty</th>
                <td>{{ $user->department ?? 'FOCS' }}</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">My Enrolled Programmes &amp; Assigned Class Groups</div>
            <div class="card-subtitle">Used by the Timetable &amp; Replacement modules for student clash verification</div>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Enrollment ID</th>
                    <th>Programme</th>
                    <th>Assigned Class Group</th>
                    <th>Year / Semester</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($user->enrollments as $enr)
                    <tr>
                        <td><span class="badge badge-navy">{{ $enr->enrollmentId }}</span></td>
                        <td>
                            <div class="cell-primary">
                                <span class="badge badge-info" style="margin-right:6px;">{{ $enr->course?->courseCode }}</span>
                                {{ $enr->course?->courseName }}
                            </div>
                        </td>
                        <td>
                            @if($enr->classGroup)
                                <span class="badge badge-core">{{ $enr->classGroup->groupCode }}</span>
                            @else
                                <span style="color:var(--text-muted);">Unassigned</span>
                            @endif
                        </td>
                        <td>Year {{ $enr->year }}, Sem {{ $enr->semester }}</td>
                        <td><span class="badge badge-active">{{ ucfirst($enr->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No course enrollments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
