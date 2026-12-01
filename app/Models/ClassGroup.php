<?php
/**
 * Eloquent Model: ClassGroup (CG0001 format)
 *
 * Includes direct relationship to enrolled students via course_enrollments.classGroupId
 * to support accurate student timetable clash verification (Tutor Review Point #1).
 *
 * @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
 * @coauthor Ko Soon Lee (25WMR12907) - Shared ORM relationship setup
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassGroup extends Model
{
    use HasFactory;

    protected $table = 'class_groups';
    protected $primaryKey = 'classGroupId';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'classGroupId',
        'groupCode',
        'courseId',
        'year',
        'semester',
        'capacity',
        'status',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'courseId', 'courseId');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class, 'classGroupId', 'classGroupId');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_enrollments', 'classGroupId', 'userId')
            ->withPivot(['enrollmentId', 'courseId', 'year', 'semester', 'status'])
            ->withTimestamps();
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class, 'classGroupId', 'classGroupId');
    }
}
