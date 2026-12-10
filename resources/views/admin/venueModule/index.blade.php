{{-- @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module --}}
@extends('layouts.app')

@section('title', 'Campus Venues')
@section('header', 'Campus Venues & Allocations')
@section('breadcrumb')
    <span>Operations</span> <span>/</span> <span>Campus Venues</span>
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
                    <th>Maintenance Reason</th>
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
                        <td>{{ $venue->status === 'maintenance' ? $venue->maintenanceReason : '—' }}</td>
                        <td>
                            <div class="actions-cell">
                                <a href="{{ route('admin.venues.edit', $venue->venueId) }}" class="btn btn-primary btn-sm">Edit</a>
                                <form
                                    method="POST"
                                    action="{{ route('admin.venues.destroy', $venue->venueId) }}"
                                    style="display:inline;"
                                    data-confirm-delete
                                    data-venue-code="{{ $venue->venueCode }}"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-crimson btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;">No venues found.</td></tr>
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
<dialog id="deleteVenueDialog" aria-labelledby="deleteVenueTitle">
    <h2 id="deleteVenueTitle">Delete venue?</h2>
    <p id="deleteVenueMessage"></p>
    <div class="delete-dialog-actions">
        <button type="button" class="btn btn-secondary" id="cancelVenueDelete">Cancel</button>
        <button type="button" class="btn btn-crimson" id="confirmVenueDelete">Delete venue</button>
    </div>
</dialog>

<style>
    #deleteVenueDialog {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        margin: 0;
        width: min(420px, calc(100% - 32px));
        border: 0;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 20px 60px rgb(15 23 42 / 25%);
    }

    #deleteVenueDialog::backdrop {
        background: rgb(15 23 42 / 48%);
    }

    .delete-dialog-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 24px;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dialog = document.getElementById('deleteVenueDialog');
        const message = document.getElementById('deleteVenueMessage');
        const cancelButton = document.getElementById('cancelVenueDelete');
        const confirmButton = document.getElementById('confirmVenueDelete');
        let pendingForm = null;

        document.querySelectorAll('[data-confirm-delete]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                pendingForm = form;
                message.textContent = 'Are you sure you want to delete venue '
                    + form.dataset.venueCode + '?';
                dialog.showModal();
                cancelButton.focus();
            });
        });

        cancelButton.addEventListener('click', function () {
            pendingForm = null;
            dialog.close();
        });

        confirmButton.addEventListener('click', function () {
            if (pendingForm) {
                HTMLFormElement.prototype.submit.call(pendingForm);
            }
        });

        dialog.addEventListener('close', function () {
            pendingForm = null;
        });
    });
</script>
@endsection
