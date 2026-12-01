{{--
  HTTP 403 Access Denied Page — TAR UMT Portal Design
  @author Ko Soon Lee (25WMR12907)
--}}
@extends('layouts.app')

@section('title', '403 Access Denied')
@section('header', 'Access Denied')

@section('content')
<div class="card" style="max-width:560px;margin:48px auto;text-align:center;padding:36px 28px;">
    <div class="stat-icon icon-crimson" style="margin:0 auto 16px;width:56px;height:56px;border-radius:14px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
    </div>
    <h2 style="font-size:1.5rem;color:#0B2545;margin-bottom:8px;">403 · Unauthorized Access</h2>
    <p style="color:#475569;font-size:0.92rem;margin-bottom:22px;">
        Your account role does not have permission to access this TAR UMT administrative resource.
    </p>
    <a href="{{ url('/') }}" class="btn btn-primary">Return to My Dashboard</a>
</div>
@endsection
