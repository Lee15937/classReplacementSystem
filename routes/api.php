<?php

/**
 * REST API Routes — TAR UMT Class Replacement Management System (Port 8001 API Provider)
 *
 * All endpoints comply with the BMIT3173 Interface Agreement (IFA) standard
 * (status: S|F|E, requestID, timeStamp) and are protected by:
 *   - api.auth (HMAC-SHA256 signed Bearer token or Sanctum token)
 *   - role:admin on administrative mutation endpoints (Threat 1)
 *   - throttle:60,1 rate limiting & DB::disconnect() in controllers (Threat 2)
 *
 * IMPORTANT: Static routes are registered BEFORE parameterized {id} routes to avoid shadowing.
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module & Shared API Routing
 */

use App\Http\Controllers\CourseModule\CourseController;
use App\Http\Controllers\CourseModule\CourseSubjectController;
use App\Http\Controllers\CourseModule\SubjectController;
use App\Http\Controllers\ReplacementModule\ReplacementAppealController;
use App\Http\Controllers\TimetableModule\TimetableController;
use App\Http\Controllers\UserModule\UserController;
use App\Http\Controllers\VenueModule\VenueController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api.auth', 'throttle:60,1'])->group(function () {

    /* =========================================================================
     * Module 2: Course & Subject Module APIs (Ko Soon Lee - 25WMR12907)
     * ========================================================================= */

    // Inter-module read endpoints (accessible to any authenticated module role)
    Route::get('/courses', [CourseController::class, 'apiIndex']);
    Route::get('/courses/{courseId}', [CourseController::class, 'apiShow']);

    Route::get('/subjects', [SubjectController::class, 'apiIndex']);
    Route::get('/subjects/{subjectId}', [SubjectController::class, 'apiShow']);
    Route::get('/subject/byCourseSubject/{courseSubjectId}', [SubjectController::class, 'apiGetByCourseSubject']);

    Route::get('/courseSubject', [CourseSubjectController::class, 'apiIndex']);
    // Static lookup registered BEFORE wildcard {courseSubjectId}
    Route::get('/courseSubject/fetchCourseSubjectWithForeignKeys', [CourseSubjectController::class, 'apiFetchWithForeignKeys']);
    Route::get('/courseSubjects/byCourse/{courseId}', [CourseSubjectController::class, 'apiGetByCourse']);
    Route::get('/courseSubject/{courseSubjectId}', [CourseSubjectController::class, 'apiShow']);

    // Administrative write endpoints (strictly enforced by role:admin — Threat 1)
    Route::middleware('role:admin')->group(function () {
        Route::post('/courses', [CourseController::class, 'apiStore']);
        Route::put('/courses/{courseId}', [CourseController::class, 'apiUpdate']);

        Route::post('/subjects', [SubjectController::class, 'apiStore']);
        Route::put('/subjects/{subjectId}', [SubjectController::class, 'apiUpdate']);

        Route::post('/courseSubject', [CourseSubjectController::class, 'apiStore']);
        Route::put('/courseSubject/{courseSubjectId}', [CourseSubjectController::class, 'apiUpdate']);
    });

    /* =========================================================================
     * Module 1: User & Course Enrollment APIs (Edison Wong Ka Wang - 25WMR09826)
     * Pre-built read endpoints consumed by Module 2 & Module 3
     * ========================================================================= */
    Route::get('/users/lecturers', [UserController::class, 'apiLecturers']);
    Route::get('/users/{id}', [UserController::class, 'apiShow']);

    Route::get('/enrollments/course-counts', [UserController::class, 'apiEnrollmentCountsByCourse']);
    Route::get('/enrollments/byCourse/{courseId}', [UserController::class, 'apiEnrollmentsByCourse']);
    Route::get('/enrollments/byClassGroup/{groupId}', [UserController::class, 'apiEnrollmentsByClassGroup']);
    Route::get('/enrollments/student/{id}', [UserController::class, 'apiEnrollmentsByStudent']);

    /* =========================================================================
     * Module 3: Class Group & Timetable APIs (Choi Kah Wai - 25WMR09822)
     * Pre-built read endpoints consumed by Module 2 & Module 5
     * ========================================================================= */
    Route::get('/classGroups', [TimetableController::class, 'apiClassGroups']);
    Route::get('/timetables/course-subject-counts', [TimetableController::class, 'apiCountsByCourseSubject']);
    Route::get('/timetables/byCourseSubject/{courseSubjectId}', [TimetableController::class, 'apiByCourseSubject']);
    Route::get('/timetables/group/{groupId}', [TimetableController::class, 'apiByGroup']);
    Route::get('/timetables/lecturer/{lecturerId}', [TimetableController::class, 'apiByLecturer']);
    Route::get('/timetables/{id}', [TimetableController::class, 'apiShow']);

    /* =========================================================================
     * Module 4: Campus Venue & Facility APIs (Gan Jue Yu - 25WMR01003)
     * Starter endpoints — expand with transactional allocation & Decorator pattern
     * ========================================================================= */
    Route::get('/venues', [VenueController::class, 'apiIndex']);
    Route::get('/venues/available-slots', [VenueController::class, 'apiAvailableSlots']);
    Route::post('/venues/allocate', [VenueController::class, 'apiAllocate'])->middleware('role:admin,lecturer');
    Route::delete('/venues/release/{id}', [VenueController::class, 'apiRelease'])->middleware('role:admin,lecturer');

    /* =========================================================================
     * Module 5: Class Replacement & Appeal APIs (Lee Mee Liang - 23WMR07651)
     * Starter endpoints — expand with approval/appeal actions & Observer pattern
     * ========================================================================= */
    Route::get('/replacements', [ReplacementAppealController::class, 'apiReplacements']);
    Route::get('/replacements/{id}', [ReplacementAppealController::class, 'apiShowReplacement']);
    Route::get('/appeals/byStudent/{studentId}', [ReplacementAppealController::class, 'apiAppealsByStudent']);
    Route::get('/appeals/student/{studentId}', [ReplacementAppealController::class, 'apiAppealsByStudent']);
});
