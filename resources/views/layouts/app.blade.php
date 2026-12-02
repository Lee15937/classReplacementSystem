{{--
  Shared Institutional Portal Layout — TAR UMT Class Replacement Management System
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module & Shared UI System
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TAR UMT CRMS') — TAR UMT Class Replacement Portal</title>
    <link rel="stylesheet" href="{{ asset('css/tarumt-crms.css') }}">
</head>
<body>
@auth
@php
    $currentUser = auth()->user();
    $initials = collect(explode(' ', trim($currentUser->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar(false)"></div>

<div class="app-shell">
    <aside class="sidebar" id="appSidebar">
        <div class="sidebar-brand">
            <div class="brand-crest" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                </svg>
            </div>
            <div class="brand-text">
                <h1>TAR UMT CRMS</h1>
                <span>Academic Operations Portal</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            @if($currentUser->role === 'admin')
                <div class="nav-section">Overview</div>
                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                    <span>Admin Dashboard</span>
                </a>

                <div class="nav-section">Curriculum (Module 2)</div>
                <a class="nav-link {{ request()->routeIs('admin.courses*') ? 'active' : '' }}" href="{{ route('admin.courses.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    <span>Academic Courses</span>
                    <span class="nav-tag live">M2</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.subjects*') ? 'active' : '' }}" href="{{ route('admin.subjects.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Subjects Catalog</span>
                    <span class="nav-tag live">M2</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.courseSubjects*') ? 'active' : '' }}" href="{{ route('admin.courseSubjects.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                    <span>Course-Subject Map</span>
                    <span class="nav-tag live">M2</span>
                </a>

                <div class="nav-section">University Modules</div>
                <a class="nav-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Users &amp; Enrollments</span>
                    <span class="nav-tag">M1</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.timetables*') ? 'active' : '' }}" href="{{ route('admin.timetables.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Timetable &amp; Groups</span>
                    <span class="nav-tag">M3</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.venues*') ? 'active' : '' }}" href="{{ route('admin.venues.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/></svg>
                    <span>Campus Venues</span>
                    <span class="nav-tag">M4</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.appeals*') ? 'active' : '' }}" href="{{ route('admin.appeals.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                    <span>Replacements &amp; Appeals</span>
                    <span class="nav-tag">M5</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.replacements*') ? 'active' : '' }}" href="{{ route('admin.replacements.index') }}">
                    <span>Replacement Requests</span>
                    <span class="nav-tag">M5</span>
                </a>
            @elseif($currentUser->role === 'lecturer')
                <div class="nav-section">Lecturer Portal</div>
                <a class="nav-link {{ request()->routeIs('lecturer.dashboard') ? 'active' : '' }}" href="{{ route('lecturer.dashboard') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                    <span>Lecturer Dashboard</span>
                </a>
                <a class="nav-link {{ request()->routeIs('lecturer.replacements*') ? 'active' : '' }}" href="{{ route('lecturer.replacements.create') }}">
                    <span>Request Replacement</span>
                    <span class="nav-tag">M5</span>
                </a>
            @else
                <div class="nav-section">Student Portal</div>
                <a class="nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}" href="{{ route('student.dashboard') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                    <span>Student Dashboard</span>
                </a>
                <a class="nav-link {{ request()->routeIs('student.appeals*') ? 'active' : '' }}" href="{{ route('student.appeals.index') }}">
                    <span>My Replacement Appeals</span>
                    <span class="nav-tag">M5</span>
                </a>
            @endif
        </nav>

        <div class="sidebar-footer">
            <strong>TAR UMT · Kuala Lumpur</strong>
            <span>BMIT3173 Integrative Programming</span>
        </div>
    </aside>

    <div class="main-wrap">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" onclick="toggleSidebar(true)" aria-label="Open menu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div class="topbar-title-group">
                    <div class="breadcrumbs">
                        <a href="{{ $currentUser->role === 'admin' ? route('admin.dashboard') : ($currentUser->role === 'lecturer' ? route('lecturer.dashboard') : route('student.dashboard')) }}">TAR UMT Portal</a>
                        @hasSection('breadcrumb')
                            <span>/</span>
                            @yield('breadcrumb')
                        @endif
                    </div>
                    <div class="topbar-title">@yield('header', 'TAR UMT Class Replacement Management System')</div>
                </div>
            </div>

            <div class="topbar-right">
                <div class="term-pill" title="Current Academic Session">
                    <span class="term-dot"></span>
                    <span>AY 2026/2027 · Semester 2</span>
                </div>

                <div class="user-chip">
                    <div class="user-avatar">{{ $initials ?: 'U' }}</div>
                    <div class="user-meta">
                        <div class="user-name">{{ $currentUser->name }}</div>
                        <div class="user-sub">{{ $currentUser->userId }}</div>
                    </div>
                    <span class="role-pill">{{ $currentUser->role }}</span>
                </div>

                <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <div>{{ session('error') }}</div>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <div>{{ session('warning') }}</div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
function toggleSidebar(open) {
    var sb = document.getElementById('appSidebar');
    var bd = document.getElementById('sidebarBackdrop');
    if (sb && bd) {
        sb.classList.toggle('open', open);
        bd.classList.toggle('open', open);
    }
}
</script>
@else
    @yield('content')
@endauth
</body>
</html>
