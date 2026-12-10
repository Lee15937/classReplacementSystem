{{--
  Starter View: Module 5 — Class Replacement & Appeal
  @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
  @coauthor Ko Soon Lee (25WMR12907) - Starter scaffold
--}}
@extends('layouts.app')

@section('title', 'Replacements & Appeals (Module 5 Starter)')
@section('header', 'Class Replacements & Student Appeals')
@section('breadcrumb')
    <span>Operations</span> <span>/</span> <span>Replacements &amp; Appeals</span>
@endsection

@section('content')
<div class="alert alert-warning">
    <strong>Teammate Starter Page (Lee Mee Liang · 23WMR07651):</strong>
    Seeded Replacement Requests &amp; Student Appeals are shown below.
    TODO: Implement Replacement Request &amp; Appeal submission/approval workflows, Observer Pattern notifications, and cross-module API consumption (Modules 2, 3, and 4).
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Class Replacement Requests</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Replacement ID</th>
                    <th>Timetable / Subject</th>
                    <th>Requested By</th>
                    <th>Original Date</th>
                    <th>Proposed Date &amp; Time</th>
                    <th>Allocated Venue</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($replacements as $r)
                    <tr>
                        <td><strong>{{ $r->replacementId }}</strong></td>
                        <td>{{ $r->timetableId }} ({{ $r->timetable?->courseSubject?->subject?->subjectCode }})</td>
                        <td>{{ $r->requester?->name ?? $r->requestedBy }}</td>
                        <td>{{ $r->originalDate }}</td>
                        <td>{{ $r->replacementDate }} ({{ $r->startTime }}–{{ $r->endTime }})</td>
                        <td>{{ $r->venueAllocation?->venue?->venueCode ?? 'Pending' }}</td>
                        <td><span class="badge badge-info">{{ ucfirst($r->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;">No replacement requests found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $replacements->links() }}</div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Student Replacement Appeals</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Appeal ID</th>
                    <th>Replacement ID</th>
                    <th>Student</th>
                    <th>Reason</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($appeals as $a)
                    <tr>
                        <td><strong>{{ $a->appealId }}</strong></td>
                        <td>{{ $a->replacementId }}</td>
                        <td>{{ $a->student?->name ?? $a->studentId }}</td>
                        <td>{{ $a->reason }}</td>
                        <td><span class="badge badge-elective">{{ ucfirst($a->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;">No student appeals found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
