<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Http\Controllers\UserModule;

use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $email = $this->email($request);
        $request->validate(['email' => ['required', 'string', 'email', 'max:150']]);
        try {
            Password::sendResetLink(['email' => $email, 'status' => 'active']);
        } catch (Throwable $exception) {
            // Log the failure without exposing email addresses or reset tokens.
            logger()->warning('Password reset delivery failed.', ['type' => get_class($exception)]);
        }
        // Identical feedback for unknown, inactive and throttled accounts.
        return back()->with('status', 'If this email belongs to an active account, a password reset link will be sent. Please check your inbox.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => is_string($request->query('email')) ? $request->query('email') : '']);
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->email($request);
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:72', new \App\Rules\MaxPasswordBytes(), 'confirmed', PasswordRule::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        $data['status'] = 'active';
        $result = Password::reset($data, function (User $user, string $password) {
            // User's hashed cast hashes the new password; rotate remembered-login token.
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();
            event(new PasswordReset($user));
        });
        if ($result !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'This reset link is invalid or has expired. Request a new link.'])->withInput($request->only('email'));
        }
        return redirect()->route('login')->with('success', 'Your password has been reset. Sign in with your new password.');
    }

    private function email(Request $request): mixed
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $email = strtolower(trim($email));
            $request->merge(['email' => $email]);
        }
        return $email;
    }
}
