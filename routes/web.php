<?php

/**
 * Web Routes — TAR UMT Class Replacement Management System (Port 8000 Web Portal)
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module & Shared Routing
 */

use App\Http\Controllers\CourseModule\CourseController;
use App\Http\Controllers\CourseModule\CourseSubjectController;
use App\Http\Controllers\CourseModule\SubjectController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReplacementModule\ReplacementAppealController;
use App\Http\Controllers\TimetableModule\TimetableController;
use App\Http\Controllers\UserModule\LoginController;
use App\Http\Controllers\UserModule\UserController;
use App\Http\Controllers\VenueModule\VenueController;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseSubject;
use App\Models\Replacement;
use App\Models\ReplacementAppeal;
use App\Models\Subject;
use App\Models\Timetable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/* =========================================================================
 * Landing & Authentication Routes
 * ========================================================================= */

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return match (Auth::user()->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'lecturer' => redirect()->route('lecturer.dashboard'),
        default => redirect()->route('student.dashboard'),
    };
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
});

Route::middleware(['auth', 'role:admin,lecturer,student'])
    ->prefix('notifications')
    ->name('notifications.')
    ->controller(NotificationController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{notificationId}/open', 'open')->name('open');
        Route::post('/read-all', 'markAllRead')->name('read-all');
    });
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/* =========================================================================
 * Admin Portal Routes (Protected by auth + role:admin)
 * ========================================================================= */

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', function () {
            $facultyBreakdown = Course::query()
                ->selectRaw('faculty, COUNT(*) as total')
                ->groupBy('faculty')
                ->orderByDesc('total')
                ->get();

            $recentReplacements = Replacement::with(['timetable.courseSubject.subject', 'requester'])
                ->latest('created_at')
                ->limit(3)
                ->get();

            $recentAppeals = ReplacementAppeal::with(['student', 'replacement'])
                ->latest('created_at')
                ->limit(2)
                ->get();

            return view('admin.dashboard', [
                'stats' => [
                    'courses' => Course::count(),
                    'activeCourses' => Course::where('status', 'active')->count(),
                    'subjects' => Subject::count(),
                    'courseSubjects' => CourseSubject::count(),
                    'enrollments' => CourseEnrollment::where('status', 'enrolled')->count(),
                    'timetables' => Timetable::count(),
                ],
                'facultyBreakdown' => $facultyBreakdown,
                'recentReplacements' => $recentReplacements,
                'recentAppeals' => $recentAppeals,
            ]);
        })->name('dashboard');

        /* -----------------------------------------------------------------
         * Module 2: Course & Subject Module (Ko Soon Lee - 25WMR12907)
         * ----------------------------------------------------------------- */
        Route::prefix('courses')->name('courses.')->group(function () {
            Route::get('/', [CourseController::class, 'index'])->name('index');
            Route::get('/create', [CourseController::class, 'create'])->name('create');
            Route::post('/', [CourseController::class, 'store'])->name('store');
            Route::get('/{courseId}', [CourseController::class, 'show'])->name('show');
            Route::get('/{courseId}/edit', [CourseController::class, 'edit'])->name('edit');
            Route::put('/{courseId}', [CourseController::class, 'update'])->name('update');
        });

        Route::prefix('subjects')->name('subjects.')->group(function () {
            Route::get('/', [SubjectController::class, 'index'])->name('index');
            Route::get('/create', [SubjectController::class, 'create'])->name('create');
            Route::post('/', [SubjectController::class, 'store'])->name('store');
            Route::get('/{subjectId}/edit', [SubjectController::class, 'edit'])->name('edit');
            Route::put('/{subjectId}', [SubjectController::class, 'update'])->name('update');
        });

        Route::prefix('course-subjects')->name('courseSubjects.')->group(function () {
            Route::get('/', [CourseSubjectController::class, 'index'])->name('index');
            Route::get('/create', [CourseSubjectController::class, 'create'])->name('create');
            Route::post('/', [CourseSubjectController::class, 'store'])->name('store');
            Route::get('/{courseSubjectId}', [CourseSubjectController::class, 'show'])->name('show');
            Route::get('/{courseSubjectId}/edit', [CourseSubjectController::class, 'edit'])->name('edit');
            Route::put('/{courseSubjectId}', [CourseSubjectController::class, 'update'])->name('update');
        });

        /* -----------------------------------------------------------------
         * Teammate Starter Admin Routes (Modules 1, 3, 4, 5)
         * ----------------------------------------------------------------- */
        // Module 1: Edison Wong Ka Wang (25WMR09826)
        Route::get('/users', [UserController::class, 'index'])->name('users.index');

        // Module 3: Choi Kah Wai (25WMR09822)
        Route::prefix('timetables')->name('timetables.')->controller(TimetableController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{timetableId}/edit', 'edit')->name('edit');
            Route::put('/{timetableId}', 'update')->name('update');
            Route::get('/class-groups/create', 'createGroup')->name('groups.create');
            Route::post('/class-groups', 'storeGroup')->name('groups.store');
            Route::get('/class-groups/{classGroupId}/edit', 'editGroup')->name('groups.edit');
            Route::put('/class-groups/{classGroupId}', 'updateGroup')->name('groups.update');
        });

        // Module 4: Campus venues
        Route::get('/venues', [VenueController::class, 'index'])->name('venues.index');
        Route::get('/venues/create', [VenueController::class, 'create'])->name('venues.create');
        Route::post('/venues', [VenueController::class, 'store'])->name('venues.store');
        Route::get('/venues/{venueId}/edit', [VenueController::class, 'edit'])->name('venues.edit');
        Route::put('/venues/{venueId}', [VenueController::class, 'update'])->name('venues.update');
        Route::delete('/venues/{venueId}', [VenueController::class, 'destroy'])->name('venues.destroy');
        
        Route::get('/venues/availability', [VenueController::class, 'availabilityMatrix'])->name('venues.availability');

        // Module 5: Replacement requests and student appeals
        Route::get('/appeals', [ReplacementAppealController::class, 'index'])->name('appeals.index');
        Route::get('/appeals/{appealId}', [ReplacementAppealController::class, 'showAppeal'])->name('appeals.show');
        Route::get('/appeals/{appealId}/evidence', [ReplacementAppealController::class, 'downloadEvidence'])->name('appeals.evidence');
        Route::put('/appeals/{appealId}', [ReplacementAppealController::class, 'reviewAppeal'])->name('appeals.review');
        Route::get('/replacements', [ReplacementAppealController::class, 'adminReplacements'])->name('replacements.index');
        Route::put('/replacements/{replacementId}/decision', [ReplacementAppealController::class, 'decideReplacement'])->name('replacements.decision');
    });

