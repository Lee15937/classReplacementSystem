<?php
/**
 * Design Pattern: Structural Facade Pattern (GoF)
 * Class: CourseSubjectManagementFacade
 *
 * Provides a unified, simplified high-level interface to the Course & Subject
 * controllers and external consumers by coordinating five underlying subsystems:
 *   1. CourseService         (Course ORM CRUD & search)
 *   2. SubjectService        (Subject ORM CRUD & filtering)
 *   3. CourseSubjectService  (Curriculum mapping & duplicate-pair checks)
 *   4. EnrollmentApiClient   (Cross-module HTTP consumer -> Module 1 API on Port 8001)
 *   5. TimetableApiClient    (Cross-module HTTP consumer -> Module 3 API on Port 8001)
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Facades;

use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Subject;
use App\Models\Timetable;
use App\Services\CourseModule\CourseService;
use App\Services\CourseModule\CourseSubjectService;
use App\Services\CourseModule\EnrollmentApiClient;
use App\Services\CourseModule\SubjectService;
use App\Services\CourseModule\TimetableApiClient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class CourseSubjectManagementFacade
{
    public function __construct(
        private readonly CourseService $courseService,
        private readonly SubjectService $subjectService,
        private readonly CourseSubjectService $courseSubjectService,
        private readonly EnrollmentApiClient $enrollmentApiClient,
        private readonly TimetableApiClient $timetableApiClient,
    ) {
    }

    /* =========================================================================
     * Course Operations (Enriched with Module 1 Enrollment API Data)
     * ========================================================================= */

    public function getCourseListWithEnrollments(?string $search = null, ?string $status = null, int $perPage = 10): array
    {
        $courses = $this->courseService->listCourses($search, $status, $perPage);
        $enrollmentMeta = $this->enrollmentApiClient->getEnrollmentCountsByCourse();

        return [
            'courses' => $courses,
            'enrollmentCounts' => is_array($enrollmentMeta['data']) ? $enrollmentMeta['data'] : [],
            'enrollmentApi' => $enrollmentMeta,
        ];
    }

    public function getCourseDetailsWithCurriculumAndStudents(string $courseId): ?array
    {
        $course = $this->courseService->findById($courseId);
        if (!$course) {
            return null;
        }

        $enrollmentApi = $this->enrollmentApiClient->getEnrollmentsByCourse($courseId);

        return [
            'course' => $course,
            'enrollments' => is_array($enrollmentApi['data']) ? $enrollmentApi['data'] : [],
            'enrollmentApi' => $enrollmentApi,
        ];
    }

    public function getAllCourses(?string $search = null, ?string $status = null): Collection
    {
        return $this->courseService->getAllCourses($search, $status);
    }

    public function findCourse(string $courseId): ?Course
    {
        return $this->courseService->findById($courseId);
    }

    public function generateNextCourseId(): string
    {
        return $this->courseService->generateNextId();
    }

    public function createCourse(array $data): Course
    {
        return $this->courseService->createCourse($data);
    }

    /**
     * Count active scheduled timetable sessions linked to a Course (via its mappings).
     */
    public function countScheduledTimetablesForCourse(string $courseId): int
    {
        $mappingIds = CourseSubject::where('courseId', $courseId)->pluck('courseSubjectId');
        if ($mappingIds->isEmpty()) {
            return 0;
        }

        return Timetable::whereIn('courseSubjectId', $mappingIds)->count();
    }

    /**
     * Count active scheduled timetable sessions linked to a Subject (via its mappings).
     */
    public function countScheduledTimetablesForSubject(string $subjectId): int
    {
        $mappingIds = CourseSubject::where('subjectId', $subjectId)->pluck('courseSubjectId');
        if ($mappingIds->isEmpty()) {
            return 0;
        }

        return Timetable::whereIn('courseSubjectId', $mappingIds)->count();
    }

    /**
     * @throws InvalidArgumentException
     */
    public function updateCourse(string $courseId, array $data): ?Course
    {
        $course = $this->courseService->findById($courseId);
        if (!$course) {
            return null;
        }

        $targetStatus = $data['status'] ?? $course->status;
        if ($course->status === 'active' && $targetStatus === 'inactive') {
            $activeSlots = $this->countScheduledTimetablesForCourse($courseId);
            if ($activeSlots > 0) {
                throw new InvalidArgumentException(
                    "Cannot set course {$course->courseCode} to Inactive while it still has {$activeSlots} scheduled timetable session(s). Please remove or reassign those timetable slots first."
                );
            }
        }

        return $this->courseService->updateCourse($course, $data);
    }

    /* =========================================================================
     * Subject Operations
     * ========================================================================= */

    public function getSubjectList(
        ?string $search = null,
        ?string $category = null,
        ?string $status = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->subjectService->listSubjects($search, $category, $status, $perPage);
    }

    public function getAllSubjects(?string $search = null, ?string $category = null, ?string $status = null): Collection
    {
        return $this->subjectService->getAllSubjects($search, $category, $status);
    }

    public function findSubject(string $subjectId): ?Subject
    {
        return $this->subjectService->findById($subjectId);
    }

    public function getSubjectByCourseSubjectId(string $courseSubjectId): ?Subject
    {
        return $this->subjectService->getSubjectByCourseSubjectId($courseSubjectId);
    }

    public function generateNextSubjectId(): string
    {
        return $this->subjectService->generateNextId();
    }

    public function createSubject(array $data): Subject
    {
        return $this->subjectService->createSubject($data);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function updateSubject(string $subjectId, array $data): ?Subject
    {
        $subject = $this->subjectService->findById($subjectId);
        if (!$subject) {
            return null;
        }

        $targetStatus = $data['status'] ?? $subject->status;
        if ($subject->status === 'active' && $targetStatus === 'inactive') {
            $activeSlots = $this->countScheduledTimetablesForSubject($subjectId);
            if ($activeSlots > 0) {
                throw new InvalidArgumentException(
                    "Cannot set subject {$subject->subjectCode} to Inactive while it still has {$activeSlots} scheduled timetable session(s). Please remove or reassign those timetable slots first."
                );
            }
        }

        return $this->subjectService->updateSubject($subject, $data);
    }

    /* =========================================================================
     * Course-Subject Curriculum Mapping Operations (Enriched with Module 3 API)
     * ========================================================================= */

    public function getCourseSubjectListWithSchedules(?string $search = null, ?string $courseId = null, int $perPage = 10): array
    {
        $mappings = $this->courseSubjectService->listMappings($search, $courseId, $perPage);
        $courses = $this->courseService->getAllCourses();
        $timetableMeta = $this->timetableApiClient->getTimetableCountsByCourseSubject();

        return [
            'mappings' => $mappings,
            'courses' => $courses,
            'timetableCounts' => is_array($timetableMeta['data']) ? $timetableMeta['data'] : [],
            'timetableApi' => $timetableMeta,
        ];
    }

    public function getCourseSubjectDetailsWithTimetables(string $courseSubjectId): ?array
    {
        $mapping = $this->courseSubjectService->findById($courseSubjectId);
        if (!$mapping) {
            return null;
        }

        $timetableApi = $this->timetableApiClient->getTimetablesByCourseSubject($courseSubjectId);

        return [
            'mapping' => $mapping,
            'timetables' => is_array($timetableApi['data']) ? $timetableApi['data'] : [],
            'timetableApi' => $timetableApi,
        ];
    }

    public function getAllCourseSubjects(): Collection
    {
        return $this->courseSubjectService->getAllMappings();
    }

    public function findCourseSubject(string $courseSubjectId): ?CourseSubject
    {
        return $this->courseSubjectService->findById($courseSubjectId);
    }

    public function fetchCourseSubjectByForeignKeys(string $courseId, string $subjectId): ?CourseSubject
    {
        return $this->courseSubjectService->fetchByForeignKeys($courseId, $subjectId);
    }

    public function getCourseSubjectsByCourse(string $courseId): Collection
    {
        return $this->courseSubjectService->getByCourse($courseId);
    }

    public function getMappingFormOptions(): array
    {
        return [
            'nextId' => $this->courseSubjectService->generateNextId(),
            'courses' => $this->courseService->getAllCourses(null, 'active'),
            'subjects' => $this->subjectService->getAllSubjects(null, null, 'active'),
        ];
    }

    /**
     * Form options for editing an existing mapping: only active courses and
     * active subjects are selectable, plus the currently-assigned course or
     * subject if it was deactivated after the mapping was created.
     */
    public function getEditMappingFormOptions(CourseSubject $mapping): array
    {
        $courses = $this->courseService->getAllCourses(null, 'active');
        if ($mapping->course && !$courses->contains('courseId', $mapping->courseId)) {
            $courses = $courses->prepend($mapping->course);
        }

        $subjects = $this->subjectService->getAllSubjects(null, null, 'active');
        if ($mapping->subject && !$subjects->contains('subjectId', $mapping->subjectId)) {
            $subjects = $subjects->prepend($mapping->subject);
        }

        return [
            'courses' => $courses,
            'subjects' => $subjects,
        ];
    }

    /**
     * @throws InvalidArgumentException
     */
    public function createCourseSubject(array $data): CourseSubject
    {
        $course = $this->courseService->findById($data['courseId']);
        if (!$course || $course->status !== 'active') {
            throw new InvalidArgumentException('Only active courses can be mapped.');
        }

        $subject = $this->subjectService->findById($data['subjectId']);
        if (!$subject || $subject->status !== 'active') {
            throw new InvalidArgumentException('Only active subjects can be mapped.');
        }

        if ($this->courseSubjectService->existsPair($data['courseId'], $data['subjectId'])) {
            throw new InvalidArgumentException('This Course and Subject pair is already mapped.');
        }

        return $this->courseSubjectService->createMapping($data);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function updateCourseSubject(string $courseSubjectId, array $data): ?CourseSubject
    {
        $mapping = $this->courseSubjectService->findById($courseSubjectId);
        if (!$mapping) {
            return null;
        }

        $course = $this->courseService->findById($data['courseId']);
        if (!$course || ($data['courseId'] !== $mapping->courseId && $course->status !== 'active')) {
            throw new InvalidArgumentException('Only active courses can be assigned to a mapping.');
        }

        $subject = $this->subjectService->findById($data['subjectId']);
        if (!$subject || ($data['subjectId'] !== $mapping->subjectId && $subject->status !== 'active')) {
            throw new InvalidArgumentException('Only active subjects can be assigned to a mapping.');
        }

        if ($this->courseSubjectService->existsPair($data['courseId'], $data['subjectId'], $courseSubjectId)) {
            throw new InvalidArgumentException('Another mapping already exists for this Course and Subject pair.');
        }

        return $this->courseSubjectService->updateMapping($mapping, $data);
    }
}
