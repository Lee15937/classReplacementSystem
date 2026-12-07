{{-- @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module --}}
@extends('layouts.app')
@section('title', 'Forgot Password')
@section('content')
<main style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:#f3f6fa;">
<div class="card" style="width:100%;max-width:460px;">
<div class="card-header"><div><div class="card-title">Forgot Password</div><div class="card-subtitle">TAR UMT Class Replacement Portal</div></div></div>
<p class="form-hint">Enter your registered email address to request a password reset link.</p>
@if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form method="POST" action="{{ route('password.email') }}">
@csrf

<div class="form-group"><label for="email">Email <span class="req" aria-hidden="true">*</span></label><input type="email" id="email" name="email" maxlength="150" value="{{ old('email', $email ?? '') }}" autocomplete="email" placeholder="Your registered email address" required></div>

<button type="submit" class="btn btn-primary" style="width:100%;">Send Reset Link</button>
</form>
<p style="margin-top:18px;text-align:center;"><a href="{{ route('login') }}">Back to sign in</a></p>

</div></main>
@endsection
