{{-- @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module --}}
@extends('layouts.app')

@section('title', 'My Replacement Appeals')
@section('header', 'My Replacement Appeals')
@section('breadcrumb')
    <span>Student Portal</span> <span>/</span> <span>My Appeals</span>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Appeal Status Tracker</div>
            <div class="card-subtitle">Monitor administrative decisions on your submitted appeals.</div>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Appeal</th>
                    <th>Replacement</th>
                    <th>Class / Slot</th>
                    <th>Reason</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <th>Admin remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($appeals as $appeal)
                    <tr>
                        <td><strong>{{ $appeal->appealId }}</strong></td>
                        <td>{{ $appeal->replacementId }}</td>
                        <td>
                            {{ $appeal->replacement?->timetable?->courseSubject?->subject?->subjectCode ?? 'Class' }}
                            <br>{{ $appeal->replacement?->replacementDate }}
                            {{ substr($appeal->replacement?->startTime ?? '', 0, 5) }}–{{ substr($appeal->replacement?->endTime ?? '', 0, 5) }}
                        </td>
                        <td>{{ $appeal->reason }}</td>
                        <td>{{ $appeal->created_at?->format('Y-m-d') }}</td>
                        <td><span class="badge {{ $appeal->status === 'approved' ? 'badge-active' : ($appeal->status === 'rejected' ? 'badge-inactive' : 'badge-info') }}">{{ ucfirst($appeal->status) }}</span></td>
                        <td>{{ $appeal->adminRemarks ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;">You have not submitted any appeals.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $appeals->links() }}</div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Available Replacement Slots</div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Replacement</th><th>Subject</th><th>Date and time</th><th>Venue</th><th></th></tr></thead>
            <tbody>
                @forelse($availableReplacements as $replacement)
                    <tr>
                        <td>{{ $replacement->replacementId }}</td>
                        <td>{{ $replacement->timetable?->courseSubject?->subject?->subjectCode }}</td>
                        <td>{{ $replacement->replacementDate }} {{ substr($replacement->startTime, 0, 5) }}–{{ substr($replacement->endTime, 0, 5) }}</td>
                        <td>{{ $replacement->venueAllocation?->venue?->venueCode ?? 'Not assigned' }}</td>
                        <td><a class="btn btn-primary btn-sm" href="{{ route('student.appeals.create', $replacement->replacementId) }}">Appeal</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;">There are no new approved replacement slots assigned to your classes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
