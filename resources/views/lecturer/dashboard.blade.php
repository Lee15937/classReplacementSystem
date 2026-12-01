{{--
  Lecturer Portal Dashboard — TAR UMT CRMS
  @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
  @coauthor Ko Soon Lee (25WMR12907) - TAR UMT Portal UI Design System
--}}
@extends('layouts.app')

@section('title', 'Lecturer Dashboard')
@section('header', 'Lecturer Academic Portal')
@section('breadcrumb')
    <span>Lecturer Dashboard</span>
@endsection

@section('content')
<div class="hero-banner">
    <div>
        <div class="hero-eyebrow">TAR UMT Faculty Staff · {{ $user->department ?? 'FOCS' }}</div>
        <div class="hero-title">Welcome, {{ $user->name }}</div>
        <p class="hero-desc">Staff ID: {{ $user->userId }} &nbsp;|&nbsp; Email: {{ $user->email }}</p>
    </div>
</div>

<div class="alert alert-warning">
    <div>
        <strong>Teammate Starter View:</strong> Module 3 (Timetable) and Module 5 (Class Replacement Requests) will display your weekly teaching timetable and replacement request actions here.
    </div>
</div>
@endsection
