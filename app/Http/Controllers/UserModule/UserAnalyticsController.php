<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Http\Controllers\UserModule;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Course;
use App\Models\ClassGroup;
use App\Models\CourseEnrollment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'semester' => ['nullable', 'integer', 'between:1,3'],
        ]);
        $term = function ($query) use ($filters) {
            if (!empty($filters['year'])) $query->where('year', $filters['year']);
            if (!empty($filters['semester'])) $query->where('semester', $filters['semester']);
        };
        $roles = User::query()->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');
        $accountStatuses = User::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $enrollmentQuery = CourseEnrollment::query();
        $term($enrollmentQuery);
        $enrollmentStatuses = $enrollmentQuery->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $programmes = Course::query()->withCount([
            'enrollments as total_enrollments' => $term,
            'enrollments as active_enrollments' => function ($query) use ($term) { $term($query); $query->where('status', 'active'); },
            'enrollments as completed_enrollments' => function ($query) use ($term) { $term($query); $query->where('status', 'completed'); },
            'enrollments as dropped_enrollments' => function ($query) use ($term) { $term($query); $query->where('status', 'dropped'); },
        ])->orderBy('courseCode')->get();
        $groupQuery = ClassGroup::query()->with('course')->withCount([
            'enrollments as occupied' => fn ($query) => $query->where('status', 'active'),
        ]);
        $term($groupQuery);
        $groups = $groupQuery->orderBy('groupCode')->paginate(10)->withQueryString();
        return view('admin.userModule.analytics', compact('roles', 'accountStatuses', 'enrollmentStatuses', 'programmes', 'groups', 'filters'));
    }
}