/* =========================================================================
 * Lecturer & Student Portal Starter Routes (Module 1, 3, 5)
 * ========================================================================= */

Route::prefix('lecturer')
    ->name('lecturer.')
    ->middleware(['auth', 'role:lecturer'])
    ->group(function () {
        Route::get('/dashboard', [UserController::class, 'lecturerDashboard'])->name('dashboard');
        Route::get('/timetable', [TimetableController::class, 'lecturerTimetable'])->name('timetable');
        Route::get('/replacements/create', [ReplacementAppealController::class, 'createReplacement'])->name('replacements.create');
        Route::post('/replacements', [ReplacementAppealController::class, 'storeReplacement'])->name('replacements.store');
    });

Route::prefix('student')
    ->name('student.')
    ->middleware(['auth', 'role:student'])
    ->group(function () {
        Route::get('/dashboard', [UserController::class, 'studentDashboard'])->name('dashboard');
        Route::get('/timetable', [TimetableController::class, 'studentTimetable'])->name('timetable');
        Route::get('/appeals', [ReplacementAppealController::class, 'myAppeals'])->name('appeals.index');
        Route::get('/replacements/{replacementId}/appeal', [ReplacementAppealController::class, 'createAppeal'])->name('appeals.create');
        Route::post('/replacements/{replacementId}/appeal', [ReplacementAppealController::class, 'storeAppeal'])->name('appeals.store');
    });
