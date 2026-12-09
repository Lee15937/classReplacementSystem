{{-- @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module --}}
@extends('layouts.app')
@section('title', 'Change Password')
@section('header', 'Change Password')
@section('content')
<div class="card form-card" style="margin-inline:auto;width:100%;max-width:560px;">
<div class="card-header"><div><div class="card-title">Change Your Password</div><div class="card-subtitle">Confirm your current password to protect your account.</div></div></div>
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form method="POST" action="{{ route('account.password.change') }}">
@csrf @method('PUT')
<div class="form-group"><label for="current_password">Current password <span class="req" aria-hidden="true">*</span></label><input id="current_password" type="password" name="current_password" autocomplete="current-password" placeholder="Enter your current password" required></div>
<div class="form-group"><label for="password">New password <span class="req" aria-hidden="true">*</span></label><input id="password" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" placeholder="Create a new password" aria-describedby="password-help" required></div>
<div class="form-group"><label for="password_confirmation">Confirm new password <span class="req" aria-hidden="true">*</span></label><input id="password_confirmation" type="password" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" placeholder="Re-enter the new password" required></div>
<p id="password-help" class="form-hint">Use 12–72 characters with uppercase and lowercase letters, a number and a symbol. Choose a password different from your current one.</p>
<p class="form-hint">You will be signed out after saving. Other browser sessions will require sign-in on their next request.</p>
<div class="form-actions"><button type="submit" class="btn btn-primary">Change Password</button><a class="btn btn-secondary" href="{{ route(auth()->user()->role . '.dashboard') }}">Cancel</a></div>
</form></div>
@endsection
