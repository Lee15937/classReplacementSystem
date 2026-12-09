{{--
  Centered Ant Design Pro LoginForm (Google Stitch Screen 1.1 — No Hero Panel)
  @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
  @coauthor Ko Soon Lee (25WMR12907) - Ant Design 5.x Portal UI Conversion
--}}
@extends('layouts.app')

@section('title', 'Sign In')

@section('content')
<main class="ant-login-page">
    <div class="ant-login-card">
        <div class="ant-login-brand">
            <div class="ant-login-logo" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                </svg>
            </div>
            <h1>TAR UMT CRMS</h1>
            <p>Class Replacement Management System</p>
        </div>

        @if(session('error'))
            <div class="alert alert-danger" style="padding:8px 12px;font-size:13px;">{{ session('error') }}</div>
        @endif
        @if(session('success'))
            <div class="alert alert-success" style="padding:8px 12px;font-size:13px;">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf

            <div class="form-group">
                <label for="email" style="display:none;">Email Address</label>
                <div class="ant-input-affix">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Email address (e.g. admin@tarumt.edu.my)" required autofocus>
                </div>
                @error('email') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="password" style="display:none;">Password</label>
                <div class="ant-input-affix">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <input type="password" id="password" name="password" placeholder="Password" required>
                    <button type="button" class="eye-toggle-btn" onclick="togglePasswordVisibility()" aria-label="Toggle password visibility">
                        <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>

                </div>
                @error('password') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="ant-login-row">
                <label class="ant-checkbox-label">
                    <input type="checkbox" name="remember" value="1">
                    <span>Remember me</span>
                </label>
                <a href="{{ route('password.request') }}">Forgot password?</a>
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Sign In</button>
        </form>

        <div class="ant-divider">Quick Demo Login</div>

        <div class="demo-pills">
            <button type="button" class="demo-pill-btn" onclick="fillDemo(@js($demoEmails['admin'] ?? 'admin@tarumt.edu.my'), 'Admin')">Admin</button>
            <button type="button" class="demo-pill-btn" onclick="fillDemo(@js($demoEmails['lecturer'] ?? 'tanml@tarumt.edu.my'), 'Lecturer')">Lecturer</button>
            <button type="button" class="demo-pill-btn" onclick="fillDemo(@js($demoEmails['student'] ?? 'kosl-wm23@student.tarumt.edu.my'), 'Student')">Student</button>
        </div>

        <div id="demoNotice" class="alert alert-info" style="display:none;margin-top:14px;margin-bottom:0;padding:8px 12px;font-size:12px;"></div>
    </div>

    <div class="ant-login-footer">
        TAR UMT · BMIT3173 Integrative Programming (AY 2026/2027 · Semester 2)
    </div>
</main>

<script>
function togglePasswordVisibility() {
    var input = document.getElementById('password');
    if (input) {
        input.type = input.type === 'password' ? 'text' : 'password';
    }
}
function fillDemo(email, roleLabel) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'Password@123';
    var notice = document.getElementById('demoNotice');
    if (notice) {
        notice.textContent = 'Demo credentials loaded for ' + roleLabel + ' (' + email + '). Click Sign In to continue.';
        notice.style.display = 'block';
    }
}
</script>
@endsection
