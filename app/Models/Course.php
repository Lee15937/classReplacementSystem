<?php
/**
 * Eloquent Model: Course (C0001 format)
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $table = 'courses';
    protected $primaryKey = 'courseId';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'courseId',
        'courseCode',
        'courseName',
        'faculty',
        'status',
    ];

    public function courseSubjects(): HasMany
    {
        return $this->hasMany(CourseSubject::class, 'courseId', 'courseId');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'course_subjects', 'courseId', 'subjectId')
            ->withPivot('courseSubjectId')
            ->withTimestamps();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class, 'courseId', 'courseId');
    }

    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class, 'courseId', 'courseId');
    }
}
