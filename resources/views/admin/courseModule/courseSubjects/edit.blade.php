{{--
  Course-Subject Mapping — Edit Form
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', 'Edit Mapping ' . $mapping->courseSubjectId)
@section('header', 'Edit Mapping · ' . $mapping->courseSubjectId)
@section('breadcrumb')
    <span>Curriculum</span> <span>/</span> <a href="{{ route('admin.courseSubjects.index') }}">Course-Subject Map</a> <span>/</span> <span>Edit {{ $mapping->courseSubjectId }}</span>
@endsection

@section('content')
<div class="card form-card">
    <div class="card-header">
        <div>
            <div class="card-title">Update Curriculum Mapping ({{ $mapping->courseSubjectId }})</div>
            <div class="card-subtitle">Reassign course or subject while preserving unique curriculum pair constraints.</div>
        </div>
        <a href="{{ route('admin.courseSubjects.index') }}" class="btn btn-secondary btn-sm">← Back to Mappings</a>
    </div>

    <form method="POST" action="{{ route('admin.courseSubjects.update', $mapping->courseSubjectId) }}">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label>Mapping ID</label>
            <input type="text" value="{{ $mapping->courseSubjectId }}" disabled>
        </div>

        <div class="form-group">
            <label for="courseId">Academic Course <span class="req">*</span></label>
            <select id="courseId" name="courseId" required>
                @foreach($courses as $c)
                    <option value="{{ $c->courseId }}" {{ old('courseId', $mapping->courseId) === $c->courseId ? 'selected' : '' }}>
                        {{ $c->courseId }} — {{ $c->courseCode }}: {{ $c->courseName }}{{ $c->status !== 'active' ? ' (Inactive — Current)' : '' }}
                    </option>
                @endforeach
            </select>
            @error('courseId') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label for="subjectId">Academic Subject <span class="req">*</span></label>
            <select id="subjectId" name="subjectId" required>
                @foreach($subjects as $s)
                    <option value="{{ $s->subjectId }}" {{ old('subjectId', $mapping->subjectId) === $s->subjectId ? 'selected' : '' }}>
                        {{ $s->subjectId }} — {{ $s->subjectCode }}: {{ $s->subjectName }} ({{ $s->creditHours }} cr{{ $s->status !== 'active' ? ' · Inactive — Current' : '' }})
                    </option>
                @endforeach
            </select>
            @error('subjectId') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('admin.courseSubjects.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
