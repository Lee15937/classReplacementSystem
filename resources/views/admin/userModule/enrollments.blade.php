{{-- @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module --}}
@extends('layouts.app')
@section('title', 'Student Enrollments')
@section('header', 'Student Enrollments')
@section('content')
<link rel="stylesheet" href="{{ asset('css/user-enrollment.css') }}">
<div class="card form-card" style="margin-inline:auto; width:100%;">
<div class="card-header"><div><div class="card-title">{{ $student->name }} · {{ $student->userId }}</div><div class="card-subtitle">{{ $editing ? 'Edit enrollment '.$editing->enrollmentId : 'Assign programme and class group' }}</div></div><a class="btn btn-secondary" href="{{ route('admin.users.index') }}">Back to Users</a></div>
@if(!$available)<div class="alert alert-warning" role="alert">Programme and class-group options are unavailable. Please try again later. Existing enrollments are shown below.</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<p class="form-hint">All fields are required. Choose a group matching the programme, year and semester.</p>
<form method="POST" action="{{ $editing ? route('admin.users.enrollments.update', [$student->userId, $editing->enrollmentId]) : route('admin.users.enrollments.store', $student->userId) }}">
@csrf
@if($editing) @method('PUT') @endif
<fieldset @disabled(!$available) style="border:0; padding:0; margin:0; min-width:0;">
<div class="form-grid">
<div class="form-group"><label for="programme-search">Programme <span class="req" aria-hidden="true">*</span></label>
<div class="enrollment-combobox">
<input type="text" id="programme-search" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="programme-options" placeholder="Select or search programme" autocomplete="off" required>
<span class="enrollment-combobox-arrow" aria-hidden="true">⌄</span>
<div id="programme-options" class="enrollment-combobox-menu" role="listbox" aria-label="Programmes" hidden></div>
</div>
<input type="hidden" id="courseId" name="courseId" value="{{ old('courseId', $editing?->courseId) }}">
</div>
<div class="form-group"><label for="year">Academic year <span class="req">*</span></label><input type="number" id="year" name="year" min="2000" max="2100" value="{{ old('year', $editing?->year ?? date('Y')) }}" required></div>
<div class="form-group"><label for="semester">Semester <span class="req">*</span></label><select id="semester" name="semester" required>@foreach([1,2,3] as $term)<option value="{{ $term }}" @selected((int) old('semester', $editing?->semester ?? 1) === $term)>{{ $term }}</option>@endforeach</select></div>
<div class="form-group"><label for="group-search">Class group <span class="req" aria-hidden="true">*</span></label>
<div class="enrollment-combobox">
<input type="text" id="group-search" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="group-options" placeholder="Choose programme and term first" autocomplete="off" required disabled aria-describedby="group-help">
<span class="enrollment-combobox-arrow" aria-hidden="true">⌄</span>
<div id="group-options" class="enrollment-combobox-menu" role="listbox" aria-label="Class groups" hidden></div>
</div>
<input type="hidden" id="classGroupId" name="classGroupId" value="{{ old('classGroupId', $editing?->classGroupId) }}">
<div id="group-help" class="form-hint" role="status" aria-live="polite"></div></div>
<div class="form-group"><label for="status">Enrollment status <span class="req">*</span></label><select id="status" name="status" required>@foreach(['active','completed','dropped'] as $state)<option value="{{ $state }}" @selected(old('status', $editing?->status ?? 'active') === $state)>{{ ucfirst($state) }}</option>@endforeach</select></div>
</div><div class="form-actions"><button id="enrollment-submit" class="btn btn-primary" type="submit">{{ $editing ? 'Save Changes' : 'Add Enrollment' }}</button>@if($editing)<a class="btn btn-secondary" href="{{ route('admin.users.enrollments.index', $student->userId) }}">Cancel</a>@endif</div>
</fieldset></form></div>
<div class="card" style="margin-top:24px;"><div class="card-header"><div class="card-title">Enrollment History</div></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>Programme</th><th>Class group</th><th>Year / Semester</th><th>Status</th><th>Actions</th></tr></thead><tbody>
@forelse($enrollments as $enrollment)<tr><td>{{ $enrollment->enrollmentId }}</td><td>{{ $enrollment->course?->courseCode ?? $enrollment->courseId }}</td><td>{{ $enrollment->classGroup?->groupCode ?? '-' }}</td><td>{{ $enrollment->year }} / {{ $enrollment->semester }}</td><td>{{ ucfirst($enrollment->status) }}</td><td><a class="btn btn-secondary btn-sm" href="{{ route('admin.users.enrollments.edit', [$student->userId, $enrollment->enrollmentId]) }}">Edit</a></td></tr>
@empty<tr><td colspan="6">No enrollments yet.</td></tr>@endforelse
</tbody></table></div>{{ $enrollments->links() }}</div>
<script>
window.crmsEnrollmentOptions = {{ Illuminate\Support\Js::from(['courses' => $courses, 'groups' => $groups, 'available' => $available]) }};
</script>
<script src="{{ asset('js/user-enrollment-options.js') }}" defer></script>
@endsection
