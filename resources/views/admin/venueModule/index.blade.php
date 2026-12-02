{{-- @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module --}}
@extends('layouts.app')

@section('title', 'Campus Venues')
@section('header', 'Campus Venues & Allocations')
@section('breadcrumb')
    <span>Module 4</span> <span>/</span> <span>Campus Venues</span>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="card-title">Campus Venues</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Venue ID</th><th>Code / Name</th><th>Block</th><th>Type</th><th>Capacity</th><th>Amenities</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($venues as $venue)
                    <tr>
                        <td><strong>{{ $venue->venueId }}</strong></td>
                        <td>{{ $venue->venueCode }}<br>{{ $venue->venueName }}</td>
                        <td>{{ $venue->block }}</td>
                        <td>{{ $venue->venueType }}</td>
                        <td>{{ $venue->capacity }}</td>
                        <td>{{ $venue->amenities ?: '—' }}</td>
                        <td><span class="badge {{ $venue->status === 'available' ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($venue->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;">No venues found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $venues->links() }}</div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Replacement Venue Allocations</div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Allocation</th><th>Replacement</th><th>Venue</th><th>Date and time</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($allocations as $allocation)
                    <tr>
                        <td><strong>{{ $allocation->allocationId }}</strong></td>
                        <td>{{ $allocation->replacementId }}</td>
                        <td>{{ $allocation->venue?->venueCode ?? $allocation->venueId }}</td>
                        <td>{{ $allocation->allocationDate }} {{ substr($allocation->startTime, 0, 5) }}–{{ substr($allocation->endTime, 0, 5) }}</td>
                        <td><span class="badge {{ $allocation->status === 'locked' ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($allocation->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;">No replacement venue allocations found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
