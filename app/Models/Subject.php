<?php
/**
 * Eloquent Model: Subject (S0001 format)
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use HasFactory;

    protected $table = 'subjects';
    protected $primaryKey = 'subjectId';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'subjectId',
        'subjectCode',
        'subjectName',
        'creditHours',
        'category',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'creditHours' => 'integer',
        ];
    }

    public function courseSubjects(): HasMany
    {
        return $this->hasMany(CourseSubject::class, 'subjectId', 'subjectId');
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_subjects', 'subjectId', 'courseId')
            ->withPivot('courseSubjectId')
            ->withTimestamps();
    }
}
