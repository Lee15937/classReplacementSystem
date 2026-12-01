<?php
/**
 * Subsystem Service: CourseSubjectService
 *
 * Encapsulates Eloquent ORM operations for Course-Subject curriculum mappings (CS0001 format),
 * including duplicate-pair validation and foreign-key lookup for Timetable & Replacement modules.
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Services\CourseModule;

use App\Models\CourseSubject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CourseSubjectService
{
    /**
     * Paginated Course-Subject mapping list with eager-loaded Course & Subject names.
     */
    public function listMappings(?string $search = null, ?string $courseId = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = CourseSubject::query()
            ->with(['course', 'subject'])
            ->orderBy('courseSubjectId');

        if ($courseId !== null && trim($courseId) !== '') {
            $query->where('courseId', trim($courseId));
        }

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term) {
                $q->where('courseSubjectId', 'like', "%{$term}%")
                    ->orWhere('courseId', 'like', "%{$term}%")
                    ->orWhere('subjectId', 'like', "%{$term}%")
                    ->orWhereHas('course', function ($cq) use ($term) {
                        $cq->where('courseCode', 'like', "%{$term}%")
                            ->orWhere('courseName', 'like', "%{$term}%");
                    })
                    ->orWhereHas('subject', function ($sq) use ($term) {
                        $sq->where('subjectCode', 'like', "%{$term}%")
                            ->orWhere('subjectName', 'like', "%{$term}%");
                    });
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Return all Course-Subject mappings with related Course and Subject details.
     */
    public function getAllMappings(): Collection
    {
        return CourseSubject::query()
            ->with(['course', 'subject'])
            ->orderBy('courseSubjectId')
            ->get();
    }

    /**
     * Find a single mapping by its primary key.
     */
    public function findById(string $courseSubjectId): ?CourseSubject
    {
        return CourseSubject::with(['course', 'subject'])->find($courseSubjectId);
    }

    /**
     * Fetch a mapping by its foreign keys (courseId + subjectId).
     */
    public function fetchByForeignKeys(string $courseId, string $subjectId): ?CourseSubject
    {
        return CourseSubject::with(['course', 'subject'])
            ->where('courseId', $courseId)
            ->where('subjectId', $subjectId)
            ->first();
    }

    /**
     * Fetch all mappings belonging to a specific Course.
     */
    public function getByCourse(string $courseId): Collection
    {
        return CourseSubject::with(['course', 'subject'])
            ->where('courseId', $courseId)
            ->orderBy('courseSubjectId')
            ->get();
    }

    /**
     * Check whether a (courseId, subjectId) pair already exists (optionally excluding current ID).
     */
    public function existsPair(string $courseId, string $subjectId, ?string $excludeId = null): bool
    {
        $query = CourseSubject::query()
            ->where('courseId', $courseId)
            ->where('subjectId', $subjectId);

        if ($excludeId !== null) {
            $query->where('courseSubjectId', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Generate the next sequential CourseSubject ID (CS0001, CS0002, ...).
     */
    public function generateNextId(): string
    {
        $maxNum = CourseSubject::query()
            ->pluck('courseSubjectId')
            ->map(fn (string $id) => (int) preg_replace('/\D/', '', $id))
            ->max() ?? 0;

        return 'CS' . str_pad((string) ($maxNum + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new Course-Subject mapping via Eloquent ORM.
     */
    public function createMapping(array $data): CourseSubject
    {
        $mapping = CourseSubject::create([
            'courseSubjectId' => $data['courseSubjectId'] ?? $this->generateNextId(),
            'courseId' => $data['courseId'],
            'subjectId' => $data['subjectId'],
        ]);

        return $mapping->load(['course', 'subject']);
    }

    /**
     * Update an existing Course-Subject mapping via Eloquent ORM.
     */
    public function updateMapping(CourseSubject $mapping, array $data): CourseSubject
    {
        $mapping->update([
            'courseId' => $data['courseId'],
            'subjectId' => $data['subjectId'],
        ]);

        return $mapping->fresh(['course', 'subject']);
    }
}
