<?php
/**
 * Eloquent Model: User (Admin, Lecturer, Student)
 *
 * @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
 * @coauthor Ko Soon Lee (25WMR12907) - Shared ORM relationship setup
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'userId';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'userId',
        'name',
        'email',
        'password',
        'role',
        'phone',
        'department',
        'status',
        'failed_login_attempts',
        'locked_until',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_until' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class, 'userId', 'userId');
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_enrollments', 'userId', 'courseId')
            ->withPivot(['enrollmentId', 'classGroupId', 'year', 'semester', 'status'])
            ->withTimestamps();
    }

    /**
     * Links student users directly to their assigned ClassGroups (Tutor Review Point #1).
     */
    public function classGroups(): BelongsToMany
    {
        return $this->belongsToMany(ClassGroup::class, 'course_enrollments', 'userId', 'classGroupId')
            ->withPivot(['enrollmentId', 'courseId', 'year', 'semester', 'status'])
            ->withTimestamps();
    }

    public function teachingTimetables(): HasMany
    {
        return $this->hasMany(Timetable::class, 'lecturerId', 'userId');
    }

    public function replacementRequests(): HasMany
    {
        return $this->hasMany(Replacement::class, 'requestedBy', 'userId');
    }

    public function replacementAppeals(): HasMany
    {
        return $this->hasMany(ReplacementAppeal::class, 'studentId', 'userId');
    }
}
