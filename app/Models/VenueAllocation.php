<?php
/**
 * Eloquent Model: VenueAllocation (VA0001 format)
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 * @coauthor Ko Soon Lee (25WMR12907) - Shared ORM relationship setup
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VenueAllocation extends Model
{
    use HasFactory;

    protected $table = 'venue_allocations';
    protected $primaryKey = 'allocationId';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'allocationId',
        'replacementId',
        'venueId',
        'allocationDate',
        'startTime',
        'endTime',
        'addons',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'addons' => 'array',
        ];
    }

    public function replacement(): BelongsTo
    {
        return $this->belongsTo(Replacement::class, 'replacementId', 'replacementId');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class, 'venueId', 'venueId');
    }
}
