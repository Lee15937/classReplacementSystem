<?php
/**
 * Eloquent Model: CourseSubject Curriculum Mapping (CS0001 format)
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseSubject extends Model
{
    use HasFactory;

    protected $table = 'course_subjects';
    protected $primaryKey = 'courseSubjectId';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'courseSubjectId',
        'courseId',
        'subjectId',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'courseId', 'courseId');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subjectId', 'subjectId');
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class, 'courseSubjectId', 'courseSubjectId');
    }
}
