<?php

/**
 * Observer for appeal auditing, headcount refreshes, and workflow notifications.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Observers;

use App\Models\Replacement;
use App\Models\ReplacementAppeal;
use App\Models\ReplacementAppealAudit;
use App\Models\User;
use App\Notifications\ReplacementAppealNotification;
use App\Services\ReplacementModule\ReplacementRosterService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ReplacementAppealObserver
{
    public function __construct(private readonly ReplacementRosterService $rosterService) {}

    public function created(ReplacementAppeal $appeal): void
    {
        ReplacementAppealAudit::create([
            'appealId' => $appeal->appealId,
            'actorId' => Auth::id(),
            'event' => 'submitted',
            'oldStatus' => null,
            'newStatus' => $appeal->status,
            'created_at' => now(),
        ]);

        User::query()->where('role', 'admin')->each(function (User $admin) use ($appeal): void {
            $admin->notify(new ReplacementAppealNotification($appeal, 'submitted'));
        });

        Log::info('Replacement appeal submitted.', ['appealId' => $appeal->appealId]);
    }

    public function updated(ReplacementAppeal $appeal): void
    {
        if (! $appeal->wasChanged('status')) {
            return;
        }

        ReplacementAppealAudit::create([
            'appealId' => $appeal->appealId,
            'actorId' => Auth::id(),
            'event' => 'reviewed',
            'oldStatus' => $appeal->getOriginal('status'),
            'newStatus' => $appeal->status,
            'created_at' => now(),
        ]);

        $replacement = Replacement::query()
            ->with('timetable.classGroup')
            ->lockForUpdate()
            ->find($appeal->replacementId);
        if ($replacement) {
            $this->rosterService->sync($replacement);
        }

        $appeal->student?->notify(new ReplacementAppealNotification($appeal, 'reviewed'));

        Log::info('Replacement appeal reviewed.', [
            'appealId' => $appeal->appealId,
            'status' => $appeal->status,
        ]);
    }
}
