{{--
  Shared Ant Design 5.x ProLayout Shell — TAR UMT Class Replacement Management System
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module & Shared UI System
  @coauthor Edison Wong Ka Wang (25WMR09826) - Shared account dropdown
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TAR UMT CRMS') — TAR UMT CRMS</title>
    <link rel="stylesheet" href="{{ asset('css/tarumt-crms.css') }}">
    <link rel="stylesheet" href="{{ asset('css/account-menu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/notification-menu.css') }}">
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
    $homeRoute = match ($currentUser->role) {
        'admin' => route('admin.dashboard'),
        'lecturer' => route('lecturer.dashboard'),
        default => route('student.dashboard'),
    };
    $hasNotificationsTable = \Illuminate\Support\Facades\Schema::hasTable('notifications');
    $unreadNotificationCount = $hasNotificationsTable ? $currentUser->unreadNotifications()->count() : 0;
    $recentNotifications = $hasNotificationsTable ? $currentUser->notifications()->limit(5)->get() : collect();
@endphp

<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar(false)"></div>

<div class="app-shell">
    <!-- Ant Design Light Sider -->
    <aside class="sidebar" id="appSidebar">
        <div class="sidebar-brand">
            <div class="brand-crest" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                </svg>
            </div>
            <div class="brand-text">
                <h1>TAR UMT CRMS</h1>
                <span>Academic Operations</span>
            </div>
        </div>

        <nav class="sidebar-nav" aria-label="Main Navigation">
            @if($currentUser->role === 'admin')
                <div class="nav-section">Overview</div>
                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" title="Dashboard">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                    <span>Dashboard</span>
                </a>

                <div class="nav-section">Curriculum</div>
                <a class="nav-link {{ request()->routeIs('admin.courses*') ? 'active' : '' }}" href="{{ route('admin.courses.index') }}" title="Courses">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    <span>Courses</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.subjects*') ? 'active' : '' }}" href="{{ route('admin.subjects.index') }}" title="Subjects">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Subjects</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.courseSubjects*') ? 'active' : '' }}" href="{{ route('admin.courseSubjects.index') }}" title="Course-Subject Map">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                    <span>Course-Subject Map</span>
                </a>

                <div class="nav-section">Operations</div>
                <a class="nav-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}" title="Users & Enrollments">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Users &amp; Enrollments</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.timetables*') ? 'active' : '' }}" href="{{ route('admin.timetables.index') }}" title="Class Groups & Timetables">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Class Groups &amp; Timetables</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.venues*') ? 'active' : '' }}" href="{{ route('admin.venues.index') }}" title="Campus Venues">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span>Campus Venues</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.replacements*') ? 'active' : '' }}" href="{{ route('admin.replacements.index') }}" title="Replacement Requests">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                    <span>Replacement Requests</span>
                </a>
                <a class="nav-link {{ request()->routeIs('admin.appeals*') ? 'active' : '' }}" href="{{ route('admin.appeals.index') }}" title="Student Appeals">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <span>Student Appeals</span>
                </a>
            @elseif($currentUser->role === 'lecturer')
                <div class="nav-section">Lecturer Portal</div>
                <a class="nav-link {{ request()->routeIs('lecturer.dashboard') ? 'active' : '' }}" href="{{ route('lecturer.dashboard') }}" title="Dashboard">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                    <span>Dashboard</span>
                </a>
                <a class="nav-link {{ request()->routeIs('lecturer.timetable') ? 'active' : '' }}" href="{{ route('lecturer.timetable') }}" title="My Teaching Timetable">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>My Teaching Timetable</span>
                </a>
                <a class="nav-link {{ request()->routeIs('lecturer.replacements*') ? 'active' : '' }}" href="{{ route('lecturer.replacements.create') }}" title="Replacement Requests">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                    <span>Replacement Requests</span>
                </a>
            @else
                <div class="nav-section">Student Portal</div>
                <a class="nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}" href="{{ route('student.dashboard') }}" title="Dashboard">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                    <span>Dashboard</span>
                </a>
                <a class="nav-link {{ request()->routeIs('student.timetable') ? 'active' : '' }}" href="{{ route('student.timetable') }}" title="My Class Timetable">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>My Class Timetable</span>
                </a>
                <a class="nav-link {{ request()->routeIs('student.appeals*') ? 'active' : '' }}" href="{{ route('student.appeals.index') }}" title="Replacement Appeals">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>My Replacement Appeals</span>
                </a>
            @endif
        </nav>

        <div class="sidebar-footer">
            <button type="button" class="collapse-btn" onclick="toggleDesktopCollapse()" aria-label="Collapse menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
                <span>Collapse Menu</span>
            </button>
        </div>
    </aside>

    <!-- Main Shell -->
    <div class="main-wrap">
        <!-- Fixed Light Top Header -->
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" onclick="toggleSidebar(true)" aria-label="Open menu">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <span class="topbar-brand-mobile">TAR UMT CRMS</span>
            </div>

            <div class="topbar-right">
                <span class="term-pill">
                    <span class="term-dot"></span>
                    <span>AY 2026/2027 · Sem 2</span>
                </span>

                <details class="notification-menu" id="notification-menu">
                    <summary class="notification-trigger" aria-label="Notifications, {{ $unreadNotificationCount }} unread">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                            <path d="M10 21h4"/>
                        </svg>
                        @if($unreadNotificationCount > 0)
                            <span class="notification-count">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                        @endif
                    </summary>
                    <div class="notification-panel">
                        <div class="notification-panel-header">
                            <strong>Notifications</strong>
                            @if($unreadNotificationCount > 0)
                                <form method="POST" action="{{ route('notifications.read-all') }}">
                                    @csrf
                                    <button type="submit" class="notification-mark-all">Mark all read</button>
                                </form>
                            @endif
                        </div>
                        <div class="notification-list">
                            @forelse($recentNotifications as $notification)
                                <form method="POST" action="{{ route('notifications.open', $notification->id) }}" class="notification-entry {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                                    @csrf
                                    <button type="submit" class="notification-entry-button">
                                        <span class="notification-entry-indicator" aria-hidden="true"></span>
                                        <span class="notification-entry-copy">
                                            <span class="notification-entry-message">{{ $notification->data['message'] ?? 'You have a new notification.' }}</span>
                                            <span class="notification-entry-time">{{ $notification->created_at?->diffForHumans() }}</span>
                                        </span>
                                    </button>
                                </form>
                            @empty
                                <p class="notification-empty">You’re all caught up.</p>
                            @endforelse
                        </div>
                        <a class="notification-view-all" href="{{ route('notifications.index') }}">View all notifications</a>
                    </div>
                </details>

                <details class="account-menu" id="account-menu">
                    <summary class="user-chip account-menu-trigger" aria-label="Account settings for {{ $currentUser->name }}">
                        <span class="user-avatar">{{ $initials ?: 'U' }}</span>
                        <span class="user-name">{{ $currentUser->name }}</span>
                        <span class="role-pill">{{ $currentUser->role }}</span>
                        <svg class="account-menu-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="account-menu-panel">
                        <div class="account-menu-identity"><strong>{{ $currentUser->name }}</strong><span>{{ $currentUser->userId }} · {{ ucfirst($currentUser->role) }}</span></div>
                        <a class="account-menu-item" href="{{ route('account.profile.edit') }}">Edit Profile</a>
                        <a class="account-menu-item" href="{{ route('account.password.edit') }}">Change Password</a>
                        <form method="POST" action="{{ route('logout') }}" class="account-menu-logout">
                            @csrf
                            <button type="submit" class="account-menu-item account-menu-signout">Sign Out</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <!-- Ant Design PageContainer Header -->
        <div class="page-container-header">
            <div>
                <nav class="breadcrumbs" aria-label="Breadcrumb">
                    <a href="{{ $homeRoute }}">Home</a>
                    @hasSection('breadcrumb')
                        <span>/</span>
                        @yield('breadcrumb')
                    @endif
                </nav>
                <h1 class="page-title">@yield('header', 'TAR UMT Class Replacement Management System')</h1>
                @hasSection('subtitle')
                    <div class="page-subtitle">@yield('subtitle')</div>
                @endif
            </div>
            @hasSection('header_actions')
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    @yield('header_actions')
                </div>
            @endif
        </div>

        <!-- Main Canvas (#f5f5f5) -->
        <main class="content">
            @if(session('success'))
                <div class="alert alert-success">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#52c41a" stroke-width="2.2" style="flex-shrink:0;margin-top:3px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#ff4d4f" stroke-width="2.2" style="flex-shrink:0;margin-top:3px;"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <div>{{ session('error') }}</div>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#faad14" stroke-width="2.2" style="flex-shrink:0;margin-top:3px;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <div>{{ session('warning') }}</div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('js/account-menu.js') }}" defer></script>
<div class="confirm-overlay" id="confirmOverlay" hidden>
    <section class="confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="confirmTitle" aria-describedby="confirmMessage">
        <h2 id="confirmTitle">Confirm action</h2>
        <p id="confirmMessage"></p>
        <div class="confirm-actions">
            <button class="btn btn-secondary" type="button" id="confirmCancel">Cancel</button>
            <button class="btn btn-danger" type="button" id="confirmAccept">Delete</button>
        </div>
    </section>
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
function toggleDesktopCollapse() {
    var sb = document.getElementById('appSidebar');
    if (sb) {
        sb.classList.toggle('collapsed');
    }
}

(() => {
    const overlay = document.getElementById('confirmOverlay');
    if (!overlay) return;
    const title = document.getElementById('confirmTitle');
    const message = document.getElementById('confirmMessage');
    const cancel = document.getElementById('confirmCancel');
    const accept = document.getElementById('confirmAccept');
    let pendingForm = null;
    let previousFocus = null;

    const close = () => {
        overlay.hidden = true;
        document.body.style.overflow = '';
        pendingForm = null;
        previousFocus?.focus();
    };

    document.addEventListener('submit', event => {
        const form = event.target.closest('form[data-confirm-title]');
        if (!form) return;
        if (form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;
            return;
        }
        event.preventDefault();
        pendingForm = form;
        previousFocus = document.activeElement;
        title.textContent = form.dataset.confirmTitle;
        message.textContent = form.dataset.confirmMessage;
        overlay.hidden = false;
        document.body.style.overflow = 'hidden';
        cancel.focus();
    });

    cancel.addEventListener('click', close);
    accept.addEventListener('click', () => {
        if (!pendingForm) return close();
        const form = pendingForm;
        overlay.hidden = true;
        document.body.style.overflow = '';
        pendingForm = null;
        form.dataset.confirmed = 'true';
        form.requestSubmit();
    });
    overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !overlay.hidden) close();
    });
})();
</script>
@else
    @yield('content')
@endauth
</body>
</html>
