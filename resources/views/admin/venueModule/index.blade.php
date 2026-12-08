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
        <div>
            <div class="card-title">Campus Venues</div>
            <div class="card-subtitle">Manage campus lecture halls, labs, and tutorial rooms.</div>
        </div>
        <a href="{{ route('admin.venues.create') }}" class="btn btn-crimson">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Add Venue</span>
        </a>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('admin.venues.index') }}" class="search-bar">
            <div class="search-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search ID, code, name, block, type...">
            </div>
            <select name="status">
                <option value="">All Statuses</option>
                <option value="available" {{ ($status ?? '') === 'available' ? 'selected' : '' }}>Available</option>
                <option value="maintenance" {{ ($status ?? '') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                <option value="unavailable" {{ ($status ?? '') === 'unavailable' ? 'selected' : '' }}>Unavailable</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;">Apply Filter</button>
            @if(!empty($search) || !empty($status))
                <a href="{{ route('admin.venues.index') }}" class="btn btn-secondary btn-sm" style="height:38px;padding:0 14px;">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Venue ID</th>
                    <th>Code / Name</th>
                    <th>Block</th>
                    <th>Type</th>
                    <th>Capacity</th>
                    <th>Amenities</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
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
                        <td>
                            <div class="actions-cell">
                                <a href="{{ route('admin.venues.edit', $venue->venueId) }}" class="btn btn-primary btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.venues.destroy', $venue->venueId) }}" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete venue {{ $venue->venueCode }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-crimson btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;">No venues found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $venues->links() }}</div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Replacement Venue Allocations</div></div>
    <a href="{{ route('admin.venues.availability') }}" class="btn btn-primary">
    Availability Matrix</a>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Allocation</th><th>Replacement</th><th>Venue</th><th>Add-ons</th><th>Date and time</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($allocations as $allocation)
                    <tr>
                        <td><strong>{{ $allocation->allocationId }}</strong></td>
                        <td>{{ $allocation->replacementId }}</td>
                        <td>{{ $allocation->venue?->venueCode ?? $allocation->venueId }}</td>
                        <td>{{ $allocation->addons ? implode(', ', $allocation->addons) : 'None' }}</td>
                        <td>{{ $allocation->allocationDate }} {{ substr($allocation->startTime, 0, 5) }}–{{ substr($allocation->endTime, 0, 5) }}</td>
                        <td><span class="badge {{ $allocation->status === 'locked' ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($allocation->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;">No replacement venue allocations found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
