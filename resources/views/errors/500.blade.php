{{--
  HTTP 500 Server Error — Ant Design 5.x TAR UMT Portal Design
  Automatically rendered by Laravel on unhandled server errors (prevents leaking stack traces in production).
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', '500 Server Error')
@section('header', 'Unexpected System Error')

@section('content')
<div class="card" style="max-width:560px;margin:48px auto;text-align:center;padding:36px 28px;">
    <div class="stat-icon icon-crimson" style="margin:0 auto 16px;width:56px;height:56px;border-radius:14px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    </div>
    <h2 style="font-size:20px;font-weight:600;color:var(--text-primary);margin-bottom:8px;">500 · Something Went Wrong</h2>
    <p style="color:var(--text-secondary);font-size:14px;margin-bottom:22px;">
        An unexpected error occurred while processing your request. Please try again or contact the TAR UMT Academic Office.
    </p>
    <a href="{{ url('/') }}" class="btn btn-primary">Return to Dashboard</a>
</div>
@endsection
