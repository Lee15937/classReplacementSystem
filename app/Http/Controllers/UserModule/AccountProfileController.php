<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Http\Controllers\UserModule;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\View\View;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AccountProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile-edit', ['user' => $request->user()]);
    }

    public function passwordForm(): View
    {
        return view('account.change-password');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', 'max:72', new \App\Rules\MaxPasswordBytes(), 'confirmed', 'different:current_password', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        $request->user()->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Your password has been changed. Please sign in with your new password.');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        foreach (['name', 'email'] as $field) {
            if (is_string($request->input($field))) $request->merge([$field => trim($request->input($field))]);
        }
        if (is_string($request->input('email'))) $request->merge(['email' => strtolower($request->input('email'))]);
        $emailChanged = $request->input('email') !== $user->email;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:30'],
            'current_password' => $emailChanged ? ['required', 'string', 'current_password:web'] : ['nullable', 'string'],
        ]);
        // Academic assignments, role, status and password cannot be changed here.
        unset($data['current_password']);
        if ($emailChanged) $data['email_verified_at'] = null;
        try {
            $user->forceFill($data)->save();
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => 'This email address is already registered.']);
        }
        return redirect()->route($user->role . '.dashboard')->with('success', 'Your profile has been updated.');
    }
}
