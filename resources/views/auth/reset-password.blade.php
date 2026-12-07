{{-- @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module --}}
@extends('layouts.app')
@section('title', 'Reset Password')
@section('content')
<main style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:#f3f6fa;">
<div class="card" style="width:100%;max-width:460px;">
<div class="card-header"><div><div class="card-title">Reset Password</div><div class="card-subtitle">TAR UMT Class Replacement Portal</div></div></div>
<p class="form-hint">Choose a new password. Reset links expire after 60 minutes and can only be used once.</p>
@if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form method="POST" action="{{ route('password.update') }}">
@csrf
<input type="hidden" name="token" value="{{ $token }}">
<div class="form-group"><label for="email">Email <span class="req" aria-hidden="true">*</span></label><input type="email" id="email" name="email" maxlength="150" value="{{ old('email', $email ?? '') }}" autocomplete="email" placeholder="Your registered email address" required></div>
<div class="form-group"><label for="password">New password <span class="req" aria-hidden="true">*</span></label><input type="password" id="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="password-help" required></div>
<div class="form-group"><label for="password_confirmation">Confirm password <span class="req" aria-hidden="true">*</span></label><input type="password" id="password_confirmation" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="password-help" required></div>
<p id="password-help" class="form-hint">Use 12–72 characters with uppercase and lowercase letters, a number and a symbol.</p>
<button type="submit" class="btn btn-primary" style="width:100%;">Reset Password</button>
</form>
<p style="margin-top:18px;text-align:center;"><a href="{{ route('login') }}">Back to sign in</a></p>
<p style="text-align:center;"><a href="{{ route('password.request') }}">Request a new reset link</a></p>
</div></main>
@endsection
