{{-- @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module --}}
@extends('layouts.app')
@section('title', 'Edit My Profile')
@section('header', 'Edit My Profile')
@section('content')
<div class="card form-card" style="margin-inline:auto;width:100%;">
<div class="card-header"><div><div class="card-title">Personal Details</div><div class="card-subtitle">Account ID: {{ $user->userId }} · Role and department are managed by an administrator.</div></div></div>
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form method="POST" action="{{ route('account.profile.update') }}">
@csrf @method('PUT')
<div class="form-grid">
<div class="form-group"><label for="name">Full name <span class="req">*</span></label><input type="text" id="name" name="name" maxlength="120" value="{{ old('name', $user->name) }}" autocomplete="name" required></div>
<div class="form-group"><label for="email">Email <span class="req">*</span></label><input type="email" id="email" name="email" maxlength="150" value="{{ old('email', $user->email) }}" autocomplete="email" required></div>
<div class="form-group"><label for="phone">Phone (optional)</label><input type="text" id="phone" name="phone" maxlength="30" value="{{ old('phone', $user->phone) }}" placeholder="e.g. 012-345 6789" autocomplete="tel"></div>
<div class="form-group"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" autocomplete="current-password" aria-describedby="email-help"><div id="email-help" class="form-hint">Required only when changing your email. Future password resets use the new email address.</div></div>
</div><div class="form-actions"><button type="submit" class="btn btn-primary">Save Profile</button><a class="btn btn-secondary" href="{{ route(auth()->user()->role . '.dashboard') }}">Cancel</a></div>
</form></div>
@endsection
