{{--
  Starter View: Module 1 — User Identity & Course Enrollment
  @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
  @coauthor Ko Soon Lee (25WMR12907) - Starter scaffold
--}}
@extends('layouts.app')

@section('title', 'Users & Enrollments (Module 1 Starter)')
@section('header', 'Users & Course Enrollments')
@section('breadcrumb')
    <span>Module 1</span> <span>/</span> <span>Users &amp; Enrollments</span>
@endsection

@section('content')
<div class="alert alert-warning">
    <strong>Teammate Starter Page (Edison Wong Ka Wang · 25WMR09826):</strong>
    Read-only seeded records are displayed below and Module 1 IFA REST APIs are live on Port 8001.
    TODO: Implement User CRUD (Factory Method), Course &amp; ClassGroup enrollment forms, Password Reset, and Enrollment Analytics.
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Registered Users &amp; Assigned Class Groups</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Department</th>
                    <th>Enrolled Course / ClassGroup</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    <tr>
                        <td><strong>{{ $u->userId }}</strong></td>
                        <td>{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td><span class="badge badge-info">{{ ucfirst($u->role) }}</span></td>
                        <td>{{ $u->department ?? '-' }}</td>
                        <td>
                            @forelse($u->enrollments as $enr)
                                <div>
                                    {{ $enr->course?->courseCode ?? $enr->courseId }}
                                    @if($enr->classGroup)
                                        <span class="badge badge-core">{{ $enr->classGroup->groupCode }}</span>
                                    @endif
                                </div>
                            @empty
                                <span style="color:#94a3b8;">-</span>
                            @endforelse
                        </td>
                        <td>
                            <span class="badge {{ $u->status === 'active' ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($u->status) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $users->links() }}</div>
</div>
@endsection
