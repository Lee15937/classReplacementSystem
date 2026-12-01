{{--
  Starter View: Module 4 — Campus Venue & Facility Allocation
  @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
  @coauthor Ko Soon Lee (25WMR12907) - Starter scaffold
--}}
@extends('layouts.app')

@section('title', 'Venues & Allocation (Module 4 Starter)')
@section('header', 'Campus Venues & Facility Allocation')
@section('breadcrumb')
    <span>Module 4</span> <span>/</span> <span>Campus Venues</span>
@endsection

@section('content')
<div class="alert alert-warning">
    <strong>Teammate Starter Page (Gan Jue Yu · 25WMR01003):</strong>
    Seeded Venues &amp; Allocations are displayed below.
    TODO: Implement Venue CRUD, real-time slot availability checks, Decorator Pattern add-on equipment booking, and pessimistic DB locking.
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Campus Venues</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Venue ID</th>
                    <th>Venue Code</th>
                    <th>Venue Name</th>
                    <th>Building</th>
                    <th>Type</th>
                    <th>Capacity</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($venues as $v)
                    <tr>
                        <td><strong>{{ $v->venueId }}</strong></td>
                        <td><span class="badge badge-info">{{ $v->venueCode }}</span></td>
                        <td>{{ $v->venueName }}</td>
                        <td>{{ $v->building }}</td>
                        <td>{{ $v->type }}</td>
                        <td>{{ $v->capacity }}</td>
                        <td><span class="badge {{ $v->status === 'available' ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($v->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;">No venues found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $venues->links() }}</div>
</div>
@endsection
