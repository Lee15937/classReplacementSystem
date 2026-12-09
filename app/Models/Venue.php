<?php
/**
 * Eloquent Model: Venue (V0001 format)
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 * @coauthor Ko Soon Lee (25WMR12907) - Shared ORM relationship setup
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venue extends Model
{
    use HasFactory;

    protected $table = 'venues';
    protected $primaryKey = 'venueId';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'venueId',
        'venueCode',
        'venueName',
        'venueType',
        'block',
        'capacity',
        'amenities',
        'status',
        'maintenanceReason',
    ];

    public function allocations(): HasMany
    {
        return $this->hasMany(VenueAllocation::class, 'venueId', 'venueId');
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class, 'venueId', 'venueId');
    }
}
