{{--
  Venue Management — Edit Venue Form
  @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
--}}
@extends('layouts.app')

@section('title', 'Edit Venue ' . $venue->venueId)
@section('header', 'Edit Campus Venue · ' . $venue->venueId)
@section('breadcrumb')
    <a href="{{ route('admin.venues.index') }}">Campus Venues</a> <span>/</span> <span>Edit {{ $venue->venueId }}</span>
@endsection

@section('content')
<div class="card form-card">
    <div class="card-header">
        <div>
            <div class="card-title">Update Venue ({{ $venue->venueId }})</div>
            <div class="card-subtitle">Modify venue code, name, block, capacity, amenities, or availability status.</div>
        </div>
        <a href="{{ route('admin.venues.index') }}" class="btn btn-secondary btn-sm">← Back to Venues</a>
    </div>

    <form method="POST" action="{{ route('admin.venues.update', $venue->venueId) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="form-group">
                <label>Venue ID</label>
                <input type="text" value="{{ $venue->venueId }}" disabled>
            </div>

            <div class="form-group">
                <label for="venueCode">Venue Code <span class="req">*</span></label>
                <input type="text" id="venueCode" name="venueCode" value="{{ old('venueCode', $venue->venueCode) }}" required>
                @error('venueCode') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="venueName">Full Venue Name <span class="req">*</span></label>
            <input type="text" id="venueName" name="venueName" value="{{ old('venueName', $venue->venueName) }}" required>
            @error('venueName') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="block">Block / Building <span class="req">*</span></label>
                <input type="text" id="block" name="block" value="{{ old('block', $venue->block) }}" required>
                @error('block') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="venueType">Venue Type <span class="req">*</span></label>
                <select id="venueType" name="venueType" required>
                    <option value="Lecture Hall" {{ old('venueType', $venue->venueType) === 'Lecture Hall' ? 'selected' : '' }}>Lecture Hall</option>
                    <option value="Computer Lab" {{ old('venueType', $venue->venueType) === 'Computer Lab' ? 'selected' : '' }}>Computer Lab</option>
                    <option value="Tutorial Room" {{ old('venueType', $venue->venueType) === 'Tutorial Room' ? 'selected' : '' }}>Tutorial Room</option>
                </select>
                @error('venueType') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="capacity">Seating Capacity <span class="req">*</span></label>
                <input type="number" id="capacity" name="capacity" value="{{ old('capacity', $venue->capacity) }}" min="1" required>
                @error('capacity') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="status">Availability Status <span class="req">*</span></label>
                <select id="status" name="status" required>
                    <option value="available" {{ old('status', $venue->status) === 'available' ? 'selected' : '' }}>Available</option>
                    <option value="maintenance" {{ old('status', $venue->status) === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                    <option value="inactive" {{ old('status', $venue->status) === 'inactive' ? 'selected' : '' }}>Unavailable</option>
                </select>
                @error('status') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="amenities">Amenities</label>
            <input type="text" id="amenities" name="amenities" value="{{ old('amenities', $venue->amenities) }}">
            @error('amenities') <div class="error-text">{{ $message }}</div> @enderror
        </div>

                <div class="form-group" id="maintenanceReasonGroup" style="display:none;">
            <label for="maintenanceReason">Maintenance Reason</label>
            <textarea
                id="maintenanceReason"
                name="maintenanceReason"
                maxlength="500"
                rows="3"
                placeholder="Explain why this venue is under maintenance"
            >{{ old('maintenanceReason', $venue->maintenanceReason) }}</textarea>
            <div class="form-hint">Optional explanation for maintenance status.</div>
            @error('maintenanceReason') <div class="error-text">{{ $message }}</div> 
            @enderror
        </div>
    
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const status = document.getElementById('status');
                const reasonGroup = document.getElementById('maintenanceReasonGroup');
                const reason = document.getElementById('maintenanceReason');

                function updateMaintenanceReasonVisibility() {
                    const isMaintenance = status.value === 'maintenance';
                    reasonGroup.style.display = isMaintenance ? '' : 'none';
                    reason.required = isMaintenance;
                }
            
                status.addEventListener('change', updateMaintenanceReasonVisibility);
                updateMaintenanceReasonVisibility();
            });
        </script>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('admin.venues.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection