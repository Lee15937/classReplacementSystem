{{--
  Subject Management — TAR UMT Institutional List View
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', 'Subjects Catalog')
@section('header', 'Subjects Catalog')
@section('breadcrumb')
    <span>Module 2</span> <span>/</span> <span>Subjects</span>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">TAR UMT Academic Subjects</div>
            <div class="card-subtitle">Maintain subject codes, credit hours, and classification categories across faculties.</div>
        </div>
        <a href="{{ route('admin.subjects.create') }}" class="btn btn-crimson">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Add Subject</span>
        </a>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('admin.subjects.index') }}" class="search-bar">
            <div class="search-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search subject ID, code, or name...">
            </div>
            <select name="category">
                <option value="">All Categories</option>
                <option value="Core" {{ $category === 'Core' ? 'selected' : '' }}>Core</option>
                <option value="General" {{ $category === 'General' ? 'selected' : '' }}>General</option>
                <option value="Elective" {{ $category === 'Elective' ? 'selected' : '' }}>Elective</option>
            </select>
            <select name="status">
                <option value="">All Statuses</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;">Apply Filter</button>
            @if($search || $category || $status)
                <a href="{{ route('admin.subjects.index') }}" class="btn btn-secondary btn-sm" style="height:38px;padding:0 14px;">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Subject ID</th>
                    <th>Subject</th>
                    <th>Credit Hours</th>
                    <th>Category</th>
                    <th>Mapped Courses</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subjects as $subject)
                    @php
                        $catClass = match($subject->category) {
                            'Core' => 'badge-core',
                            'General' => 'badge-general',
                            default => 'badge-elective',
                        };
                    @endphp
                    <tr>
                        <td><span class="badge badge-navy">{{ $subject->subjectId }}</span></td>
                        <td>
                            <div class="cell-primary">
                                <span class="badge badge-info" style="margin-right:6px;">{{ $subject->subjectCode }}</span>
                                {{ $subject->subjectName }}
                            </div>
                        </td>
                        <td><strong>{{ $subject->creditHours }}</strong> credits</td>
                        <td><span class="badge {{ $catClass }}">{{ $subject->category }}</span></td>
                        <td>{{ $subject->course_subjects_count }} {{ $subject->course_subjects_count === 1 ? 'course' : 'courses' }}</td>
                        <td>
                            <span class="badge {{ $subject->status === 'active' ? 'badge-active' : 'badge-inactive' }}">
                                {{ ucfirst($subject->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.subjects.edit', $subject->subjectId) }}" class="btn btn-primary btn-sm">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:#64748B;padding:30px;">No subjects match your filter criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">
        {{ $subjects->links() }}
    </div>
</div>
@endsection
