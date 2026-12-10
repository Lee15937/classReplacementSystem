{{--
  Course Management — Create Course Form
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', 'Add Course')
@section('header', 'Add New Academic Course')
@section('breadcrumb')
    <span>Curriculum</span> <span>/</span> <a href="{{ route('admin.courses.index') }}">Courses</a> <span>/</span> <span>Add Course</span>
@endsection

@section('content')
<div class="card form-card">
    <div class="card-header">
        <div>
            <div class="card-title">Register Academic Programme</div>
            <div class="card-subtitle">Course IDs are automatically generated sequentially (<code>C0001</code> format).</div>
        </div>
        <a href="{{ route('admin.courses.index') }}" class="btn btn-secondary btn-sm">← Back to Courses</a>
    </div>

    <form method="POST" action="{{ route('admin.courses.store') }}">
        @csrf

        <div class="form-grid">
            <div class="form-group">
                <label>Generated Course ID</label>
                <input type="text" value="{{ $nextCourseId }}" disabled>
            </div>

            <div class="form-group">
                <label for="courseCode">Course Code <span class="req">*</span></label>
                <input type="text" id="courseCode" name="courseCode" value="{{ old('courseCode') }}" placeholder="e.g. RSD, RDS, RIT" required>
                <div class="form-hint">Alphanumeric TAR UMT programme code (e.g. RSD).</div>
                @error('courseCode') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="courseName">Full Programme Name <span class="req">*</span></label>
            <input type="text" id="courseName" name="courseName" value="{{ old('courseName') }}" placeholder="e.g. Bachelor of Software Engineering (Honours)" required>
            @error('courseName') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="faculty">Faculty <span class="req">*</span></label>
                <input type="text" id="faculty" name="faculty" value="{{ old('faculty', 'FOCS') }}" placeholder="e.g. FOCS, FAET, FAFB" required>
                @error('faculty') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="status">Programme Status <span class="req">*</span></label>
                <select id="status" name="status" required>
                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-crimson">Create Course</button>
            <a href="{{ route('admin.courses.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
