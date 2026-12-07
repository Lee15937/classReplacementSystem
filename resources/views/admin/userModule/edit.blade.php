{{-- @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module --}}
@extends('layouts.app')
@section('title', 'Edit User')
@section('header', 'Edit User')
@section('content')
<div class="card form-card" style="margin-inline:auto; width:100%;">
<div class="card-header"><div><div class="card-title">Edit User Account</div><div class="card-subtitle">User ID: {{ $user->userId }}</div></div></div>
<p class="form-hint">Fields marked <span class="req" aria-hidden="true">*</span> are required.</p>
<form method="POST" action="{{ route('admin.users.update', $user->userId) }}">
@csrf
@method('PUT')
<div class="form-grid">
<div class="form-group"><label for="name">Full name <span class="req" aria-hidden="true">*</span></label>
<input placeholder="e.g. Edison Wong Ka Wang" id="name" type="text" name="name" maxlength="120" value="{{ old('name', $user->name) }}"  required>
@error('name') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="email">Email <span class="req" aria-hidden="true">*</span></label>
<input placeholder="e.g. edison@student.tarumt.edu.my" id="email" type="email" name="email" maxlength="150" value="{{ old('email', $user->email) }}"  required>
@error('email') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="phone">Phone</label>
<input placeholder="e.g. 012-345 6789 (optional)" id="phone" type="text" name="phone" maxlength="30" value="{{ old('phone', $user->phone) }}"  >
@error('phone') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="department">Department</label>
<input placeholder="e.g. FOCS (optional)" id="department" type="text" name="department" maxlength="100" value="{{ old('department', $user->department) }}"  >
@error('department') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="password">New password (optional)</label>
<input placeholder="Leave blank to keep current password" id="password" type="password" name="password" maxlength="72"  autocomplete="new-password" minlength="12" aria-describedby="password-help">
@error('password') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="password_confirmation">Confirm new password</label>
<input placeholder="Re-enter the same password" id="password_confirmation" type="password" name="password_confirmation" maxlength="72"  autocomplete="new-password" minlength="12" aria-describedby="password-help">
@error('password_confirmation') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="role">Role <span class="req" aria-hidden="true">*</span></label><select id="role" name="role" required>
<option value="student" @selected(old('role', $user->role) === 'student')>Student</option>
<option value="lecturer" @selected(old('role', $user->role) === 'lecturer')>Lecturer</option>
<option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
</select>@error('role') <div class="error-text">{{ $message }}</div> @enderror</div>
<div class="form-group"><label for="status">Status <span class="req" aria-hidden="true">*</span></label><select id="status" name="status" required>
<option value="active" @selected(old('status', $user->status) === 'active')>Active</option>
<option value="inactive" @selected(old('status', $user->status) === 'inactive')>Inactive</option>
</select>@error('status') <div class="error-text">{{ $message }}</div> @enderror</div>
</div>
<p id="password-help" class="form-hint">Leave both password fields blank to keep the current password. New password: 12–72 characters, with uppercase and lowercase letters, a number and a symbol.</p>
<div class="form-actions"><button type="submit" class="btn btn-primary">Save Changes</button><a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a></div>
</form></div>
@endsection
