{{--
  Subject Management — Create Subject Form
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', 'Add Subject')
@section('header', 'Add New Academic Subject')
@section('breadcrumb')
    <span>Curriculum</span> <span>/</span> <a href="{{ route('admin.subjects.index') }}">Subjects</a> <span>/</span> <span>Add Subject</span>
@endsection

@section('content')
<div class="card form-card">
    <div class="card-header">
        <div>
            <div class="card-title">Register Academic Subject</div>
            <div class="card-subtitle">Subject IDs are automatically generated in <code>S0001</code> format.</div>
        </div>
        <a href="{{ route('admin.subjects.index') }}" class="btn btn-secondary btn-sm">← Back to Subjects</a>
    </div>

    <form method="POST" action="{{ route('admin.subjects.store') }}">
        @csrf

        <div class="form-grid">
            <div class="form-group">
                <label>Generated Subject ID</label>
                <input type="text" value="{{ $nextSubjectId }}" disabled>
            </div>

            <div class="form-group">
                <label for="subjectCode">Subject Code <span class="req">*</span></label>
                <input type="text" id="subjectCode" name="subjectCode" value="{{ old('subjectCode') }}" placeholder="e.g. BMIT3173" required>
                @error('subjectCode') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="subjectName">Subject Name <span class="req">*</span></label>
            <input type="text" id="subjectName" name="subjectName" value="{{ old('subjectName') }}" placeholder="e.g. Integrative Programming" required>
            @error('subjectName') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="creditHours">Credit Hours (1–6) <span class="req">*</span></label>
                <input type="number" id="creditHours" name="creditHours" min="1" max="6" value="{{ old('creditHours', 3) }}" required>
                @error('creditHours') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="category">Category <span class="req">*</span></label>
                <select id="category" name="category" required>
                    <option value="Core" {{ old('category', 'Core') === 'Core' ? 'selected' : '' }}>Core</option>
                    <option value="General" {{ old('category') === 'General' ? 'selected' : '' }}>General</option>
                    <option value="Elective" {{ old('category') === 'Elective' ? 'selected' : '' }}>Elective</option>
                </select>
                @error('category') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="status">Status <span class="req">*</span></label>
                <select id="status" name="status" required>
                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-crimson">Create Subject</button>
            <a href="{{ route('admin.subjects.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
