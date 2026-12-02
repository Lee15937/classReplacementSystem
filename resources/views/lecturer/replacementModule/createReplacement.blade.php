{{-- @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module --}}
@extends('layouts.app')

@section('title', 'Request Class Replacement')
@section('header', 'Request a Class Replacement')
@section('breadcrumb')
    <span>Lecturer Portal</span> <span>/</span> <span>Replacement Request</span>
@endsection

@section('content')
<div class="card form-card">
    <div class="card-header">
        <div>
            <div class="card-title">Submit Replacement Request</div>
            <div class="card-subtitle">Choose one of your timetable slots. An administrator will review the request and lock the venue.</div>
        </div>
    </div>

    @if($timetables->isEmpty())
        <div class="alert alert-warning">No timetable slots are assigned to your lecturer account.</div>
    @else
        <form method="POST" action="{{ route('lecturer.replacements.store') }}">
            @csrf
            <div class="form-group">
                <label for="timetableId">Cancelled class timetable <span class="req">*</span></label>
                <select id="timetableId" name="timetableId" required>
                    <option value="">Select your class slot</option>
                    @foreach($timetables as $timetable)
                        <option value="{{ $timetable->timetableId }}" @selected(old('timetableId') === $timetable->timetableId)>
                            {{ $timetable->timetableId }} · {{ $timetable->courseSubject?->subject?->subjectCode }}
                            · {{ $timetable->classGroup?->groupCode }} · {{ $timetable->dayOfWeek }}
                            {{ substr($timetable->startTime, 0, 5) }}–{{ substr($timetable->endTime, 0, 5) }}
                        </option>
                    @endforeach
                </select>
                @error('timetableId') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="originalDate">Missed class date <span class="req">*</span></label>
                    <input type="date" id="originalDate" name="originalDate" value="{{ old('originalDate') }}" required>
                    <div class="form-hint">Must match the selected timetable’s weekday. The timetable currently records recurring slots only, so official cancellation must be verified by administration.</div>
                    @error('originalDate') <div class="error-text">{{ $message }}</div> @enderror
                </div>
                <div class="form-group">
                    <label for="replacementDate">Proposed replacement date <span class="req">*</span></label>
                    <input type="date" id="replacementDate" name="replacementDate" min="{{ now()->addDay()->toDateString() }}" value="{{ old('replacementDate') }}" required>
                    @error('replacementDate') <div class="error-text">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="startTime">Start time <span class="req">*</span></label>
                    <input type="time" id="startTime" name="startTime" value="{{ old('startTime') }}" required>
                    @error('startTime') <div class="error-text">{{ $message }}</div> @enderror
                </div>
                <div class="form-group">
                    <label for="endTime">End time <span class="req">*</span></label>
                    <input type="time" id="endTime" name="endTime" value="{{ old('endTime') }}" required>
                    @error('endTime') <div class="error-text">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="requestedVenueId">Requested venue <span class="req">*</span></label>
                <select id="requestedVenueId" name="requestedVenueId" required>
                    <option value="">Select a venue</option>
                    @foreach($venues as $venue)
                        <option value="{{ $venue->venueId }}" @selected(old('requestedVenueId') === $venue->venueId)>
                            {{ $venue->venueCode }} · {{ $venue->venueName }} · {{ $venue->block }} · Capacity {{ $venue->capacity }}
                        </option>
                    @endforeach
                </select>
                @error('requestedVenueId') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="reason">Reason for replacement <span class="req">*</span></label>
                <textarea id="reason" name="reason" rows="4" maxlength="2000" required>{{ old('reason') }}</textarea>
                @error('reason') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-crimson">Submit Request</button>
            </div>
        </form>
    @endif
</div>
@endsection
