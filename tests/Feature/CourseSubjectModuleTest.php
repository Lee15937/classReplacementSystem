<?php
/**
 * Feature Tests: Course & Subject Module (MVC, ORM, Facade, IFA APIs, Security, Cross-Module APIs)
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Subject;
use App\Models\User;
use App\Support\InternalApiToken;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CourseSubjectModuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // These API endpoints disconnect their database connection after each request.
        // A file-backed test database preserves state when the connection is reopened.
        Artisan::call('migrate:fresh', ['--force' => true]);
        Artisan::call('db:seed', ['--force' => true]);
    }

    public function test_unauthenticated_api_request_is_rejected_with_ifa_401(): void
    {
        $response = $this->getJson('/api/courses?requestID=TEST-401-REQ');

        $response->assertStatus(401)
            ->assertJson([
                'status' => 'F',
                'requestID' => 'TEST-401-REQ',
            ])
            ->assertJsonStructure(['status', 'requestID', 'timeStamp', 'message', 'data']);
    }

    public function test_non_admin_bearer_token_is_blocked_from_admin_write_apis(): void
    {
        $studentToken = InternalApiToken::generate('student', 'U0004');

        // Read endpoint allowed for authenticated inter-module consumer
        $readResponse = $this->withToken($studentToken)
            ->getJson('/api/courses?requestID=TEST-READ-1');

        $readResponse->assertStatus(200)
            ->assertJson(['status' => 'S', 'requestID' => 'TEST-READ-1']);

        // Write endpoint strictly blocked by role:admin (Threat 1)
        $writeResponse = $this->withToken($studentToken)
            ->postJson('/api/courses', [
                'requestID' => 'TEST-BLOCK-1',
                'courseCode' => 'HACK01',
                'courseName' => 'Unauthorized Course',
                'faculty' => 'FOCS',
            ]);

        $writeResponse->assertStatus(403)
            ->assertJson([
                'status' => 'F',
                'requestID' => 'TEST-BLOCK-1',
            ]);
    }

    public function test_admin_can_crud_course_subject_and_mapping_via_ifa_apis(): void
    {
        $adminToken = InternalApiToken::generate('admin', 'U0001');
        $createdCourseId = null;
        $createdSubjectId = null;
        $createdMappingId = null;

        try {
            // 1. Create Course
            $courseRes = $this->withToken($adminToken)->postJson('/api/courses', [
                'requestID' => 'REQ-TEST-C1',
                'courseCode' => 'TST99',
                'courseName' => 'Bachelor of Test Engineering',
                'faculty' => 'FOCS',
                'status' => 'active',
            ]);

            $courseRes->assertStatus(201)
                ->assertJson(['status' => 'S', 'requestID' => 'REQ-TEST-C1']);
            $createdCourseId = $courseRes->json('data.courseId');
            $this->assertNotNull($createdCourseId);

            // 2. Create Subject
            $subjectRes = $this->withToken($adminToken)->postJson('/api/subjects', [
                'requestID' => 'REQ-TEST-S1',
                'subjectCode' => 'BMIT9999',
                'subjectName' => 'Automated Testing Practicum',
                'creditHours' => 3,
                'category' => 'Elective',
                'status' => 'active',
            ]);

            $subjectRes->assertStatus(201)
                ->assertJson(['status' => 'S', 'requestID' => 'REQ-TEST-S1']);
            $createdSubjectId = $subjectRes->json('data.subjectId');
            $this->assertNotNull($createdSubjectId);

            // 3. Create Course-Subject Mapping
            $mapRes = $this->withToken($adminToken)->postJson('/api/courseSubject', [
                'requestID' => 'REQ-TEST-CS1',
                'courseId' => $createdCourseId,
                'subjectId' => $createdSubjectId,
            ]);

            $mapRes->assertStatus(201)
                ->assertJson(['status' => 'S', 'requestID' => 'REQ-TEST-CS1']);
            $createdMappingId = $mapRes->json('data.courseSubjectId');
            $this->assertNotNull($createdMappingId);

            // 4. Duplicate mapping must fail with HTTP 409 IFA status F
            $dupRes = $this->withToken($adminToken)->postJson('/api/courseSubject', [
                'requestID' => 'REQ-TEST-DUP',
                'courseId' => $createdCourseId,
                'subjectId' => $createdSubjectId,
            ]);
            $dupRes->assertStatus(409)
                ->assertJson(['status' => 'F', 'requestID' => 'REQ-TEST-DUP']);

            // 5. Static foreign-key lookup route must NOT be shadowed by wildcard
            $fkRes = $this->withToken($adminToken)->getJson(
                "/api/courseSubject/fetchCourseSubjectWithForeignKeys?courseId={$createdCourseId}&subjectId={$createdSubjectId}&requestID=REQ-FK-1"
            );
            $fkRes->assertStatus(200)
                ->assertJson([
                    'status' => 'S',
                    'requestID' => 'REQ-FK-1',
                    'data' => [
                        'courseSubjectId' => $createdMappingId,
                    ],
                ]);

            // 6. Resolve Subject by CourseSubject ID
            $byCsRes = $this->withToken($adminToken)->getJson("/api/subject/byCourseSubject/{$createdMappingId}?requestID=REQ-SUB-1");
            $byCsRes->assertStatus(200)
                ->assertJson([
                    'status' => 'S',
                    'requestID' => 'REQ-SUB-1',
                    'data' => [
                        'subjectId' => $createdSubjectId,
                    ],
                ]);
        } finally {
            if ($createdMappingId) {
                CourseSubject::where('courseSubjectId', $createdMappingId)->delete();
            }
            if ($createdSubjectId) {
                Subject::where('subjectId', $createdSubjectId)->delete();
            }
            if ($createdCourseId) {
                Course::where('courseId', $createdCourseId)->delete();
            }
        }
    }

    public function test_cross_module_apis_from_module_1_and_module_3_return_ifa_data_with_class_groups(): void
    {
        $token = InternalApiToken::generate('admin', 'U0001');

        // Module 1: Enrollment counts & per-course student roster with ClassGroup (Review Point #1 & #2)
        $countsRes = $this->withToken($token)->getJson('/api/enrollments/course-counts?requestID=M1-CNT');
        $countsRes->assertStatus(200)->assertJson(['status' => 'S', 'requestID' => 'M1-CNT']);

        $enrRes = $this->withToken($token)->getJson('/api/enrollments/byCourse/C0001?requestID=M1-ENR');
        $enrRes->assertStatus(200)
            ->assertJson(['status' => 'S', 'requestID' => 'M1-ENR'])
            ->assertJsonStructure([
                'data' => [
                    '*' => ['enrollmentId', 'student' => ['userId', 'name'], 'classGroup' => ['classGroupId', 'groupCode']],
                ],
            ]);

        // Module 3: Timetable counts & scheduled slots per CourseSubject (Review Point #2)
        $ttCountsRes = $this->withToken($token)->getJson('/api/timetables/course-subject-counts?requestID=M3-CNT');
        $ttCountsRes->assertStatus(200)->assertJson(['status' => 'S', 'requestID' => 'M3-CNT']);

        $ttRes = $this->withToken($token)->getJson('/api/timetables/byCourseSubject/CS0001?requestID=M3-TT');
        $ttRes->assertStatus(200)
            ->assertJson(['status' => 'S', 'requestID' => 'M3-TT'])
            ->assertJsonStructure([
                'data' => [
                    '*' => ['timetableId', 'dayOfWeek', 'startTime', 'endTime', 'classGroup', 'lecturer', 'venue'],
                ],
            ]);
    }

    public function test_web_routes_enforce_admin_rbac_and_render_course_subject_views(): void
    {
        // Guest can access login page and is redirected from protected admin pages
        $this->get('/login')->assertStatus(200)->assertSee('TAR UMT');
        $this->get('/admin/courses')->assertRedirect('/login');

        // Student receives 403 Forbidden on admin routes
        $student = User::find('U0005');
        $this->actingAs($student)->get('/admin/courses')->assertStatus(403);

        // Mock Port 8001 HTTP calls for isolated web rendering verification
        Http::fake([
            '*/enrollments/course-counts*' => Http::response([
                'status' => 'S',
                'requestID' => 'MOCK-M1-CNT',
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => ['C0001' => ['total' => 2]],
            ], 200),
            '*/enrollments/byCourse/*' => Http::response([
                'status' => 'S',
                'requestID' => 'MOCK-M1-SHOW',
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [],
            ], 200),
            '*/timetables/course-subject-counts*' => Http::response([
                'status' => 'S',
                'requestID' => 'MOCK-M3-CNT',
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => ['CS0001' => 2],
            ], 200),
            '*/timetables/byCourseSubject/*' => Http::response([
                'status' => 'S',
                'requestID' => 'MOCK-M3-SHOW',
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [],
            ], 200),
        ]);

        $admin = User::find('U0001');
        $lecturer = User::find('U0002');

        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200)->assertSee('Module 2');
        $this->actingAs($admin)->get('/admin/courses')->assertStatus(200)->assertSee('MOCK-M1-CNT');
        $this->actingAs($admin)->get('/admin/courses/C0001')->assertStatus(200)->assertSee('MOCK-M1-SHOW');
        $this->actingAs($admin)->get('/admin/subjects')->assertStatus(200)->assertSee('BMIT3173');
        $this->actingAs($admin)->get('/admin/course-subjects')->assertStatus(200)->assertSee('MOCK-M3-CNT');
        $this->actingAs($admin)->get('/admin/course-subjects/CS0001')->assertStatus(200)->assertSee('MOCK-M3-SHOW');
        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/timetables')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/venues')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/appeals')->assertStatus(200);
        $this->flushSession();
        $this->actingAs($lecturer)->get('/lecturer/dashboard')->assertStatus(200)->assertSee($lecturer->name);
        $this->flushSession();
        $this->actingAs($student)->get('/student/dashboard')->assertStatus(200)->assertSee($student->name);
    }
}
