<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Http\Controllers\UserModule;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Course;
use App\Models\ClassGroup;
use App\Models\CourseEnrollment;
use App\Services\UserModule\EnrollmentCatalogClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Throwable;

class EnrollmentController extends Controller
{
    public function __construct(private EnrollmentCatalogClient $catalog) {}

    public function index(string $id, ?string $enrollmentId = null): View
    {
        $student = User::where('role', 'student')->findOrFail($id);
        $editing = $enrollmentId ? $student->enrollments()->findOrFail($enrollmentId) : null;
        $courses = $groups = [];
        $available = true;
        try {
            ['courses' => $courses, 'groups' => $groups] = $this->catalog->fetch();
        } catch (Throwable $exception) {
            $available = false;
        }
        $enrollments = $student->enrollments()->with(['course', 'classGroup'])->orderByDesc('year')->orderByDesc('semester')->paginate(10);
        return view('admin.userModule.enrollments', compact('student', 'editing', 'courses', 'groups', 'available', 'enrollments'));
    }

    public function store(Request $request, string $id): RedirectResponse
    {
        return $this->save($request, $id);
    }

    public function update(Request $request, string $id, string $enrollmentId): RedirectResponse
    {
        return $this->save($request, $id, $enrollmentId);
    }

    private function save(Request $request, string $id, ?string $enrollmentId = null): RedirectResponse
    {
        $student = User::where('role', 'student')->findOrFail($id);
        if ($enrollmentId) $student->enrollments()->findOrFail($enrollmentId);
        $data = $request->validate([
            'courseId' => ['required', 'string', 'max:20'],
            'classGroupId' => ['required', 'string', 'max:20'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'semester' => ['required', 'integer', 'between:1,3'],
            'status' => ['required', 'in:active,completed,dropped'],
        ]);
        try {
            $catalog = $this->catalog->fetch();
        } catch (Throwable $exception) {
            return back()->withInput()->with('error', 'Course or class-group data is unavailable. Please try again when the service is available.');
        }
        if (!collect($catalog['courses'])->contains('courseId', $data['courseId'])
            || !collect($catalog['groups'])->contains('classGroupId', $data['classGroupId'])) {
            throw ValidationException::withMessages(['classGroupId' => 'Choose a course and group from the current available options.']);
        }
        try {
            DB::transaction(function () use ($student, $data, $enrollmentId) {
                // A stable shared lock serializes enrollment IDs and capacity checks.
                User::query()->orderBy('userId')->lockForUpdate()->first();
                $student = User::where('role', 'student')->lockForUpdate()->findOrFail($student->userId);
                $record = $enrollmentId ? $student->enrollments()->lockForUpdate()->findOrFail($enrollmentId) : new CourseEnrollment();
                $course = Course::lockForUpdate()->findOrFail($data['courseId']);
                $group = ClassGroup::lockForUpdate()->findOrFail($data['classGroupId']);
                if ($group->courseId !== $course->courseId || (int) $group->year !== (int) $data['year'] || (int) $group->semester !== (int) $data['semester']) {
                    throw ValidationException::withMessages(['classGroupId' => 'The group must match the selected programme, year and semester.']);
                }
                if ($data['status'] === 'active') {
                    if ($student->status !== 'active' || $course->status !== 'active' || $group->status !== 'active') {
                        throw ValidationException::withMessages(['status' => 'Active enrollment requires an active student, programme and class group.']);
                    }
                    $occupancy = CourseEnrollment::where('classGroupId', $group->classGroupId)->where('status', 'active');
                    if ($enrollmentId) $occupancy->where('enrollmentId', '!=', $enrollmentId);
                    if ($occupancy->count() >= $group->capacity) {
                        throw ValidationException::withMessages(['classGroupId' => 'This class group is full.']);
                    }
                }
                $duplicates = CourseEnrollment::where('userId', $student->userId)->where('courseId', $data['courseId'])
                    ->where('year', $data['year'])->where('semester', $data['semester']);
                if ($enrollmentId) $duplicates->where('enrollmentId', '!=', $enrollmentId);
                if ($duplicates->exists()) throw ValidationException::withMessages(['courseId' => 'This student already has an enrollment for that programme and term. Edit the existing record instead.']);
                if (!$enrollmentId) {
                    $highest = CourseEnrollment::pluck('enrollmentId')->map(fn ($id) => preg_match('/^CE([0-9]+)$/', $id, $m) ? (int) $m[1] : 0)->max() ?? 0;
                    $record->enrollmentId = 'CE' . str_pad((string) ($highest + 1), 4, '0', STR_PAD_LEFT);
                    $record->userId = $student->userId;
                }
                $record->fill($data)->save();
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['courseId' => 'An enrollment already exists for this student, programme and term.']);
        }
        return redirect()->route('admin.users.enrollments.index', $id)->with('success', 'Enrollment saved successfully.');
    }
}
