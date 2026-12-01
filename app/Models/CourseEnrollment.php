<?php
/**
 * Eloquent Model: CourseEnrollment (CE0001 format)
 *
 * Connects User (Student) -> Course -> ClassGroup (Tutor Review Point #1).
 *
 * @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
 * @coauthor Ko Soon Lee (25WMR12907) - Shared ORM relationship setup
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseEnrollment extends Model
{
    use HasFactory;

    protected $table = 'course_enrollments';
    protected $primaryKey = 'enrollmentId';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'enrollmentId',
        'userId',
        'courseId',
        'classGroupId',
        'year',
        'semester',
        'status',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userId', 'userId');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'courseId', 'courseId');
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'classGroupId', 'classGroupId');
    }
}
