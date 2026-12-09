{{-- @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module --}}
@extends('layouts.app')
@section('title', 'Add User')
@section('header', 'Add User')
@section('content')
<div class="card form-card" style="margin-inline:auto; width:100%;">
<div class="card-header"><div><div class="card-title">Create User Account</div><div class="card-subtitle">User ID is assigned automatically when saved.</div></div></div>
<p class="form-hint">Fields marked <span class="req" aria-hidden="true">*</span> are required.</p>
<form method="POST" action="{{ route('admin.users.store') }}">
@csrf
<div class="form-grid">
<div class="form-group"><label for="name">Full name <span class="req" aria-hidden="true">*</span></label>
<input placeholder="e.g. Edison Wong Ka Wang" id="name" type="text" name="name" maxlength="120" value="{{ old('name') }}"  required>
@error('name') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="email">Email <span class="req" aria-hidden="true">*</span></label>
<input placeholder="e.g. edison@student.tarumt.edu.my" id="email" type="email" name="email" maxlength="150" value="{{ old('email') }}"  required>
@error('email') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="phone">Phone</label>
<input placeholder="e.g. 012-345 6789 (optional)" id="phone" type="text" name="phone" maxlength="30" value="{{ old('phone') }}"  >
@error('phone') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="department">Department</label>
<input placeholder="e.g. FOCS (optional)" id="department" type="text" name="department" maxlength="100" value="{{ old('department') }}"  >
@error('department') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="password">Password <span class="req" aria-hidden="true">*</span></label>
<input placeholder="Create a strong password" id="password" type="password" name="password" maxlength="72"  autocomplete="new-password" minlength="12" aria-describedby="password-help" required>
@error('password') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="password_confirmation">Confirm password <span class="req" aria-hidden="true">*</span></label>
<input placeholder="Re-enter the same password" id="password_confirmation" type="password" name="password_confirmation" maxlength="72"  autocomplete="new-password" minlength="12" aria-describedby="password-help" required>
@error('password_confirmation') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="role">Role <span class="req" aria-hidden="true">*</span></label><select id="role" name="role" required>
<option value="student" @selected(old('role', 'student') === 'student')>Student</option>
<option value="lecturer" @selected(old('role', 'student') === 'lecturer')>Lecturer</option>
<option value="admin" @selected(old('role', 'student') === 'admin')>Admin</option>
</select>@error('role') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="status">Status <span class="req" aria-hidden="true">*</span></label><select id="status" name="status" required>
<option value="active" @selected(old('status', 'active') === 'active')>Active</option>
<option value="inactive" @selected(old('status', 'active') === 'inactive')>Inactive</option>
</select>@error('status') <div class="error-text">{{ $message }}</div> @enderror</div>
</div>
<p id="password-help" class="form-hint">Password: 12–72 characters, with uppercase and lowercase letters, a number and a symbol.</p>
<div class="form-actions"><button type="submit" class="btn btn-primary">Create User</button><a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a></div>
</form></div>
@endsection
