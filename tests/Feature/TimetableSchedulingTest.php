<?php

namespace Tests\Feature;

use App\Models\ClassGroup;
use App\Models\CourseEnrollment;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TimetableSchedulingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createRecords();
        $this->admin = User::create([
            'userId' => 'UADMIN', 'name' => 'Admin', 'email' => 'admin-module3@example.test',
            'password' => 'Password@123', 'role' => 'admin', 'status' => 'active',
        ]);
        $this->fakeModuleApis();
    }

    public function test_admin_can_create_a_class_group_and_assign_matching_active_enrollments(): void
    {
        CourseEnrollment::create([
            'enrollmentId' => 'CE0003', 'userId' => 'U0006', 'courseId' => 'C0001', 'classGroupId' => null,
            'year' => 2026, 'semester' => 2, 'status' => 'active',
        ]);

        $this->actingAs($this->admin)->post('/admin/timetables/class-groups', [
            'groupCode' => 'RSD3S2G3', 'courseId' => 'C0001', 'year' => 2026,
            'semester' => 2, 'capacity' => 20, 'status' => 'active', 'enrollmentIds' => ['CE0003'],
        ])->assertRedirect(route('admin.timetables.index'));

        $this->assertDatabaseHas('class_groups', ['classGroupId' => 'CG0003', 'groupCode' => 'RSD3S2G3']);
        $this->assertDatabaseHas('course_enrollments', ['enrollmentId' => 'CE0003', 'classGroupId' => 'CG0003']);
    }

    public function test_admin_can_assign_a_free_timetable_slot(): void
    {
        $this->actingAs($this->admin)->post('/admin/timetables', $this->slotData())
            ->assertRedirect(route('admin.timetables.index'));

        $this->assertDatabaseHas('timetables', [
            'timetableId' => 'T0001', 'classGroupId' => 'CG0001', 'lecturerId' => 'U0002',
            'venueId' => 'V0001', 'startTime' => '09:00', 'endTime' => '10:00',
        ]);
    }

    public function test_timetable_times_must_use_half_hour_intervals_within_daily_bounds(): void
    {
        foreach ([
            [['startTime' => '09:01'], 'startTime'],
            [['startTime' => '07:30'], 'startTime'],
            [['startTime' => '19:30'], 'startTime'],
            [['startTime' => '22:01'], 'startTime'],
            [['endTime' => '10:01'], 'endTime'],
            [['endTime' => '07:59'], 'endTime'],
            [['endTime' => '20:30'], 'endTime'],
            [['endTime' => '22:30'], 'endTime'],
            [['startTime' => '09:00', 'endTime' => '10:30'], 'endTime'],
            [['startTime' => '09:00', 'endTime' => '11:30'], 'endTime'],
        ] as [$overrides, $errorField]) {
            $this->actingAs($this->admin)->from('/admin/timetables/create')
                ->post('/admin/timetables', $this->slotData($overrides))
                ->assertRedirect('/admin/timetables/create')
                ->assertSessionHasErrors($errorField);
        }
    }

    public function test_a_class_can_be_scheduled_for_exactly_two_hours(): void
    {
        $this->actingAs($this->admin)->post('/admin/timetables', $this->slotData([
            'startTime' => '09:00', 'endTime' => '11:00',
        ]))->assertRedirect(route('admin.timetables.index'));

        $this->assertDatabaseHas('timetables', ['timetableId' => 'T0001', 'startTime' => '09:00', 'endTime' => '11:00']);
    }

    public function test_admin_group_and_timetable_forms_render(): void
    {
        $this->actingAs($this->admin)->get('/admin/timetables/class-groups/create')
            ->assertOk()->assertSee('Create Class Group')->assertSee('Assign active student enrollments');

        $response = $this->actingAs($this->admin)->get('/admin/timetables/create');
        $response
            ->assertOk()->assertSee('Assign Timetable Slot')->assertSee('Recurring Weekly Class')
            ->assertSee('8:00 AM')->assertSee('7:00 PM')->assertSee('8:00 PM');
        preg_match('/<select id="startTime".*?<\/select>/s', $response->getContent(), $startTimeSelect);
        $this->assertNotEmpty($startTimeSelect);
        $this->assertStringNotContainsString('value="19:30"', $startTimeSelect[0]);
    }

    public function test_admin_can_delete_an_unused_group_and_keep_its_enrollments(): void
    {
        $this->actingAs($this->admin)->delete('/admin/timetables/class-groups/CG0001')
            ->assertRedirect(route('admin.timetables.index'));

        $this->assertDatabaseMissing('class_groups', ['classGroupId' => 'CG0001']);
        $this->assertDatabaseHas('course_enrollments', ['enrollmentId' => 'CE0001', 'classGroupId' => null]);
    }

    public function test_group_with_scheduled_classes_cannot_be_deleted(): void
    {
        $this->slot('T0001', 'CG0001', 'U0002', 'V0001', 'Monday', '09:00:00', '10:00:00');

        $this->actingAs($this->admin)->from('/admin/timetables/class-groups/CG0001/edit')
            ->delete('/admin/timetables/class-groups/CG0001')->assertRedirect('/admin/timetables/class-groups/CG0001/edit')
            ->assertSessionHasErrors('classGroupId');

        $this->assertDatabaseHas('class_groups', ['classGroupId' => 'CG0001']);
    }

    public function test_admin_can_delete_a_timetable_slot_without_replacement_requests(): void
    {
        $this->slot('T0001', 'CG0001', 'U0002', 'V0001', 'Monday', '09:00:00', '10:00:00');

        $this->actingAs($this->admin)->delete('/admin/timetables/T0001')
            ->assertRedirect(route('admin.timetables.index'));

        $this->assertDatabaseMissing('timetables', ['timetableId' => 'T0001']);
    }

    public function test_same_group_lecturer_and_venue_clashes_are_rejected(): void
    {
        $this->slot('T0001', 'CG0001', 'U0003', 'V0002', 'Monday', '09:00:00', '10:00:00');

        // Same group, but different lecturer and room.
        $this->actingAs($this->admin)->from('/admin/timetables/create')->post('/admin/timetables', $this->slotData([
            'lecturerId' => 'U0003', 'venueId' => 'V0001', 'startTime' => '09:30', 'endTime' => '10:30',
        ]))->assertRedirect('/admin/timetables/create')->assertSessionHasErrors('startTime');

        // Same lecturer, but different group and room.
        $this->actingAs($this->admin)->from('/admin/timetables/create')->post('/admin/timetables', $this->slotData([
            'classGroupId' => 'CG0002', 'courseSubjectId' => 'CS0002', 'lecturerId' => 'U0003',
            'venueId' => 'V0001', 'startTime' => '09:30', 'endTime' => '10:30',
        ]))->assertRedirect('/admin/timetables/create')->assertSessionHasErrors('startTime');

        // Same venue, but different group and lecturer.
        $this->actingAs($this->admin)->from('/admin/timetables/create')->post('/admin/timetables', $this->slotData([
            'classGroupId' => 'CG0002', 'courseSubjectId' => 'CS0002', 'lecturerId' => 'U0002',
            'venueId' => 'V0002', 'startTime' => '09:30', 'endTime' => '10:30',
        ]))->assertRedirect('/admin/timetables/create')->assertSessionHasErrors('startTime');
    }

    public function test_clash_for_a_student_enrolled_in_another_group_is_rejected(): void
    {
        $this->slot('T0001', 'CG0002', 'U0003', 'V0002', 'Monday', '09:00:00', '10:00:00');

        $this->actingAs($this->admin)->from('/admin/timetables/create')->post('/admin/timetables', $this->slotData([
            'lecturerId' => 'U0002', 'venueId' => 'V0001', 'startTime' => '09:30', 'endTime' => '10:30',
        ]))->assertRedirect('/admin/timetables/create')->assertSessionHasErrors('startTime');
    }

    public function test_student_and_lecturer_views_show_only_their_own_schedule(): void
    {
        $this->slot('T0001', 'CG0001', 'U0002', 'V0001', 'Monday', '09:00:00', '10:30:00');
        $this->slot('T0002', 'CG0002', 'U0003', 'V0002', 'Tuesday', '11:00:00', '12:00:00');

        $lecturer = User::findOrFail('U0002');
        $this->actingAs($lecturer)->get('/lecturer/timetable')->assertOk()
            ->assertSee('1 hours 30 minutes per week')->assertSee('RSD3S2G1');

        // Start a separate browser session when changing authenticated identities.
        $this->flushSession();
        $student = User::findOrFail('U0005');
        $this->actingAs($student)->get('/student/timetable')->assertOk()
            ->assertSee('RSD3S2G1')->assertSee('RIS3S2G1')->assertSee('Monday')->assertSee('09:00')
            ->assertSee('Tuesday')->assertSee('11:00')->assertSee('weekly-timetable');

        $this->actingAs($student)->get('/student/timetable?courseId=C0002')->assertOk()
            ->assertSee('RIS3S2G1')->assertSee('BMSE3343')->assertDontSee('RSD3S2G1')->assertDontSee('BMIT3173');
    }

    private function createRecords(): void
    {
        foreach ([['C0001', 'RSD'], ['C0002', 'RIS']] as [$id, $code]) {
            \DB::table('courses')->insert([
                'courseId' => $id, 'courseCode' => $code, 'courseName' => $code.' programme',
                'faculty' => 'FOCS', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach ([['S0001', 'BMIT3173'], ['S0002', 'BMSE3343']] as [$id, $code]) {
            \DB::table('subjects')->insert([
                'subjectId' => $id, 'subjectCode' => $code, 'subjectName' => $code.' subject',
                'creditHours' => 3, 'category' => 'Core', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach ([['CS0001', 'C0001', 'S0001'], ['CS0002', 'C0002', 'S0002']] as [$id, $course, $subject]) {
            \DB::table('course_subjects')->insert(['courseSubjectId' => $id, 'courseId' => $course, 'subjectId' => $subject, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach ([
            ['U0001', 'Admin', 'admin'], ['U0002', 'Lecturer One', 'lecturer'],
            ['U0003', 'Lecturer Two', 'lecturer'], ['U0005', 'Student One', 'student'], ['U0006', 'Student Two', 'student'],
        ] as [$id, $name, $role]) {
            User::create(['userId' => $id, 'name' => $name, 'email' => strtolower($id).'@example.test', 'password' => 'Password@123', 'role' => $role, 'status' => 'active']);
        }
        foreach ([['CG0001', 'RSD3S2G1', 'C0001'], ['CG0002', 'RIS3S2G1', 'C0002']] as [$id, $code, $course]) {
            ClassGroup::create(['classGroupId' => $id, 'groupCode' => $code, 'courseId' => $course, 'year' => 2026, 'semester' => 2, 'capacity' => 30, 'status' => 'active']);
        }
        CourseEnrollment::create(['enrollmentId' => 'CE0001', 'userId' => 'U0005', 'courseId' => 'C0001', 'classGroupId' => 'CG0001', 'year' => 2026, 'semester' => 2, 'status' => 'active']);
        CourseEnrollment::create(['enrollmentId' => 'CE0002', 'userId' => 'U0005', 'courseId' => 'C0002', 'classGroupId' => 'CG0002', 'year' => 2026, 'semester' => 2, 'status' => 'active']);
        foreach ([['V0001', 'ROOM-1', 40], ['V0002', 'ROOM-2', 40]] as [$id, $code, $capacity]) {
            \DB::table('venues')->insert(['venueId' => $id, 'venueCode' => $code, 'venueName' => 'Tutorial Room '.$code, 'venueType' => 'Tutorial Room', 'block' => 'A', 'capacity' => $capacity, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function fakeModuleApis(): void
    {
        Http::fake(function (Request $request) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $data = match (true) {
                str_ends_with($path, '/users/lecturers') => [
                    ['userId' => 'U0002', 'name' => 'Lecturer One', 'role' => 'lecturer', 'status' => 'active'],
                    ['userId' => 'U0003', 'name' => 'Lecturer Two', 'role' => 'lecturer', 'status' => 'active'],
                ],
                str_ends_with($path, '/enrollments/byClassGroup/CG0001') => [
                    ['userId' => 'U0005', 'classGroupId' => 'CG0001', 'status' => 'active'],
                ],
                str_ends_with($path, '/enrollments/byClassGroup/CG0002') => [
                    ['userId' => 'U0005', 'classGroupId' => 'CG0002', 'status' => 'active'],
                ],
                str_ends_with($path, '/courseSubject/CS0001') => ['courseSubjectId' => 'CS0001', 'courseId' => 'C0001', 'subject' => ['status' => 'active']],
                str_ends_with($path, '/courseSubject/CS0002') => ['courseSubjectId' => 'CS0002', 'courseId' => 'C0002', 'subject' => ['status' => 'active']],
                str_ends_with($path, '/courseSubject') => [
                    ['courseSubjectId' => 'CS0001', 'courseId' => 'C0001', 'course' => ['courseCode' => 'RSD'], 'subject' => ['subjectCode' => 'BMIT3173', 'subjectName' => 'Programming', 'status' => 'active']],
                    ['courseSubjectId' => 'CS0002', 'courseId' => 'C0002', 'course' => ['courseCode' => 'RIS'], 'subject' => ['subjectCode' => 'BMSE3343', 'subjectName' => 'Software', 'status' => 'active']],
                ],
                str_ends_with($path, '/courses') => [
                    ['courseId' => 'C0001', 'courseCode' => 'RSD', 'courseName' => 'Software Systems', 'status' => 'active'],
                    ['courseId' => 'C0002', 'courseCode' => 'RIS', 'courseName' => 'Information Systems', 'status' => 'active'],
                ],
                str_ends_with($path, '/courses/C0001') => ['courseId' => 'C0001', 'status' => 'active'],
                str_ends_with($path, '/courses/C0002') => ['courseId' => 'C0002', 'status' => 'active'],
                str_ends_with($path, '/venues') => [
                    ['venueId' => 'V0001', 'venueCode' => 'ROOM-1', 'venueName' => 'Tutorial Room ROOM-1', 'capacity' => 40, 'status' => 'available'],
                    ['venueId' => 'V0002', 'venueCode' => 'ROOM-2', 'venueName' => 'Tutorial Room ROOM-2', 'capacity' => 40, 'status' => 'available'],
                ],
                default => [],
            };

            return Http::response(['status' => 'S', 'data' => $data, 'requestID' => 'REQ-TEST', 'timeStamp' => now()->format('Y-m-d H:i:s')]);
        });
    }

    private function slotData(array $overrides = []): array
    {
        return array_merge([
            'courseSubjectId' => 'CS0001', 'classGroupId' => 'CG0001', 'lecturerId' => 'U0002',
            'venueId' => 'V0001', 'dayOfWeek' => 'Monday', 'startTime' => '09:00', 'endTime' => '10:00', 'sessionType' => 'Lecture',
        ], $overrides);
    }

    private function slot(string $id, string $groupId, string $lecturerId, string $venueId, string $day, string $start, string $end): void
    {
        Timetable::create([
            'timetableId' => $id,
            'courseSubjectId' => $groupId === 'CG0002' ? 'CS0002' : 'CS0001',
            'classGroupId' => $groupId, 'lecturerId' => $lecturerId, 'venueId' => $venueId,
            'dayOfWeek' => $day, 'startTime' => $start, 'endTime' => $end, 'sessionType' => 'Lecture',
        ]);
    }
}
