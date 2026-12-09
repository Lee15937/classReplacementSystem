{{-- @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module --}}
@extends('layouts.app')
@section('title', 'User & Enrollment Analytics')
@section('header', 'User & Enrollment Analytics')
@section('content')
<link rel="stylesheet" href="{{ asset('css/user-management.css') }}">
<div class="card">
<div class="card-header"><div><div class="card-title">Account Overview</div><div class="card-subtitle">All accounts, regardless of enrollment term. Totals refresh when this page is loaded.</div></div><a class="btn btn-secondary" href="{{ route('admin.users.index') }}">Back to Users</a></div>
<div class="stats-grid">
@foreach(['All users' => $roles->sum(), 'Admins' => $roles->get('admin', 0), 'Lecturers' => $roles->get('lecturer', 0), 'Students' => $roles->get('student', 0), 'Active accounts' => $accountStatuses->get('active', 0), 'Inactive accounts' => $accountStatuses->get('inactive', 0)] as $label => $count)
<div class="stat-card"><div><div class="stat-label">{{ $label }}</div><div class="stat-value">{{ number_format($count) }}</div></div></div>
@endforeach
</div></div>
<div class="card" style="margin-top:24px;">
<div class="card-header"><div><div class="card-title">Enrollment Overview</div><div class="card-subtitle">Counts are enrollment records, not unique students. Filter by academic year and semester.</div></div></div>
<form method="GET" action="{{ route('admin.users.analytics') }}" class="search-bar user-module-filters">
<div><label for="year">Academic year</label><input type="number" id="year" name="year" min="2000" max="2100" placeholder="All years" value="{{ $filters['year'] ?? '' }}">@error('year')<div class="error-text">{{ $message }}</div>@enderror</div>
<div><label for="semester">Semester</label><select id="semester" name="semester"><option value="">All semesters</option>@foreach([1,2,3] as $term)<option value="{{ $term }}" @selected((int) ($filters['semester'] ?? 0) === $term)>{{ $term }}</option>@endforeach</select>@error('semester')<div class="error-text">{{ $message }}</div>@enderror</div>
<button type="submit" class="btn btn-primary">Apply Filters</button><a class="btn btn-secondary" href="{{ route('admin.users.analytics') }}">Reset</a>
</form>
<div class="stats-grid">
@foreach(['All enrollments' => $enrollmentStatuses->sum(), 'Active' => $enrollmentStatuses->get('active', 0), 'Completed' => $enrollmentStatuses->get('completed', 0), 'Dropped' => $enrollmentStatuses->get('dropped', 0)] as $label => $count)
<div class="stat-card"><div><div class="stat-label">{{ $label }}</div><div class="stat-value">{{ number_format($count) }}</div></div></div>
@endforeach
</div>
<div class="table-wrap"><table><thead><tr><th>Programme</th><th>Total enrollments</th><th>Active</th><th>Completed</th><th>Dropped</th></tr></thead><tbody>
@forelse($programmes as $programme)<tr><td><strong>{{ $programme->courseCode }}</strong><div class="form-hint">{{ $programme->courseName }}</div></td><td>{{ $programme->total_enrollments }}</td><td>{{ $programme->active_enrollments }}</td><td>{{ $programme->completed_enrollments }}</td><td>{{ $programme->dropped_enrollments }}</td></tr>
@empty<tr><td colspan="5">No programmes found.</td></tr>@endforelse
</tbody></table></div></div>
<div class="card" style="margin-top:24px;">
<div class="card-header"><div><div class="card-title">Class Group Occupancy</div><div class="card-subtitle">Active enrollment records compared with each group's capacity. The term filters above apply.</div></div></div>
<div class="table-wrap"><table><thead><tr><th>Class group</th><th>Programme</th><th>Year / Semester</th><th>Active enrollments / Capacity</th><th>Occupancy</th><th>Available places</th></tr></thead><tbody>
@forelse($groups as $group)
@php($percentage = $group->capacity > 0 ? round($group->occupied / $group->capacity * 100, 1) : null)
<tr><td>{{ $group->groupCode }}</td><td>{{ $group->course?->courseCode ?? $group->courseId }}</td><td>{{ $group->year }} / {{ $group->semester }}</td><td>{{ $group->occupied }} / {{ $group->capacity }}</td><td>
@if($percentage !== null)<progress max="100" value="{{ min(100, $percentage) }}" style="width:100px;accent-color:#153257;" aria-label="{{ $group->groupCode }} occupancy"></progress> {{ $percentage }}%@if($percentage > 100) <span class="badge badge-inactive">Over capacity</span>@endif
@else Not available (zero capacity) @endif</td><td>{{ max(0, $group->capacity - $group->occupied) }}</td></tr>
@empty<tr><td colspan="6">No class groups match the selected term.</td></tr>@endforelse
</tbody></table></div>{{ $groups->links() }}</div>
@endsection
