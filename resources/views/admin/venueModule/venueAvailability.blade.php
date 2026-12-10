{{--
  Venue Management — Daily Venue Availability Matrix
  @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
--}}
@extends('layouts.app')

@section('title', 'Venue Availability Matrix')
@section('header', 'Venue Availability Matrix')
@section('breadcrumb')
    <span>Operations</span> <span>/</span> <a href="{{ route('admin.venues.index') }}">Campus Venues</a> <span>/</span> <span>Availability Matrix</span>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Daily Campus Venue Availability</div>
            <div class="card-subtitle">
                Showing venue status, recurring classes, and locked replacement allocations for
                <strong>{{ \Carbon\Carbon::parse($date)->format('l, d M Y') }}</strong>.
            </div>
        </div>
        <a href="{{ route('admin.venues.index') }}" class="btn btn-secondary btn-sm">← Back to Venues</a>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('admin.venues.availability') }}" class="search-bar">
            <div class="form-group" style="margin:0;">
                <input
                    type="date"
                    name="date"
                    value="{{ $date }}"
                    aria-label="Select availability date"
                    required
                    style="height:38px;"
                >
            </div>
            <button type="submit" class="btn btn-primary btn-sm" style="height:38px;padding:0 16px;">
                Refresh Matrix
            </button>
            @if($date !== now()->toDateString())
                <a href="{{ route('admin.venues.availability') }}" class="btn btn-secondary btn-sm" style="height:38px;padding:0 14px;">
                    Today
                </a>
            @endif
        </form>
        @error('date')
            <div class="error-text" style="margin-top:6px;">{{ $message }}</div>
        @enderror
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Venue</th>
                    <th>Block / Type</th>
                    <th>Capacity</th>
                    @foreach($slots as $slot)
                        <th style="text-align:center;">
                            {{ $slot['label'] ?? ($slot['start'] . '–' . $slot['end']) }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($venues as $venue)
                    <tr>
                        <td>
                            <div class="cell-primary">
                                <span class="badge badge-navy" style="margin-right:6px;">{{ $venue->venueCode }}</span>
                                {{ $venue->venueName }}
                            </div>
                        </td>
                        <td>{{ $venue->block }} · {{ $venue->venueType }}</td>
                        <td>{{ $venue->capacity }}</td>
                        @foreach($slots as $slotKey => $slot)
                            @php
                                $venueRow = $matrix[$venue->venueId] ?? [];
                                $isAvailable = array_key_exists($slotKey, $venueRow)
                                    ? $venueRow[$slotKey]
                                    : ($venueRow[$slot['start']] ?? false);
                            @endphp
                            <td style="text-align:center;"> 
                                @if($venue->status === 'maintenance')
                                    <span class="badge badge-inactive">Maintenance</span>
                                @elseif($venue->status === 'inactive')
                                    <span class="badge badge-inactive">Unavailable</span>
                                @elseif($isAvailable)
                                    <span class="badge badge-active">Available</span>
                                @else
                                    <span class="badge badge-inactive">Occupied</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 3 + count($slots) }}" style="text-align:center;color:#64748B;padding:30px;">
                            No campus venues are currently registered.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection