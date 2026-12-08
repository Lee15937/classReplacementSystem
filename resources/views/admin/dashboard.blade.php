{{--
  Admin Operations Dashboard — Ant Design 5.x (Google Stitch Screen 2.1)
  @author Ko Soon Lee (25WMR12907) - Course & Subject Module & Shared UI System
--}}
@extends('layouts.app')

@section('title', 'Academic Operations Dashboard')
@section('header', 'Academic Operations Dashboard')
@section('breadcrumb')
    <span>Dashboard</span>
@endsection

@section('content')
<!-- Top Row: 4 Ant StatisticCards -->
<section class="stats-grid">
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Courses</div>
            <div class="stat-value">{{ $stats['courses'] }}</div>
            <div class="stat-meta">{{ $stats['activeCourses'] ?? $stats['courses'] }} active programmes</div>
        </div>
        <div class="stat-icon icon-blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Active Subjects</div>
            <div class="stat-value">{{ $stats['subjects'] }}</div>
            <div class="stat-meta">Core, General &amp; Elective</div>
        </div>
        <div class="stat-icon icon-green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Curriculum Mappings</div>
            <div class="stat-value">{{ $stats['courseSubjects'] }}</div>
            <div class="stat-meta">Course ↔ Subject links</div>
        </div>
        <div class="stat-icon icon-amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Active Enrollments</div>
            <div class="stat-value">{{ $stats['enrollments'] }}</div>
            <div class="stat-meta">{{ $stats['timetables'] }} scheduled slots</div>
        </div>
        <div class="stat-icon icon-blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </div>
    </div>
</section>

<!-- Middle Row: 7/5 Split — Courses by Faculty + Recent Replacement & Appeal Timeline -->
<section class="dashboard-grid">
    <div class="card" style="margin-bottom:0;display:flex;flex-direction:column;">
        <div class="card-header">
            <h2 class="card-title">Courses by Faculty</h2>
            <span style="font-size:12px;color:var(--text-muted);">Semester 2 Allocation</span>
        </div>

        <div style="flex:1;display:flex;flex-direction:column;justify-content:center;">
            @php
                $totalCourses = max(1, (int) $stats['courses']);
                $barColors = ['', 'green', 'amber'];
                $facultyNames = [
                    'FOCS' => 'Faculty of Computing & Information Technology',
                    'FAET' => 'Faculty of Engineering & Technology',
                    'FAFB' => 'Faculty of Accountancy, Finance & Business',
                ];
            @endphp
            @forelse($facultyBreakdown ?? [] as $idx => $row)
                @php
                    $pct = round(($row->total / $totalCourses) * 100);
                    $colorClass = $barColors[$idx % count($barColors)];
                @endphp
                <div class="bar-row">
                    <div class="bar-label">
                        <span>
                            <strong>{{ $row->faculty }}</strong>
                            @if(isset($facultyNames[$row->faculty]))
                                <span class="muted">({{ $facultyNames[$row->faculty] }})</span>
                            @endif
                        </span>
                        <span style="font-weight:600;color:var(--ant-primary);">{{ $pct }}%</span>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill {{ $colorClass }}" style="width: {{ $pct }}%;"></div>
                    </div>
                </div>
            @empty
                <p style="color:var(--text-muted);font-size:13px;">No faculty distribution records available.</p>
            @endforelse
        </div>
    </div>

    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h2 class="card-title">Recent Replacement &amp; Appeal Activity</h2>
            <a href="{{ route('admin.appeals.index') }}" style="font-size:12px;font-weight:500;">View All</a>
        </div>

        <ul class="ant-timeline">
            @foreach($recentReplacements ?? [] as $rep)
                @php
                    $dotClass = match($rep->status) {
                        'approved' => 'success',
                        'rejected' => 'error',
                        default => '',
                    };
                @endphp
                <li class="ant-timeline-item">
                    <span class="ant-timeline-dot {{ $dotClass }}"></span>
                    <div class="timeline-head">
                        <span>
                            <strong>{{ $rep->timetable?->courseSubject?->subject?->subjectCode ?? $rep->replacementId }}</strong>
                            replacement ({{ ucfirst($rep->status) }})
                        </span>
                        <span class="timeline-time">{{ $rep->replacementDate }}</span>
                    </div>
                    <div class="timeline-sub">
                        Requested by {{ $rep->requester?->name ?? $rep->requestedBy }} · {{ $rep->startTime }}–{{ $rep->endTime }}
                    </div>
                </li>
            @endforeach

            @foreach($recentAppeals ?? [] as $app)
                @php
                    $dotClass = match($app->status) {
                        'approved' => 'success',
                        'rejected' => 'error',
                        default => 'warning',
                    };
                @endphp
                <li class="ant-timeline-item">
                    <span class="ant-timeline-dot {{ $dotClass }}"></span>
                    <div class="timeline-head">
                        <span>
                            Student appeal <strong>{{ $app->appealId }}</strong> ({{ ucfirst($app->status) }})
                        </span>
                        <span class="timeline-time">{{ $app->created_at?->diffForHumans() ?? 'Recent' }}</span>
                    </div>
                    <div class="timeline-sub">
                        {{ $app->student?->name ?? $app->studentId }} · For {{ $app->replacementId }}
                    </div>
                </li>
            @endforeach

            @if(empty($recentReplacements) && empty($recentAppeals))
                <li style="color:var(--text-muted);font-size:13px;">No replacement or appeal activity recorded yet.</li>
            @endif
        </ul>
    </div>
</section>

<!-- Bottom Row: Quick Actions + Module 2 Summary -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Quick Actions</h2>
            <div class="card-subtitle">Module 2 Curriculum Operations (Facade Pattern + Dual-Port IFA Web Services) &amp; Team Modules</div>
        </div>
    </div>

    <div class="quick-actions-grid">
        <a href="{{ route('admin.courses.create') }}" class="action-tile">
            <div class="stat-icon icon-blue" style="width:38px;height:38px;border-radius:8px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            </div>
            <div>
                <div class="action-tile-title">+ Add Course</div>
                <div class="action-tile-desc">Create new programme</div>
            </div>
        </a>

        <a href="{{ route('admin.subjects.index') }}" class="action-tile">
            <div class="stat-icon icon-green" style="width:38px;height:38px;border-radius:8px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
            <div>
                <div class="action-tile-title">Manage Subjects</div>
                <div class="action-tile-desc">Edit syllabus &amp; credits</div>
            </div>
        </a>

        <a href="{{ route('admin.courseSubjects.index') }}" class="action-tile">
            <div class="stat-icon icon-amber" style="width:38px;height:38px;border-radius:8px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
            </div>
            <div>
                <div class="action-tile-title">Course-Subject Map</div>
                <div class="action-tile-desc">Curriculum &amp; M3 slots</div>
            </div>
        </a>

        <a href="{{ route('admin.replacements.index') }}" class="action-tile">
            <div class="stat-icon icon-blue" style="width:38px;height:38px;border-radius:8px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
            </div>
            <div>
                <div class="action-tile-title">Review Replacements</div>
                <div class="action-tile-desc">Approve pending requests</div>
            </div>
        </a>
    </div>
</section>
@endsection
