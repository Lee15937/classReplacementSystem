{{--
  Admin Executive Dashboard — TAR UMT Class Replacement Management System
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module & Shared UI System
--}}
@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('header', 'Executive Academic Dashboard')
@section('breadcrumb')
    <span>Admin Dashboard</span>
@endsection

@section('content')
<div class="hero-banner">
    <div>
        <div class="hero-eyebrow">TAR UMT Academic Administration</div>
        <div class="hero-title">Welcome back, {{ auth()->user()->name }}</div>
        <p class="hero-desc">
            Oversee TAR UMT academic programmes, subject catalogs, curriculum mappings, student class groups,
            and campus replacement schedules from one unified portal.
        </p>
    </div>
    <div class="hero-actions">
        <a href="{{ route('admin.courses.create') }}" class="btn btn-crimson">+ Add Course</a>
        <a href="{{ route('admin.subjects.create') }}" class="btn btn-ghost">+ Add Subject</a>
        <a href="{{ route('admin.courseSubjects.create') }}" class="btn btn-ghost">+ Map Curriculum</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div>
            <div class="stat-label">Academic Courses</div>
            <div class="stat-value">{{ $stats['courses'] }}</div>
            <div class="stat-meta">{{ $stats['activeCourses'] ?? $stats['courses'] }} active programmes</div>
        </div>
        <div class="stat-icon icon-navy">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Subjects Catalog</div>
            <div class="stat-value">{{ $stats['subjects'] }}</div>
            <div class="stat-meta">Core, General &amp; Elective</div>
        </div>
        <div class="stat-icon icon-crimson">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Curriculum Mappings</div>
            <div class="stat-value">{{ $stats['courseSubjects'] }}</div>
            <div class="stat-meta">Course ↔ Subject pairs</div>
        </div>
        <div class="stat-icon icon-indigo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Active Enrollments</div>
            <div class="stat-value">{{ $stats['enrollments'] }}</div>
            <div class="stat-meta">Assigned to ClassGroups</div>
        </div>
        <div class="stat-icon icon-emerald">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Scheduled Slots</div>
            <div class="stat-value">{{ $stats['timetables'] }}</div>
            <div class="stat-meta">Weekly timetable sessions</div>
        </div>
        <div class="stat-icon icon-amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Quick Operational Workflows</div>
            <div class="card-subtitle">Jump directly to Module 2 curriculum operations or teammate modules</div>
        </div>
    </div>

    <div class="quick-actions-grid">
        <a href="{{ route('admin.courses.index') }}" class="action-tile">
            <div class="stat-icon icon-navy" style="width:38px;height:38px;border-radius:9px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            </div>
            <div>
                <div class="action-tile-title">Academic Courses</div>
                <div class="action-tile-desc">View programmes &amp; live M1 student counts</div>
            </div>
        </a>

        <a href="{{ route('admin.subjects.index') }}" class="action-tile">
            <div class="stat-icon icon-crimson" style="width:38px;height:38px;border-radius:9px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
            <div>
                <div class="action-tile-title">Subjects Catalog</div>
                <div class="action-tile-desc">Credit hours, categories &amp; subject codes</div>
            </div>
        </a>

        <a href="{{ route('admin.courseSubjects.index') }}" class="action-tile">
            <div class="stat-icon icon-indigo" style="width:38px;height:38px;border-radius:9px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
            </div>
            <div>
                <div class="action-tile-title">Course-Subject Mapping</div>
                <div class="action-tile-desc">Link curriculum &amp; view M3 timetable slots</div>
            </div>
        </a>

        <a href="{{ route('admin.timetables.index') }}" class="action-tile">
            <div class="stat-icon icon-amber" style="width:38px;height:38px;border-radius:9px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </div>
            <div>
                <div class="action-tile-title">Timetables &amp; Groups</div>
                <div class="action-tile-desc">Module 3 ClassGroups &amp; scheduled slots</div>
            </div>
        </a>
    </div>
</div>

<div class="grid-2">
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <div>
                <div class="card-title">Courses by Faculty</div>
                <div class="card-subtitle">Active TAR UMT programme distribution</div>
            </div>
            <a href="{{ route('admin.courses.index') }}" class="btn btn-secondary btn-sm">View All</a>
        </div>

        @php
            $totalCourses = max(1, (int) $stats['courses']);
        @endphp
        @forelse($facultyBreakdown ?? [] as $row)
            @php $pct = round(($row->total / $totalCourses) * 100); @endphp
            <div class="bar-row">
                <div class="bar-label">
                    <span>{{ $row->faculty }}</span>
                    <span>{{ $row->total }} {{ $row->total === 1 ? 'course' : 'courses' }} ({{ $pct }}%)</span>
                </div>
                <div class="bar-track">
                    <div class="bar-fill" style="width: {{ $pct }}%;"></div>
                </div>
            </div>
        @empty
            <p style="color:#64748B;font-size:0.86rem;">No faculty distribution data available.</p>
        @endforelse
    </div>

    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <div>
                <div class="card-title">Module 2 Integration Overview</div>
                <div class="card-subtitle">Ko Soon Lee (25WMR12907) · Course &amp; Subject Architecture</div>
            </div>
            <span class="badge badge-active">Production Ready</span>
        </div>

        <div style="display:grid;gap:10px;font-size:0.85rem;color:#334155;">
            <div style="display:flex;justify-content:space-between;padding:8px 12px;background:#F8FAFC;border-radius:8px;border:1px solid #EEF2F6;">
                <span><strong>Design Pattern</strong></span>
                <span>GoF Structural Facade (5 Subsystems)</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:8px 12px;background:#F8FAFC;border-radius:8px;border:1px solid #EEF2F6;">
                <span><strong>Web Services (IFA)</strong></span>
                <span>Port 8000 Consumer ↔ Port 8001 API</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:8px 12px;background:#F8FAFC;border-radius:8px;border:1px solid #EEF2F6;">
                <span><strong>Consumed Modules</strong></span>
                <span>Module 1 (Enrollments) &amp; Module 3 (Timetables)</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:8px 12px;background:#F8FAFC;border-radius:8px;border:1px solid #EEF2F6;">
                <span><strong>Security Controls</strong></span>
                <span>HMAC Bearer + RBAC + <code>DB::disconnect()</code></span>
            </div>
        </div>
    </div>
</div>
@endsection
