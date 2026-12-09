{{--
  HTTP 404 Page Not Found — Ant Design 5.x TAR UMT Portal Design
  Automatically rendered by Laravel on abort(404) or unknown routes.
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', '404 Not Found')
@section('header', 'Page Not Found')

@section('content')
<div class="card" style="max-width:560px;margin:48px auto;text-align:center;padding:36px 28px;">
    <div class="stat-icon icon-blue" style="margin:0 auto 16px;width:56px;height:56px;border-radius:14px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
    </div>
    <h2 style="font-size:20px;font-weight:600;color:var(--text-primary);margin-bottom:8px;">404 · Resource Not Found</h2>
    <p style="color:var(--text-secondary);font-size:14px;margin-bottom:22px;">
        The requested TAR UMT page or academic record could not be found. It may have been moved or does not exist.
    </p>
    <a href="{{ url('/') }}" class="btn btn-primary">Return to Dashboard</a>
</div>
@endsection
