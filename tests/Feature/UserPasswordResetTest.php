<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class UserPasswordResetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array', 'hashing.bcrypt.rounds' => 4]);
        DB::purge('sqlite');
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        Notification::fake();
    }

    private function account(string $status = 'active'): User
    {
        return User::create(['userId' => 'U9001', 'name' => 'Reset Test', 'email' => 'reset@example.test', 'password' => 'OriginalPass@123', 'role' => 'student', 'status' => $status]);
    }

    public function test_reset_link_changes_password_once_and_clears_lockout(): void
    {
        $user = $this->account();
        $user->update(['failed_login_attempts' => 5, 'locked_until' => now()->addMinutes(15)]);
        $this->post(route('password.email'), ['email' => ' RESET@example.test '])->assertSessionHas('status');
        $token = '';
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) { $token = $notification->token; return true; });
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'ReplacementPass@123', 'password_confirmation' => 'ReplacementPass@123'];
        $this->post(route('password.update'), $data)->assertRedirect(route('login'))->assertSessionHas('success');
        $user->refresh();
        $this->assertTrue(Hash::check($data['password'], $user->password));
        $this->assertSame(0, $user->failed_login_attempts);
        $this->assertNull($user->locked_until);
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
        $this->post(route('password.update'), $data)->assertSessionHasErrors('email');
    }

    public function test_expired_token_does_not_change_password(): void
    {
        $user = $this->account();
        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'ReplacementPass@123', 'password_confirmation' => 'ReplacementPass@123'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('OriginalPass@123', $user->fresh()->password));
        $this->travelBack();
    }

    public function test_unknown_and_inactive_accounts_receive_same_confirmation_without_mail(): void
    {
        $user = $this->account('inactive');
        $unknown = $this->post(route('password.email'), ['email' => 'missing@example.test']);
        $unknown->assertSessionHas('status');
        $message = session('status');
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status', $message);
        Notification::assertNothingSent();
    }

    public function test_weak_password_and_mismatched_confirmation_are_rejected(): void
    {
        $user = $this->account();
        $token = Password::createToken($user);
        foreach ([['weak', 'weak'], ['ReplacementPass@123', 'different']] as [$password, $confirmation]) {
            $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => $password, 'password_confirmation' => $confirmation])->assertSessionHasErrors('password');
        }
        $this->assertTrue(Hash::check('OriginalPass@123', $user->fresh()->password));
    }

    public function test_request_form_renders_and_reset_requests_are_rate_limited(): void
    {
        $this->get(route('password.request'))->assertOk();
        for ($i = 0; $i < 5; $i++) $this->post(route('password.email'), ['email' => 'missing@example.test'])->assertRedirect();
        $this->post(route('password.email'), ['email' => 'missing@example.test'])->assertStatus(429);
    }
}
