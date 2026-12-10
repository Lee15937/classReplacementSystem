{{-- @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module --}}
@extends('layouts.app')

@section('title', 'Review Appeal ' . $appeal->appealId)
@section('header', 'Review Replacement Appeal')
@section('breadcrumb')
    <span>Operations</span> <span>/</span> <a href="{{ route('admin.appeals.index') }}">Student Appeals</a> <span>/</span> <span>{{ $appeal->appealId }}</span>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Appeal {{ $appeal->appealId }}</div>
            <div class="card-subtitle">Submitted {{ $appeal->created_at?->format('Y-m-d H:i') }} · {{ ucfirst($appeal->status) }}</div>
        </div>
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.appeals.index') }}">Back to queue</a>
    </div>
    <div class="form-grid">
        <div><strong>Student</strong><br>{{ $appeal->student?->name }} ({{ $appeal->studentId }}) · {{ $appeal->student?->department }}</div>
        <div><strong>Appeal type</strong><br>{{ ucfirst($appeal->appealType ?? 'Not specified') }}</div>
        <div><strong>Replacement</strong><br>{{ $appeal->replacementId }}</div>
        <div><strong>Class</strong><br>{{ $appeal->replacement?->timetable?->courseSubject?->subject?->subjectCode }} · {{ $appeal->replacement?->timetable?->classGroup?->groupCode }}</div>
        <div><strong>Replacement date/time</strong><br>{{ $appeal->replacement?->replacementDate }} · {{ substr($appeal->replacement?->startTime ?? '', 0, 5) }}–{{ substr($appeal->replacement?->endTime ?? '', 0, 5) }}</div>
        <div><strong>Venue</strong><br>{{ $appeal->replacement?->venueAllocation?->venue?->venueCode ?? 'Unassigned' }}</div>
        @php($rosterEntry = $appeal->replacement?->roster?->firstWhere('studentId', $appeal->studentId))
        <div><strong>Replacement roster</strong><br>{{ ucfirst($rosterEntry?->status ?? 'not assigned') }}</div>
    </div>

    <div class="form-group" style="margin-top:24px;">
        <label>Student justification</label>
        <div class="card" style="margin:0;white-space:pre-wrap;">{{ $appeal->reason }}</div>
    </div>
    <div class="form-group">
        <label>Supporting evidence</label>
        @if($appeal->evidencePath)
            <a class="btn btn-secondary btn-sm" href="{{ route('admin.appeals.evidence', $appeal->appealId) }}">Download private evidence</a>
        @else
            <div>No evidence attached.</div>
        @endif
    </div>

    @if($appeal->status === 'pending')
        <form method="POST" action="{{ route('admin.appeals.review', $appeal->appealId) }}">
            @csrf
            @method('PUT')
            <div class="form-group">
                <label for="adminRemarks">Administrative remarks</label>
                <textarea id="adminRemarks" name="adminRemarks" rows="3" maxlength="2000">{{ old('adminRemarks') }}</textarea>
                @error('adminRemarks') <div class="error-text">{{ $message }}</div> @enderror
            </div>
            @error('status') <div class="error-text">{{ $message }}</div> @enderror
            <div class="form-actions">
                <button class="btn btn-crimson" type="submit" name="status" value="approved">Approve appeal</button>
                <button class="btn btn-secondary" type="submit" name="status" value="rejected">Reject appeal</button>
            </div>
        </form>
    @else
        <div class="card-subtitle">Reviewed by {{ $appeal->reviewer?->name ?? 'an administrator' }}. Remarks: {{ $appeal->adminRemarks ?: '—' }}</div>
    @endif
</div>
@endsection
