<?php
/**
 * Controller: LoginController (Session Authentication and Account Lockout)
 *
 * Provides working session-based authentication (with session regeneration on login
 * and failed-attempt lockout basics) so all team modules can run behind auth + RBAC.
 *
 * @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
 * @coauthor Ko Soon Lee (25WMR12907) - Starter login scaffolding for module testing
 */

namespace App\Http\Controllers\UserModule;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        $demoEmails = [
            'admin' => 'admin@tarumt.edu.my',
            'lecturer' => 'tanml@tarumt.edu.my',
            'student' => 'kosl-wm23@student.tarumt.edu.my',
        ];

        try {
            $users = User::whereIn('userId', ['U0001', 'U0002', 'U0005'])
                ->pluck('email', 'userId');

            if ($users->has('U0001')) {
                $demoEmails['admin'] = $users->get('U0001');
            }
            if ($users->has('U0002')) {
                $demoEmails['lecturer'] = $users->get('U0002');
            }
            if ($users->has('U0005')) {
                $demoEmails['student'] = $users->get('U0005');
            }
        } catch (\Throwable $e) {
            // Fall back to default seeded demo emails if database is temporarily unavailable.
        }

        return view('auth.login', [
            'demoEmails' => $demoEmails,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user && $user->locked_until && now()->greaterThanOrEqualTo($user->locked_until)) {
            $user->update(['failed_login_attempts' => 0, 'locked_until' => null]);
        }

        if ($user && $user->locked_until && now()->lessThan($user->locked_until)) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Account is temporarily locked due to repeated failed login attempts. Please try again later.');
        }

        if ($user && $user->status !== 'active') {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'This account is inactive. Please contact the TAR UMT Academic Office.');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // Security Defense: Regenerate session ID to prevent Session Fixation
            $request->session()->regenerate();

            if ($user) {
                $user->update([
                    'failed_login_attempts' => 0,
                    'locked_until' => null,
                ]);
            }

            $role = Auth::user()->role;

            return match ($role) {
                'admin' => redirect()->intended(route('admin.dashboard')),
                'lecturer' => redirect()->intended(route('lecturer.dashboard')),
                default => redirect()->intended(route('student.dashboard')),
            };
        }

        if ($user) {
            $attempts = $user->failed_login_attempts + 1;
            $updates = ['failed_login_attempts' => $attempts];
            if ($attempts >= 5) {
                $updates['locked_until'] = now()->addMinutes(15);
            }
            $user->update($updates);
        }

        // Generic error message so login response does not disclose which credential failed
        return back()
            ->withInput($request->only('email'))
            ->with('error', 'Invalid email or password.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out safely.');
    }
}
