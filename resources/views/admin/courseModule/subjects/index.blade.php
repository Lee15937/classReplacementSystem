{{--
  Subject Management — Ant Design 5.x ProTable + Segmented Category Filter (Google Stitch Screen 2.3)
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module
--}}
@extends('layouts.app')

@section('title', 'Subjects Catalog')
@section('header', 'Subjects Catalog')
@section('breadcrumb')
    <span>Curriculum</span> <span>/</span> <span>Subjects</span>
@endsection
@section('header_actions')
    <a href="{{ route('admin.subjects.create') }}" class="btn btn-primary">+ Add Subject</a>
@endsection

@section('content')
<div class="card">
    <div class="toolbar">
        <!-- Ant Segmented Category Switcher -->
        <div class="segmented" role="tablist" aria-label="Filter by category">
            @foreach(['' => 'All', 'Core' => 'Core', 'General' => 'General', 'Elective' => 'Elective'] as $val => $label)
                <a href="{{ route('admin.subjects.index', array_filter(['search' => $search, 'status' => $status, 'category' => $val ?: null])) }}"
                   class="{{ ($category ?? '') === $val ? 'active' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.subjects.index') }}" class="search-bar" style="justify-content:flex-end;">
            @if($category)
                <input type="hidden" name="category" value="{{ $category }}">
            @endif
            <div class="search-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search subject ID, code, or name...">
            </div>
            <select name="status">
                <option value="">All Statuses</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
            <button type="submit" class="btn btn-primary">Search</button>
            @if($search || $category || $status)
                <a href="{{ route('admin.subjects.index') }}" class="btn btn-secondary">Reset</a>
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
                        <td>{{ $subject->creditHours }} credits</td>
                        <td><span class="badge {{ $catClass }}">{{ $subject->category }}</span></td>
                        <td>{{ $subject->course_subjects_count }} {{ $subject->course_subjects_count === 1 ? 'course' : 'courses' }}</td>
                        <td>
                            <span class="badge {{ $subject->status === 'active' ? 'badge-active' : 'badge-inactive' }}">
                                {{ ucfirst($subject->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.subjects.edit', $subject->subjectId) }}" class="btn btn-secondary btn-sm">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:var(--text-muted);padding:30px;">No subjects match your filter criteria.</td>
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
