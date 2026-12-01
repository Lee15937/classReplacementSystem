<?php
/**
 * Subsystem Service: CourseService
 *
 * Encapsulates Eloquent ORM persistence, search, pagination, and ID generation
 * for academic courses (C0001 format). Part of the Course & Subject Facade subsystem.
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Services\CourseModule;

use App\Models\Course;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CourseService
{
    /**
     * Paginated course listing with multi-field search and optional status filter.
     */
    public function listCourses(?string $search = null, ?string $status = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = Course::query()
            ->withCount(['courseSubjects', 'classGroups'])
            ->orderBy('courseId');

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term) {
                $q->where('courseId', 'like', "%{$term}%")
                    ->orWhere('courseCode', 'like', "%{$term}%")
                    ->orWhere('courseName', 'like', "%{$term}%")
                    ->orWhere('faculty', 'like', "%{$term}%");
            });
        }

        if ($status !== null && in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Return all courses (used for API responses and dropdown selectors).
     */
    public function getAllCourses(?string $search = null, ?string $status = null): Collection
    {
        $query = Course::query()
            ->withCount(['courseSubjects', 'classGroups'])
            ->orderBy('courseId');

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term) {
                $q->where('courseId', 'like', "%{$term}%")
                    ->orWhere('courseCode', 'like', "%{$term}%")
                    ->orWhere('courseName', 'like', "%{$term}%")
                    ->orWhere('faculty', 'like', "%{$term}%");
            });
        }

        if ($status !== null && in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        return $query->get();
    }

    /**
     * Retrieve a single course by primary key (with mapped subjects and class groups).
     */
    public function findById(string $courseId): ?Course
    {
        return Course::with(['courseSubjects.subject', 'classGroups'])
            ->find($courseId);
    }

    /**
     * Generate the next sequential Course ID (C0001, C0002, ...).
     */
    public function generateNextId(): string
    {
        $maxNum = Course::query()
            ->pluck('courseId')
            ->map(fn (string $id) => (int) preg_replace('/\D/', '', $id))
            ->max() ?? 0;

        return 'C' . str_pad((string) ($maxNum + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new academic course record via Eloquent ORM.
     */
    public function createCourse(array $data): Course
    {
        return Course::create([
            'courseId' => $data['courseId'] ?? $this->generateNextId(),
            'courseCode' => strtoupper(trim($data['courseCode'])),
            'courseName' => trim($data['courseName']),
            'faculty' => strtoupper(trim($data['faculty'] ?? 'FOCS')),
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * Update an existing academic course record via Eloquent ORM.
     */
    public function updateCourse(Course $course, array $data): Course
    {
        $course->update([
            'courseCode' => strtoupper(trim($data['courseCode'])),
            'courseName' => trim($data['courseName']),
            'faculty' => strtoupper(trim($data['faculty'] ?? $course->faculty)),
            'status' => $data['status'] ?? $course->status,
        ]);

        return $course->fresh();
    }
}
