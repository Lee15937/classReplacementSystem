<?php
/**
 * Subsystem Service: SubjectService
 *
 * Encapsulates Eloquent ORM persistence, search/filtering, and ID generation
 * for academic subjects (S0001 format). Part of the Course & Subject Facade subsystem.
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Services\CourseModule;

use App\Models\CourseSubject;
use App\Models\Subject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class SubjectService
{
    /**
     * Paginated subject listing with search, category, and status filters.
     */
    public function listSubjects(
        ?string $search = null,
        ?string $category = null,
        ?string $status = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = Subject::query()
            ->withCount('courseSubjects')
            ->orderBy('subjectId');

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term) {
                $q->where('subjectId', 'like', "%{$term}%")
                    ->orWhere('subjectCode', 'like', "%{$term}%")
                    ->orWhere('subjectName', 'like', "%{$term}%");
            });
        }

        if ($category !== null && in_array($category, ['Core', 'General', 'Elective'], true)) {
            $query->where('category', $category);
        }

        if ($status !== null && in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Return all subjects (for API responses and mapping selectors).
     */
    public function getAllSubjects(?string $search = null, ?string $category = null, ?string $status = null): Collection
    {
        $query = Subject::query()
            ->withCount('courseSubjects')
            ->orderBy('subjectId');

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term) {
                $q->where('subjectId', 'like', "%{$term}%")
                    ->orWhere('subjectCode', 'like', "%{$term}%")
                    ->orWhere('subjectName', 'like', "%{$term}%");
            });
        }

        if ($category !== null && in_array($category, ['Core', 'General', 'Elective'], true)) {
            $query->where('category', $category);
        }

        if ($status !== null && in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        return $query->get();
    }

    /**
     * Find a subject by primary key.
     */
    public function findById(string $subjectId): ?Subject
    {
        return Subject::with('courses')->find($subjectId);
    }

    /**
     * Resolve Subject details from a CourseSubject mapping ID.
     */
    public function getSubjectByCourseSubjectId(string $courseSubjectId): ?Subject
    {
        $mapping = CourseSubject::with('subject')->find($courseSubjectId);

        return $mapping?->subject;
    }

    /**
     * Generate the next sequential Subject ID (S0001, S0002, ...).
     */
    public function generateNextId(): string
    {
        $maxNum = Subject::query()
            ->pluck('subjectId')
            ->map(fn (string $id) => (int) preg_replace('/\D/', '', $id))
            ->max() ?? 0;

        return 'S' . str_pad((string) ($maxNum + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new academic subject record via Eloquent ORM.
     */
    public function createSubject(array $data): Subject
    {
        return Subject::create([
            'subjectId' => $data['subjectId'] ?? $this->generateNextId(),
            'subjectCode' => strtoupper(trim($data['subjectCode'])),
            'subjectName' => trim($data['subjectName']),
            'creditHours' => (int) $data['creditHours'],
            'category' => $data['category'] ?? 'Core',
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * Update an existing academic subject record via Eloquent ORM.
     */
    public function updateSubject(Subject $subject, array $data): Subject
    {
        $subject->update([
            'subjectCode' => strtoupper(trim($data['subjectCode'])),
            'subjectName' => trim($data['subjectName']),
            'creditHours' => (int) $data['creditHours'],
            'category' => $data['category'] ?? $subject->category,
            'status' => $data['status'] ?? $subject->status,
        ]);

        return $subject->fresh();
    }
}
