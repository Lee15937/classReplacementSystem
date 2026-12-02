<?php

/**
 * Eloquent Model: Replacement (R0001 format)
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 *
 * @coauthor Ko Soon Lee (25WMR12907) - Shared ORM relationship setup
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Replacement extends Model
{
    use HasFactory;

    protected $table = 'replacements';

    protected $primaryKey = 'replacementId';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'replacementId',
        'timetableId',
        'requestedBy',
        'requestedVenueId',
        'originalDate',
        'replacementDate',
        'startTime',
        'endTime',
        'reason',
        'headcount',
        'status',
    ];

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class, 'timetableId', 'timetableId');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requestedBy', 'userId');
    }

    public function venueAllocation(): HasOne
    {
        return $this->hasOne(VenueAllocation::class, 'replacementId', 'replacementId');
    }

    public function requestedVenue(): BelongsTo
    {
        return $this->belongsTo(Venue::class, 'requestedVenueId', 'venueId');
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(ReplacementAppeal::class, 'replacementId', 'replacementId');
    }

    public function roster(): HasMany
    {
        return $this->hasMany(ReplacementRoster::class, 'replacementId', 'replacementId');
    }
}
