{{--
  TAR UMT Institutional Portal — Split-Screen Login View
  @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
  @coauthor Ko Soon Lee (25WMR12907) - TAR UMT Portal UI Design System
--}}
@extends('layouts.app')

@section('title', 'Sign In')

@section('content')
<div class="login-shell">
    <section class="login-brand-panel">
        <div style="display:flex;align-items:center;gap:14px;position:relative;z-index:1;">
            <div class="brand-crest" style="width:48px;height:48px;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                </svg>
            </div>
            <div>
                <div style="font-size:1.1rem;font-weight:800;letter-spacing:0.4px;">TAR UMT</div>
                <div style="font-size:0.78rem;color:#CBD5E1;">Tunku Abdul Rahman University of Management and Technology</div>
            </div>
        </div>

        <div class="login-hero-content">
            <div class="hero-eyebrow">Academic Operations · Kuala Lumpur Main Campus</div>
            <h2>Class Replacement Management System</h2>
            <p>
                A unified university platform streamlining curriculum mapping, clash-free timetable coordination,
                campus venue allocation, and class replacement appeals across TAR UMT faculties.
            </p>

            <div class="feature-list">
                <div class="feature-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#FACC15" stroke-width="2" style="flex-shrink:0;margin-top:2px;"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    <div>
                        <strong>Centralized Curriculum &amp; Subject Governance</strong>
                        <span>Manage academic programmes, credit hours, and Course-Subject mappings with real-time enrollment &amp; schedule insights.</span>
                    </div>
                </div>
                <div class="feature-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6EE7B7" stroke-width="2" style="flex-shrink:0;margin-top:2px;"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <div>
                        <strong>Clash-Free Scheduling &amp; Venue Allocation</strong>
                        <span>Coordinate ClassGroups, lecturer availability, and physical venues with cross-module IFA web services.</span>
                    </div>
                </div>
                <div class="feature-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#93C5FD" stroke-width="2" style="flex-shrink:0;margin-top:2px;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <div>
                        <strong>Role-Based Security &amp; Audit Integrity</strong>
                        <span>Protected by session regeneration, brute-force lockout, HMAC-signed internal APIs, and strict RBAC.</span>
                    </div>
                </div>
            </div>
        </div>

        <div style="font-size:0.78rem;color:#94A3B8;position:relative;z-index:1;">
            © {{ date('Y') }} TAR UMT · BMIT3173 Integrative Programming (Group 2)
        </div>
    </section>

    <section class="login-form-panel">
        <div class="login-card">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                <span class="badge badge-navy">AY 2026/2027 · S2</span>
                <span style="font-size:0.76rem;color:#64748B;">Single Portal Sign-In</span>
            </div>

            <h3>Welcome back</h3>
            <p class="login-sub">Sign in with your TAR UMT staff or student email address.</p>

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}">
                @csrf

                <div class="form-group">
                    <label for="email">TAR UMT Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="name@tarumt.edu.my" required autofocus>
                    @error('email') <div class="error-text">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    @error('password') <div class="error-text">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-crimson" style="width:100%;padding:11px 16px;font-size:0.92rem;margin-top:4px;">
                    Sign In to Portal
                </button>
            </form>

            <p style="margin-top:16px;text-align:right;"><a href="{{ route('password.request') }}">Forgot password?</a></p>

            <div class="demo-box">
                <div class="demo-box-title">Quick Demo Role Fill (Password: Password@123)</div>
                <div class="demo-pills">
                    <button type="button" class="demo-pill-btn" onclick="fillDemo('admin@tarumt.edu.my')">Admin</button>
                    <button type="button" class="demo-pill-btn" onclick="fillDemo('tanml@tarumt.edu.my')">Lecturer</button>
                    <button type="button" class="demo-pill-btn" onclick="fillDemo('kosl@student.tarumt.edu.my')">Student</button>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
function fillDemo(email) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'Password@123';
}
</script>
@endsection
