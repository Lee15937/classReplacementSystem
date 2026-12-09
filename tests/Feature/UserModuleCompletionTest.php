<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace Tests\Feature;

use App\Models\User;
use App\Support\InternalApiToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UserModuleCompletionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array', 'hashing.bcrypt.rounds' => 4]);
        DB::purge('sqlite');
        foreach (['0001_01_01_000000_create_users_table', '2026_12_02_000001_create_courses_table', '2026_12_02_000004_create_class_groups_table', '2026_12_02_000005_create_course_enrollments_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        Http::preventStrayRequests();
        Http::fake(fn () => Http::response(['status' => 'S', 'requestID' => 'TEST', 'timeStamp' => '2026-12-07 00:00:00', 'data' => []]));
    }

    private function student(string $id = 'U9001'): User
    {
        return User::create(['userId' => $id, 'name' => 'Student', 'email' => strtolower($id).'@example.test', 'password' => 'OriginalPass@123', 'role' => 'student', 'status' => 'active']);
    }

    public function test_student_can_edit_only_personal_fields(): void
    {
        $user = $this->student();
        $this->actingAs($user)->get(route('student.profile.edit'))->assertOk();
        $this->put(route('student.profile.update'), ['name' => 'New Name', 'email' => $user->email, 'phone' => '0123456789', 'role' => 'admin', 'status' => 'inactive', 'department' => 'FAKE', 'userId' => 'OTHER'])->assertRedirect(route('student.dashboard'));
        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('student', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertSame('U9001', $user->userId);
        $this->assertNull($user->department);
    }

    public function test_email_change_requires_current_password_and_unique_email(): void
    {
        $user = $this->student();
        $other = $this->student('U9002');
        $data = ['name' => 'Student', 'email' => 'new@example.test'];
        $this->actingAs($user)->put(route('student.profile.update'), $data)->assertSessionHasErrors('current_password');
        $this->put(route('student.profile.update'), $data + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->put(route('student.profile.update'), array_merge($data, ['email' => $other->email, 'current_password' => 'OriginalPass@123']))->assertSessionHasErrors('email');
        $this->put(route('student.profile.update'), $data + ['current_password' => 'OriginalPass@123'])->assertRedirect(route('student.dashboard'));
        $this->assertSame('new@example.test', $user->fresh()->email);
    }

    public function test_student_cannot_open_admin_pages(): void
    {
        $this->actingAs($this->student())->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.users.analytics'))->assertForbidden();
    }

    public function test_deactivated_account_is_signed_out_on_next_request(): void
    {
        $user = $this->student();
        $user->update(['status' => 'inactive']);
        $this->actingAs($user)->get(route('student.profile.edit'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_normalizes_email_and_restarts_failed_count_after_lock_expiry(): void
    {
        $user = $this->student();
        $user->update(['failed_login_attempts' => 5, 'locked_until' => now()->subMinute()]);
        $this->post(route('login.submit'), ['email' => ' U9001@EXAMPLE.TEST ', 'password' => 'wrong'])->assertRedirect();
        $this->assertSame(1, $user->fresh()->failed_login_attempts);
        $this->assertNull($user->fresh()->locked_until);
        $this->post(route('login.submit'), ['email' => ' U9001@EXAMPLE.TEST ', 'password' => 'OriginalPass@123'])->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_student_api_token_cannot_read_another_students_records(): void
    {
        $user = $this->student();
        $headers = ['Authorization' => 'Bearer '.InternalApiToken::generate('student', $user->userId)];
        $this->getJson('/api/users/OTHER', $headers)->assertForbidden()->assertJsonPath('status', 'F');
        $this->getJson('/api/enrollments/student/OTHER', $headers)->assertForbidden();
        $this->getJson('/api/enrollments/byClassGroup/G1', $headers)->assertForbidden();
    }

    public function test_enrollment_count_api_uses_actual_active_status(): void
    {
        $user = $this->student();
        \App\Models\Course::create(['courseId' => 'C1', 'courseCode' => 'RSD', 'courseName' => 'Software', 'faculty' => 'FOCS', 'status' => 'active']);
        \App\Models\CourseEnrollment::create(['enrollmentId' => 'CE1', 'userId' => $user->userId, 'courseId' => 'C1', 'year' => 2026, 'semester' => 2, 'status' => 'active']);
        $this->getJson('/api/enrollments/course-counts', ['Authorization' => 'Bearer '.InternalApiToken::generate('admin', 'SYSTEM')])->assertOk()->assertJsonPath('data.C1.total', 1);
    }

    public function test_password_change_requires_current_password_and_signs_out(): void
    {
        $user = $this->student();
        $other = $this->student('U9002');
        $this->actingAs($user)->get(route('student.password.edit'))->assertOk();
        $this->put(route('student.password.change'), [
            'current_password' => 'OriginalPass@123', 'password' => 'ChangedPassword@123',
            'password_confirmation' => 'ChangedPassword@123', 'userId' => $other->userId,
        ])->assertRedirect(route('login'))->assertSessionHas('success');
        $this->assertGuest();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('ChangedPassword@123', $user->fresh()->password));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('OriginalPass@123', $other->fresh()->password));
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'OriginalPass@123'])->assertSessionHas('error');
        $this->assertGuest();
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'ChangedPassword@123'])->assertRedirect(route('student.dashboard'));
    }

    public function test_invalid_password_changes_leave_password_unchanged(): void
    {
        $user = $this->student();
        $this->actingAs($user);
        foreach ([
            ['wrong', 'ChangedPassword@123', 'ChangedPassword@123', 'current_password'],
            ['OriginalPass@123', 'weak', 'weak', 'password'],
            ['OriginalPass@123', 'ChangedPassword@123', 'mismatch', 'password'],
            ['OriginalPass@123', 'OriginalPass@123', 'OriginalPass@123', 'password'],
        ] as [$current, $new, $confirmation, $field]) {
            $this->put(route('student.password.change'), ['current_password' => $current, 'password' => $new, 'password_confirmation' => $confirmation])->assertSessionHasErrors($field);
        }
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('OriginalPass@123', $user->fresh()->password));
    }

    public function test_guest_cannot_access_change_password(): void
    {
        $this->get(route('student.password.edit'))->assertRedirect(route('login'));
        $this->put(route('student.password.change'), [])->assertRedirect(route('login'));
    }

    public function test_shared_account_menu_and_profile_work_for_all_roles(): void
    {
        foreach (['admin', 'lecturer', 'student'] as $index => $role) {
            $this->flushSession();
            $user = $this->student('U91'.$index);
            $user->update(['role' => $role]);
            $this->actingAs($user)->get(route('account.profile.edit'))->assertOk()
                ->assertSee('id="account-menu"', false)
                ->assertSee(route('account.password.edit'), false)
                ->assertSee('Sign Out');
            $this->put(route('account.profile.update'), ['name' => 'Updated '.$role, 'email' => $user->email, 'phone' => '0123456789', 'role' => 'admin', 'status' => 'inactive'])
                ->assertRedirect(route($role.'.dashboard'));
            $this->assertSame('Updated '.$role, $user->fresh()->name);
            $this->assertSame($role, $user->fresh()->role);
            $this->assertSame('active', $user->fresh()->status);
            $this->get(route('account.password.edit'))->assertOk();
            $this->put(route('account.password.change'), ['current_password' => 'OriginalPass@123', 'password' => 'ChangedPassword@123', 'password_confirmation' => 'ChangedPassword@123'])
                ->assertRedirect(route('login'));
            $this->assertGuest();
            $this->assertTrue(\Illuminate\Support\Facades\Hash::check('ChangedPassword@123', $user->fresh()->password));
        }
    }

    public function test_shared_account_routes_require_login(): void
    {
        $this->get(route('account.profile.edit'))->assertRedirect(route('login'));
        $this->get(route('account.password.edit'))->assertRedirect(route('login'));
        $this->put(route('account.profile.update'), [])->assertRedirect(route('login'));
        $this->put(route('account.password.change'), [])->assertRedirect(route('login'));
    }

    public function test_login_honors_remember_me_and_rejects_inactive_accounts(): void
    {
        $user = $this->student();
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'OriginalPass@123', 'remember' => '1'])
            ->assertRedirect(route('student.dashboard'))
            ->assertCookie(auth()->guard('web')->getRecallerName());
        $this->assertNotEmpty($user->fresh()->remember_token);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $user->update(['status' => 'inactive']);
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'OriginalPass@123'])->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_five_wrong_passwords_lock_the_account_even_with_correct_password_afterward(): void
    {
        $user = $this->student();
        for ($i = 0; $i < 5; $i++) $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'wrong'])->assertRedirect();
        $this->assertSame(5, $user->fresh()->failed_login_attempts);
        $this->assertTrue($user->fresh()->locked_until->isFuture());
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'OriginalPass@123'])->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_multibyte_password_over_bcrypt_byte_limit_is_rejected(): void
    {
        $user = $this->student();
        $password = str_repeat('é', 35).'Aa1!';
        $this->actingAs($user)->put(route('account.password.change'), ['current_password' => 'OriginalPass@123', 'password' => $password, 'password_confirmation' => $password])
            ->assertSessionHasErrors('password');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('OriginalPass@123', $user->fresh()->password));
    }

    public function test_session_cookie_security_defaults(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('strict', config('session.same_site'));
        $this->assertSame(30, config('session.lifetime'));
    }
}
