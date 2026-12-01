<?php
/**
 * Eloquent Model: Timetable (T0001 format)
 *
 * @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
 * @coauthor Ko Soon Lee (25WMR12907) - Shared ORM relationship setup
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Timetable extends Model
{
    use HasFactory;

    protected $table = 'timetables';
    protected $primaryKey = 'timetableId';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'timetableId',
        'courseSubjectId',
        'classGroupId',
        'lecturerId',
        'venueId',
        'dayOfWeek',
        'startTime',
        'endTime',
        'sessionType',
    ];

    public function courseSubject(): BelongsTo
    {
        return $this->belongsTo(CourseSubject::class, 'courseSubjectId', 'courseSubjectId');
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'classGroupId', 'classGroupId');
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturerId', 'userId');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class, 'venueId', 'venueId');
    }

    public function replacements(): HasMany
    {
        return $this->hasMany(Replacement::class, 'timetableId', 'timetableId');
    }
}
