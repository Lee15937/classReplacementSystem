{{-- @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module --}}
@extends('layouts.app')

@section('title', 'Appeal Replacement Slot')
@section('header', 'Submit a Replacement Appeal')
@section('breadcrumb')
    <a href="{{ route('student.appeals.index') }}">My Appeals</a> <span>/</span> <span>New Appeal</span>
@endsection

@section('content')
<div class="card form-card">
    <div class="card-header">
        <div>
            <div class="card-title">Replacement {{ $replacement->replacementId }}</div>
            <div class="card-subtitle">
                {{ $replacement->timetable?->courseSubject?->subject?->subjectCode }}
                · {{ $replacement->replacementDate }}
                · {{ substr($replacement->startTime, 0, 5) }}–{{ substr($replacement->endTime, 0, 5) }}
                · {{ $replacement->venueAllocation?->venue?->venueCode }}
            </div>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data" action="{{ route('student.appeals.store', $replacement->replacementId) }}">
        @csrf
        <div class="form-group">
            <label for="appealType">Appeal reason type <span class="req">*</span></label>
            <select id="appealType" name="appealType" required>
                <option value="">Select a reason</option>
                <option value="clash" @selected(old('appealType') === 'clash')>Timetable clash</option>
                <option value="medical" @selected(old('appealType') === 'medical')>Medical reason</option>
            </select>
            <div class="form-hint">Timetable clashes are checked against your active class enrollments.</div>
            @error('appealType') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label for="reason">Justification <span class="req">*</span></label>
            <textarea id="reason" name="reason" rows="5" maxlength="2000" required>{{ old('reason') }}</textarea>
            @error('reason') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label for="evidence">Supporting evidence (PDF, JPG or PNG; max 5 MB)</label>
            <input type="file" id="evidence" name="evidence" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
            <div class="form-hint">Required for medical appeals. Files are stored privately and are only available to administrators.</div>
            @error('evidence') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-crimson">Submit Appeal</button>
            <a href="{{ route('student.appeals.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
