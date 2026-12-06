{{--
  Lecturer Dashboard — Ant Design 5.x ProLayout
  @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
  @coauthor Ko Soon Lee (25WMR12907) - Ant Design 5.x UI System
--}}
@extends('layouts.app')

@section('title', 'Lecturer Dashboard')
@section('header', 'Lecturer Academic Portal')
@section('breadcrumb')
    <span>Dashboard</span>
@endsection
@section('header_actions')
    <a href="{{ route('lecturer.replacements.create') }}" class="btn btn-primary">+ Request Class Replacement</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="card-title">Staff Profile Summary</div>
        <span class="badge badge-active">Active Staff</span>
    </div>
    <table class="ant-descriptions">
        <tbody>
            <tr>
                <th>Staff Name</th>
                <td><strong>{{ $user->name }}</strong></td>
                <th>Staff ID</th>
                <td><span class="badge badge-navy">{{ $user->userId }}</span></td>
            </tr>
            <tr>
                <th>Department</th>
                <td>{{ $user->department ?? 'FOCS' }}</td>
                <th>University Email</th>
                <td>{{ $user->email }}</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Quick Lecturer Actions</div>
    </div>
    <div class="quick-actions-grid">
        <a href="{{ route('lecturer.replacements.create') }}" class="action-tile">
            <div class="stat-icon icon-blue" style="width:38px;height:38px;border-radius:8px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/></svg>
            </div>
            <div>
                <div class="action-tile-title">Submit Replacement Request</div>
                <div class="action-tile-desc">Schedule make-up class &amp; check rooms (Module 5)</div>
            </div>
        </a>
    </div>
</div>
@endsection
