## Show Maintenance distinctly in the availability matrix

The controller already passes each venue, including its `status`, to the Blade view. No controller change is needed. In `resources/views/admin/venueModule/venueAvailability.blade.php`, find the availability cell inside the `@foreach($slots as $slotKey => $slot)` loop. Replace its current `@if($isAvailable)` block with:

```blade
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
```

This shows Maintenance and Unavailable as venue-wide statuses, Available for a free slot, and Occupied when an otherwise available venue conflicts with a regular class or locked allocation. `Booked` should continue to be derived from allocation data, not manually selected as a venue status. Test all four display cases in the matrix.