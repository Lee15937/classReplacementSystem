{{-- @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module --}}
@extends('layouts.app')

@section('title', 'Replacement Requests')
@section('header', 'Replacement Request Approvals')
@section('breadcrumb')
    <a href="{{ route('admin.appeals.index') }}">Module 5</a> <span>/</span> <span>Replacement Requests</span>
@endsection

@section('content')
@if($errors->any())
    <div class="alert alert-danger">
        <ul style="margin:0;padding-left:20px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
<div class="card">
    <div class="card-header"><div><div class="card-title">Lecturer Requests</div><div class="card-subtitle">Approving a request locks the requested room if it remains available.</div></div></div>
    <form method="GET" action="{{ route('admin.replacements.index') }}">
        <div class="form-grid">
            <div class="form-group"><label for="q">Search</label><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Request, timetable or lecturer"></div>
            <div class="form-group"><label for="status">Status</label><select id="status" name="status"><option value="">All statuses</option>@foreach(['pending','approved','rejected','cancelled'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Search</button></div>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Request</th><th>Class / Lecturer</th><th>Missed date</th><th>Proposed slot</th><th>Room requested</th><th>Headcount</th><th>Status / Decision</th></tr></thead>
            <tbody>
                @forelse($replacements as $replacement)
                    <tr>
                        <td><strong>{{ $replacement->replacementId }}</strong></td>
                        <td>{{ $replacement->timetable?->courseSubject?->subject?->subjectCode }}<br>{{ $replacement->requester?->name }}</td>
                        <td>{{ $replacement->originalDate }}</td>
                        <td>{{ $replacement->replacementDate }}<br>{{ substr($replacement->startTime, 0, 5) }}–{{ substr($replacement->endTime, 0, 5) }}</td>
                        <td>{{ $replacement->requestedVenue?->venueCode ?? '—' }}</td>
                        <td>{{ $replacement->headcount }}</td>
                        <td>
                            <span class="badge {{ $replacement->status === 'approved' ? 'badge-active' : ($replacement->status === 'rejected' ? 'badge-inactive' : 'badge-info') }}">{{ ucfirst($replacement->status) }}</span>
                            @if($replacement->status === 'pending')
                                <form method="POST" action="{{ route('admin.replacements.decision', $replacement->replacementId) }}" style="margin-top:8px;display:flex;gap:6px;">
                                    @csrf
                                    @method('PUT')
                                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;">
                                        <input type="checkbox" name="cancellationVerified" value="1" required @checked(old('cancellationVerified') === '1')>
                                        I verified the missed class was cancelled (required to approve)
                                    </label>
                                    <button class="btn btn-primary btn-sm" name="status" value="approved" type="submit">Approve</button>
                                    <button class="btn btn-secondary btn-sm" name="status" value="rejected" type="submit" formnovalidate>Reject</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;">No replacement requests found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $replacements->links() }}</div>
</div>
@endsection
