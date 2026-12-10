{{-- @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module --}}
@extends('layouts.app')

@section('title', 'Replacement Appeals')
@section('header', 'Admin Appeal Review Queue')
@section('breadcrumb')
    <span>Operations</span> <span>/</span> <span>Student Appeals</span>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Submitted Student Appeals</div>
            <div class="card-subtitle">Search and filter appeals across faculties.</div>
        </div>
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.replacements.index') }}">Replacement Requests</a>
    </div>
    <form method="GET" action="{{ route('admin.appeals.index') }}" class="filter-form">
        <div class="form-grid">
            <div class="form-group">
                <label for="q">Search</label>
                <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Appeal, replacement, student or reason">
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="faculty">Faculty / Department</label>
                <input id="faculty" type="search" name="faculty" value="{{ request('faculty') }}" placeholder="e.g. FOCS">
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Apply filters</button>
            <a class="btn btn-secondary" href="{{ route('admin.appeals.index') }}">Clear</a>
        </div>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Appeal</th><th>Replacement</th><th>Student / Faculty</th><th>Type</th><th>Justification</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($appeals as $appeal)
                    <tr>
                        <td><strong>{{ $appeal->appealId }}</strong></td>
                        <td>{{ $appeal->replacementId }}</td>
                        <td>{{ $appeal->student?->name }}<br><span class="form-hint">{{ $appeal->student?->userId }} · {{ $appeal->student?->department }}</span></td>
                        <td>{{ ucfirst($appeal->appealType ?? '—') }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($appeal->reason, 90) }}</td>
                        <td>{{ $appeal->created_at?->format('Y-m-d') }}</td>
                        <td><span class="badge {{ $appeal->status === 'approved' ? 'badge-active' : ($appeal->status === 'rejected' ? 'badge-inactive' : 'badge-info') }}">{{ ucfirst($appeal->status) }}</span></td>
                        <td><a class="btn btn-primary btn-sm" href="{{ route('admin.appeals.show', $appeal->appealId) }}">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;">No appeals match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $appeals->links() }}</div>
</div>
@endsection
