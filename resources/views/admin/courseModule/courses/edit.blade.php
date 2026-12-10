{{--
  Course Management — Edit Course Form
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', 'Edit Course ' . $course->courseId)
@section('header', 'Edit Academic Course · ' . $course->courseId)
@section('breadcrumb')
    <span>Curriculum</span> <span>/</span> <a href="{{ route('admin.courses.index') }}">Courses</a> <span>/</span> <span>Edit {{ $course->courseId }}</span>
@endsection

@section('content')
<div class="card form-card">
    <div class="card-header">
        <div>
            <div class="card-title">Update Programme ({{ $course->courseId }})</div>
            <div class="card-subtitle">Modify programme code, title, faculty, or active offering status.</div>
        </div>
        <a href="{{ route('admin.courses.index') }}" class="btn btn-secondary btn-sm">← Back to Courses</a>
    </div>

    <form method="POST" action="{{ route('admin.courses.update', $course->courseId) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="form-group">
                <label>Course ID</label>
                <input type="text" value="{{ $course->courseId }}" disabled>
            </div>

            <div class="form-group">
                <label for="courseCode">Course Code <span class="req">*</span></label>
                <input type="text" id="courseCode" name="courseCode" value="{{ old('courseCode', $course->courseCode) }}" required>
                @error('courseCode') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="courseName">Full Programme Name <span class="req">*</span></label>
            <input type="text" id="courseName" name="courseName" value="{{ old('courseName', $course->courseName) }}" required>
            @error('courseName') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="faculty">Faculty <span class="req">*</span></label>
                <input type="text" id="faculty" name="faculty" value="{{ old('faculty', $course->faculty) }}" required>
                @error('faculty') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="status">Programme Status <span class="req">*</span></label>
                <select id="status" name="status" required>
                    <option value="active" {{ old('status', $course->status) === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status', $course->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                @if(($activeTimetableCount ?? 0) > 0 && $course->status === 'active')
                    <div class="form-hint">This course has {{ $activeTimetableCount }} scheduled timetable {{ \Illuminate\Support\Str::plural('session', $activeTimetableCount) }} and cannot be set to Inactive until those slots are removed.</div>
                @endif
                @error('status') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('admin.courses.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
