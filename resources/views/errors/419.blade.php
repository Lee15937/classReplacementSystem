{{--
  HTTP 419 Session Expired Page — TAR UMT Portal Design
  @author Ko Soon Lee (25WMR12907)
--}}
@extends('layouts.app')

@section('title', '419 Session Expired')
@section('header', 'Session Expired')

@section('content')
<div class="card" style="max-width:560px;margin:48px auto;text-align:center;padding:36px 28px;">
    <div class="stat-icon icon-amber" style="margin:0 auto 16px;width:56px;height:56px;border-radius:14px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
    </div>
    <h2 style="font-size:1.5rem;color:#0B2545;margin-bottom:8px;">419 · Page Session Expired</h2>
    <p style="color:#475569;font-size:0.92rem;margin-bottom:22px;">
        Your security token expired due to inactivity. Please refresh or sign in again to continue safely.
    </p>
    <a href="{{ route('login') }}" class="btn btn-primary">Back to Sign In</a>
</div>
@endsection
