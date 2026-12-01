{{--
  Student Portal Dashboard — TAR UMT CRMS (with Course & ClassGroup Enrollments)
  @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
  @coauthor Ko Soon Lee (25WMR12907) - TAR UMT Portal UI Design System
--}}
@extends('layouts.app')

@section('title', 'Student Dashboard')
@section('header', 'Student Academic Portal')
@section('breadcrumb')
    <span>Student Dashboard</span>
@endsection

@section('content')
<div class="hero-banner">
    <div>
        <div class="hero-eyebrow">TAR UMT Student · {{ $user->userId }}</div>
        <div class="hero-title">Welcome, {{ $user->name }}</div>
        <p class="hero-desc">Email: {{ $user->email }} &nbsp;|&nbsp; View your enrolled academic programmes, assigned ClassGroups, and upcoming replacement notices.</p>
    </div>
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
                                <span style="color:#94A3B8;">Unassigned</span>
                            @endif
                        </td>
                        <td>Year {{ $enr->year }}, Sem {{ $enr->semester }}</td>
                        <td><span class="badge badge-active">{{ ucfirst($enr->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:#64748B;padding:24px;">No course enrollments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
