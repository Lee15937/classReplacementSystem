<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace Tests\Feature;

use App\Models\User;
use App\Models\Course;
use App\Models\ClassGroup;
use App\Models\CourseEnrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UserEnrollmentManagementTest extends TestCase
{
    private User $admin;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array', 'hashing.bcrypt.rounds' => 4]);
        DB::purge('sqlite');
        foreach (glob(database_path('migrations/*.php')) as $file) (require $file)->up();
        $this->admin = User::create(['userId' => 'U0001', 'name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'OriginalPass@123', 'role' => 'admin', 'status' => 'active']);
        $this->student = User::create(['userId' => 'U0002', 'name' => 'Student', 'email' => 'student@example.test', 'password' => 'OriginalPass@123', 'role' => 'student', 'status' => 'active']);
        Course::create(['courseId' => 'C0001', 'courseCode' => 'RSD', 'courseName' => 'Software', 'faculty' => 'FOCS', 'status' => 'active']);
        ClassGroup::create(['classGroupId' => 'CG0001', 'groupCode' => 'RSD-G1', 'courseId' => 'C0001', 'year' => 2026, 'semester' => 2, 'capacity' => 1, 'status' => 'active']);
        Http::preventStrayRequests();
        Http::fake(fn ($request) => Http::response(['status' => 'S', 'requestID' => 'TEST', 'timeStamp' => now()->format('Y-m-d H:i:s'), 'data' => str_contains($request->url(), 'classGroups') ? ClassGroup::all()->toArray() : Course::all()->toArray()]));
        $this->actingAs($this->admin);
    }

    private function enrollment(array $extra = []): array
    {
        return array_merge(['courseId' => 'C0001', 'classGroupId' => 'CG0001', 'year' => 2026, 'semester' => 2, 'status' => 'active'], $extra);
    }

    public function test_admin_creates_each_account_role_with_hashed_password_and_generated_id(): void
    {
        foreach (['admin', 'lecturer', 'student'] as $index => $role) {
            $this->post(route('admin.users.store'), ['name' => 'Test '.$role, 'email' => strtoupper($role).'@EXAMPLE.ORG ', 'password' => 'StrongPassword@123', 'password_confirmation' => 'StrongPassword@123', 'role' => $role, 'status' => 'active', 'userId' => 'FORGED'])->assertRedirect(route('admin.users.index'));
            $user = User::where('email', $role.'@example.org')->firstOrFail();
            $this->assertSame('U'.str_pad((string) ($index + 3), 4, '0', STR_PAD_LEFT), $user->userId);
            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check('StrongPassword@123', $user->password));
        }
    }

    public function test_duplicate_email_and_self_deactivation_are_rejected(): void
    {
        $this->post(route('admin.users.store'), ['name' => 'Duplicate', 'email' => ' STUDENT@EXAMPLE.TEST ', 'password' => 'StrongPassword@123', 'password_confirmation' => 'StrongPassword@123', 'role' => 'student', 'status' => 'active'])->assertSessionHasErrors('email');
        $this->put(route('admin.users.update', $this->admin->userId), ['name' => 'Admin', 'email' => $this->admin->email, 'role' => 'admin', 'status' => 'inactive'])->assertSessionHasErrors('status');
        $this->assertSame('active', $this->admin->fresh()->status);
    }

    public function test_user_edit_keeps_password_when_blank_and_search_filters_combine(): void
    {
        $hash = $this->student->password;
        $this->put(route('admin.users.update', $this->student->userId), ['name' => 'Updated Student', 'email' => $this->student->email, 'role' => 'student', 'status' => 'inactive', 'password' => '', 'password_confirmation' => ''])->assertRedirect(route('admin.users.index'));
        $this->assertSame($hash, $this->student->fresh()->password);
        $response = $this->get(route('admin.users.index', ['search' => 'Updated', 'role' => 'student', 'status' => 'inactive']));
        $response->assertOk()->assertViewHas('users', fn ($users) => $users->total() === 1 && $users->first()->userId === $this->student->userId);
        $this->get(route('admin.users.index', ['search' => 'U0001', 'role' => 'student']))->assertViewHas('users', fn ($users) => $users->total() === 0);
    }

    public function test_enrollment_create_edit_and_duplicate_prevention(): void
    {
        $url = route('admin.users.enrollments.store', $this->student->userId);
        $this->post($url, $this->enrollment())->assertRedirect(route('admin.users.enrollments.index', $this->student->userId));
        $record = CourseEnrollment::firstOrFail();
        $this->assertSame('CE0001', $record->enrollmentId);
        $this->post($url, $this->enrollment())->assertSessionHasErrors('courseId');
        $this->get(route('admin.users.enrollments.edit', [$this->student->userId, $record->enrollmentId]))->assertOk()->assertSee('Save Changes')->assertViewHas('editing', fn ($row) => $row->enrollmentId === $record->enrollmentId);
        $this->put(route('admin.users.enrollments.update', [$this->student->userId, $record->enrollmentId]), $this->enrollment(['status' => 'completed']))->assertRedirect();
        $this->assertSame('completed', $record->fresh()->status);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/courses') && $request->hasHeader('Authorization') && isset($request['requestID'], $request['timeStamp']));
        Http::assertSent(fn ($request) => str_contains($request->url(), '/classGroups'));
    }

    public function test_group_term_capacity_and_record_ownership_are_enforced(): void
    {
        $url = route('admin.users.enrollments.store', $this->student->userId);
        $this->post($url, $this->enrollment(['year' => 2025]))->assertSessionHasErrors('classGroupId');
        $this->post($url, $this->enrollment())->assertRedirect();
        $other = User::create(['userId' => 'U0003', 'name' => 'Other', 'email' => 'other@example.test', 'password' => 'OriginalPass@123', 'role' => 'student', 'status' => 'active']);
        $this->post(route('admin.users.enrollments.store', $other->userId), $this->enrollment())->assertSessionHasErrors('classGroupId');
        $this->put(route('admin.users.enrollments.update', [$other->userId, 'CE0001']), $this->enrollment(['status' => 'dropped']))->assertNotFound();
        $this->assertSame('active', CourseEnrollment::findOrFail('CE0001')->status);
    }

    public function test_api_outage_prevents_saving_but_preserves_existing_history(): void
    {
        CourseEnrollment::create($this->enrollment() + ['userId' => $this->student->userId, 'enrollmentId' => 'CE0001']);
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(fn () => Http::response('Unavailable', 503));
        $this->get(route('admin.users.enrollments.index', $this->student->userId))->assertOk()->assertSee('CE0001')->assertViewHas('available', false);
        $this->post(route('admin.users.enrollments.store', $this->student->userId), $this->enrollment())->assertSessionHas('error');
        $this->assertSame(1, CourseEnrollment::count());
    }

    public function test_students_cannot_manage_users_or_enrollments(): void
    {
        $this->flushSession();
        $this->actingAs($this->student)->post(route('admin.users.store'), [])->assertForbidden();
        $this->post(route('admin.users.enrollments.store', $this->student->userId), $this->enrollment())->assertForbidden();
        $this->assertSame(0, CourseEnrollment::count());
    }
}
