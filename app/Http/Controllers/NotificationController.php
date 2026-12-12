<?php

/**
 * In-app workflow notifications inbox and mark-as-read handler.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        return view('notifications.index', [
            'notifications' => $user->notifications()->paginate(15),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function open(string $notificationId): RedirectResponse
    {
        $user = Auth::user();
        $notification = $user->notifications()->findOrFail($notificationId);
        $notification->markAsRead();

        if (isset($notification->data['appealId'])) {
            if ($user->role === 'admin') {
                return redirect()->route('admin.appeals.show', $notification->data['appealId']);
            }

            if ($user->role === 'student') {
                return redirect()->route('student.appeals.index');
            }
        }

        if (isset($notification->data['replacementId'])) {
            return match ($user->role) {
                'admin' => redirect()->route('admin.replacements.index'),
                'lecturer' => redirect()->route('lecturer.replacements.create'),
                'student' => redirect()->route('student.appeals.index'),
                default => redirect()->route('notifications.index'),
            };
        }

        if (isset($notification->data['replacementId'])) {
            return match ($user->role) {
                'admin' => redirect()->route('admin.replacements.index'),
                'lecturer' => redirect()->route('lecturer.replacements.create'),
                'student' => redirect()->route('student.appeals.index'),
                default => redirect()->route('notifications.index'),
            };
        }

        return redirect()->route('notifications.index');
    }

    public function markAllRead(): RedirectResponse
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('notifications.index');
    }
}
