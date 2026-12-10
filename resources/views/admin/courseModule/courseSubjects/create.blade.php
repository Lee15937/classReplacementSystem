{{--
  Course-Subject Mapping — Create Form
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', 'Add Course-Subject Mapping')
@section('header', 'Add Course-Subject Mapping')
@section('breadcrumb')
    <span>Curriculum</span> <span>/</span> <a href="{{ route('admin.courseSubjects.index') }}">Course-Subject Map</a> <span>/</span> <span>Add Mapping</span>
@endsection

@section('content')
<div class="card form-card">
    <div class="card-header">
        <div>
            <div class="card-title">Create Curriculum Mapping</div>
            <div class="card-subtitle">Select an active course and subject pair. Duplicate mappings are automatically prevented.</div>
        </div>
        <a href="{{ route('admin.courseSubjects.index') }}" class="btn btn-secondary btn-sm">← Back to Mappings</a>
    </div>

    <form method="POST" action="{{ route('admin.courseSubjects.store') }}">
        @csrf

        <div class="form-group">
            <label>Generated Mapping ID</label>
            <input type="text" value="{{ $nextMappingId }}" disabled>
        </div>

        <div class="form-group">
            <label for="courseId">Select Academic Course <span class="req">*</span></label>
            <select id="courseId" name="courseId" required>
                <option value="">-- Choose an active TAR UMT course --</option>
                @foreach($courses as $c)
                    <option value="{{ $c->courseId }}" {{ old('courseId') === $c->courseId ? 'selected' : '' }}>
                        {{ $c->courseId }} — {{ $c->courseCode }}: {{ $c->courseName }}
                    </option>
                @endforeach
            </select>
            @error('courseId') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label for="subjectId">Select Academic Subject <span class="req">*</span></label>
            <select id="subjectId" name="subjectId" required>
                <option value="">-- Choose an active TAR UMT subject --</option>
                @foreach($subjects as $s)
                    <option value="{{ $s->subjectId }}" {{ old('subjectId') === $s->subjectId ? 'selected' : '' }}>
                        {{ $s->subjectId }} — {{ $s->subjectCode }}: {{ $s->subjectName }} ({{ $s->creditHours }} cr · {{ $s->category }})
                    </option>
                @endforeach
            </select>
            @error('subjectId') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-crimson">Create Mapping</button>
            <a href="{{ route('admin.courseSubjects.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
