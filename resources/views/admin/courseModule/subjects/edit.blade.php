{{--
  Subject Management — Edit Subject Form
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', 'Edit Subject ' . $subject->subjectId)
@section('header', 'Edit Academic Subject · ' . $subject->subjectId)
@section('breadcrumb')
    <span>Curriculum</span> <span>/</span> <a href="{{ route('admin.subjects.index') }}">Subjects</a> <span>/</span> <span>Edit {{ $subject->subjectId }}</span>
@endsection

@section('content')
<div class="card form-card">
    <div class="card-header">
        <div>
            <div class="card-title">Update Subject ({{ $subject->subjectId }})</div>
            <div class="card-subtitle">Modify subject code, title, credit hours, category, or status.</div>
        </div>
        <a href="{{ route('admin.subjects.index') }}" class="btn btn-secondary btn-sm">← Back to Subjects</a>
    </div>

    <form method="POST" action="{{ route('admin.subjects.update', $subject->subjectId) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="form-group">
                <label>Subject ID</label>
                <input type="text" value="{{ $subject->subjectId }}" disabled>
            </div>

            <div class="form-group">
                <label for="subjectCode">Subject Code <span class="req">*</span></label>
                <input type="text" id="subjectCode" name="subjectCode" value="{{ old('subjectCode', $subject->subjectCode) }}" required>
                @error('subjectCode') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="subjectName">Subject Name <span class="req">*</span></label>
            <input type="text" id="subjectName" name="subjectName" value="{{ old('subjectName', $subject->subjectName) }}" required>
            @error('subjectName') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="creditHours">Credit Hours (1–6) <span class="req">*</span></label>
                <input type="number" id="creditHours" name="creditHours" min="1" max="6" value="{{ old('creditHours', $subject->creditHours) }}" required>
                @error('creditHours') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="category">Category <span class="req">*</span></label>
                <select id="category" name="category" required>
                    <option value="Core" {{ old('category', $subject->category) === 'Core' ? 'selected' : '' }}>Core</option>
                    <option value="General" {{ old('category', $subject->category) === 'General' ? 'selected' : '' }}>General</option>
                    <option value="Elective" {{ old('category', $subject->category) === 'Elective' ? 'selected' : '' }}>Elective</option>
                </select>
                @error('category') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="status">Status <span class="req">*</span></label>
                <select id="status" name="status" required>
                    <option value="active" {{ old('status', $subject->status) === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status', $subject->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                @if(($activeTimetableCount ?? 0) > 0 && $subject->status === 'active')
                    <div class="form-hint">This subject has {{ $activeTimetableCount }} scheduled timetable {{ \Illuminate\Support\Str::plural('session', $activeTimetableCount) }} and cannot be set to Inactive until those slots are removed.</div>
                @endif
                @error('status') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('admin.subjects.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
