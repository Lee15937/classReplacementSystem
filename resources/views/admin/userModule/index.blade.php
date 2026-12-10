{{--
  Starter View: Module 1 — User Identity & Course Enrollment
  @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
  @coauthor Ko Soon Lee (25WMR12907) - Starter scaffold
--}}
@extends('layouts.app')

@section('title', 'Users & Enrollments')
@section('header', 'Users & Course Enrollments')
@section('breadcrumb')
    <span>Operations</span> <span>/</span> <span>Users &amp; Enrollments</span>
@endsection

@section('content')
<link rel="stylesheet" href="{{ asset('css/user-management.css') }}">
<div class="card">
    <div class="card-header">
        <div class="card-title">Registered Users &amp; Assigned Class Groups</div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;"><a href="{{ route('admin.users.analytics') }}" class="btn btn-secondary">Analytics</a><a href="{{ route('admin.users.create') }}" class="btn btn-primary">Add User</a></div>
    </div>
    <form method="GET" action="{{ route('admin.users.index') }}" class="search-bar user-module-filters">
        <div style="flex:1; min-width:200px;">
            <label for="user-search">Search users</label>
            <input id="user-search" type="text" name="search" maxlength="100"
                   value="{{ $search }}" placeholder="User ID or name">
        </div>
        <div>
            <label for="user-role">Role</label>
            <select id="user-role" name="role">
                <option value="">All roles</option>
                @foreach(['admin' => 'Admin', 'lecturer' => 'Lecturer', 'student' => 'Student'] as $value => $label)
                    <option value="{{ $value }}" @selected($role === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="user-status">Status</label>
            <select id="user-status" name="status">
                <option value="">All statuses</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Reset</a>
    </form>
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    <p class="form-hint" role="status">{{ $users->total() }} {{ $users->total() === 1 ? 'user' : 'users' }} found.</p>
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
                    <th>Actions</th>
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
                        <td style="width:1%; white-space:nowrap;">
                            <div style="display:flex; align-items:center; gap:8px;">
                            <a class="btn btn-secondary btn-sm" style="min-width:60px; justify-content:center;" href="{{ route('admin.users.edit', $u->userId) }}">Edit</a>
                            @if($u->role === 'student')
                                <a class="btn btn-primary btn-sm" href="{{ route('admin.users.enrollments.index', $u->userId) }}">Enrollments</a>
                            @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $users->links() }}</div>
</div>
@endsection
