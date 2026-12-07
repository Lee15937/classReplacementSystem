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
            <div class="card-subtitle">Your academic programmes, class groups and enrollment status</div>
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
                        <td><span class="badge {{ $enr->status === 'active' ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($enr->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:#64748B;padding:24px;">No course enrollments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="card" style="margin-top:24px;">
    <div class="card-header">
        <div><div class="card-title">My Profile</div><div class="card-subtitle">Keep your name and contact details up to date. Contact the academic office for academic or account-status changes.</div></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;"><a class="btn btn-secondary" href="{{ route('student.profile.edit') }}">Edit Profile</a><a class="btn btn-secondary" href="{{ route('student.password.edit') }}">Change Password</a></div>
    </div>
    <div class="form-grid">
        <div><strong>Full name</strong><p>{{ $user->name }}</p></div>
        <div><strong>Email</strong><p>{{ $user->email }}</p></div>
        <div><strong>Phone</strong><p>{{ $user->phone ?: 'Not provided' }}</p></div>
        <div><strong>Department</strong><p>{{ $user->department ?: 'Not provided' }}</p></div>
        <div><strong>Account status</strong><p>{{ ucfirst($user->status) }}</p></div>
    </div>
</div>
<div class="card" style="margin-top:24px;">
    <div class="card-header">
        <div><div class="card-title">My Replacement Appeals</div><div class="card-subtitle">Track the latest decisions on your submitted appeals.</div></div>
        <a class="btn btn-secondary" href="{{ route('student.appeals.index') }}">Manage Appeals</a>
    </div>
    @if(!$appealSummary['available'])
        <div class="alert alert-warning" role="status">Appeal information is temporarily unavailable. Please try again later.</div>
    @else
        <p class="form-hint">{{ count($appealSummary['appeals']) }} appeals · {{ collect($appealSummary['appeals'])->where('status', 'pending')->count() }} pending</p>
        <div class="table-wrap"><table>
            <thead><tr><th>Appeal ID</th><th>Replacement</th><th>Replacement date</th><th>Status</th></tr></thead>
            <tbody>
            @forelse(array_slice($appealSummary['appeals'], 0, 5) as $appeal)
                <tr>
                    <td>{{ $appeal['appealId'] }}</td>
                    <td>{{ $appeal['replacementId'] ?? '-' }}</td>
                    <td>{{ substr($appeal['replacement']['replacementDate'] ?? '-', 0, 10) }}</td>
                    <td><span class="badge {{ $appeal['status'] === 'approved' ? 'badge-active' : ($appeal['status'] === 'rejected' ? 'badge-inactive' : 'badge-info') }}">{{ ucfirst($appeal['status']) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4">You have not submitted any appeals.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @if(count($appealSummary['appeals']) > 5)<p class="form-hint">Showing the five most recent appeals. Select Manage Appeals to see all.</p>@endif
    @endif
</div>
@endsection
