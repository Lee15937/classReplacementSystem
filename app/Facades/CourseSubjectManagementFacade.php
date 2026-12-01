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

    public function updateCourse(string $courseId, array $data): ?Course
    {
        $course = $this->courseService->findById($courseId);
        if (!$course) {
            return null;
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

    public function updateSubject(string $subjectId, array $data): ?Subject
    {
        $subject = $this->subjectService->findById($subjectId);
        if (!$subject) {
            return null;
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
     * @throws InvalidArgumentException
     */
    public function createCourseSubject(array $data): CourseSubject
    {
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

        if ($this->courseSubjectService->existsPair($data['courseId'], $data['subjectId'], $courseSubjectId)) {
            throw new InvalidArgumentException('Another mapping already exists for this Course and Subject pair.');
        }

        return $this->courseSubjectService->updateMapping($mapping, $data);
    }
}
