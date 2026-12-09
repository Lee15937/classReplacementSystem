{{--
  Venue Management — Create Venue Form
  @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
--}}
@extends('layouts.app')

@section('title', 'Add Venue')
@section('header', 'Add New Campus Venue')
@section('breadcrumb')
    <a href="{{ route('admin.venues.index') }}">Campus Venues</a> <span>/</span> <span>Add Venue</span>
@endsection

@section('content')
<div class="card form-card">
    <div class="card-header">
        <div>
            <div class="card-title">Register Campus Venue</div>
            <div class="card-subtitle">Venue IDs are automatically generated sequentially (<code>V0001</code> format).</div>
        </div>
        <a href="{{ route('admin.venues.index') }}" class="btn btn-secondary btn-sm">← Back to Venues</a>
    </div>

    <form method="POST" action="{{ route('admin.venues.store') }}">
        @csrf

        <div class="form-grid">
            <div class="form-group">
                <label>Generated Venue ID</label>
                <input type="text" value="{{ $nextVenueId }}" disabled>
            </div>

            <div class="form-group">
                <label for="venueCode">Venue Code <span class="req">*</span></label>
                <input type="text" id="venueCode" name="venueCode" value="{{ old('venueCode') }}" placeholder="e.g. DK-A, B201, LAB-3" required>
                <div class="form-hint">Alphanumeric TAR UMT room or hall code (e.g. DK-A).</div>
                @error('venueCode') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="venueName">Full Venue Name <span class="req">*</span></label>
            <input type="text" id="venueName" name="venueName" value="{{ old('venueName') }}" placeholder="e.g. Dewan Kuliah A" required>
            @error('venueName') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="block">Block / Building <span class="req">*</span></label>
                <input type="text" id="block" name="block" value="{{ old('block') }}" placeholder="e.g. Block D, Bangunan Tun Tan Siew Sin" required>
                @error('block') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="venueType">Venue Type <span class="req">*</span></label>
                <select id="venueType" name="venueType" required>
                    <option value="">Select a venue type</option>
                    <option value="Lecture Hall" {{ old('venueType') === 'Lecture Hall' ? 'selected' : '' }}>Lecture Hall</option>
                    <option value="Computer Lab" {{ old('venueType') === 'Computer Lab' ? 'selected' : '' }}>Computer Lab</option>
                    <option value="Tutorial Room" {{ old('venueType') === 'Tutorial Room' ? 'selected' : '' }}>Tutorial Room</option>
                </select>
                @error('venueType') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="capacity">Seating Capacity <span class="req">*</span></label>
                <input type="number" id="capacity" name="capacity" value="{{ old('capacity') }}" min="1" placeholder="e.g. 120" required>
                @error('capacity') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="status">Availability Status <span class="req">*</span></label>
                <select id="status" name="status" required>
                    <option value="" disabled {{ old('status') ? '' : 'selected' }}>Select a status type</option>
                    <option value="available" {{ old('status') === 'available' ? 'selected' : '' }}>Available</option>
                    <option value="maintenance" {{ old('status') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Unavailable</option>
                </select>
                @error('status') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="amenities">Amenities</label>
            <input type="text" id="amenities" name="amenities" value="{{ old('amenities') }}" placeholder="e.g. Projector, PA System, Air-Conditioning, Whiteboard">
            <div class="form-hint">Optional comma-separated list of room facilities.</div>
            @error('amenities') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-group" id="maintenanceReasonGroup" style="display:none;">
            <label for="maintenanceReason">Maintenance Reason</label>
            <textarea id="maintenanceReason" name="maintenanceReason" maxlength="500" rows="3" placeholder="Provide reason for maintenance if applicable">{{ old('maintenanceReason') }}</textarea>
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
            <button type="submit" class="btn btn-crimson">Create Venue</button>
            <a href="{{ route('admin.venues.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
