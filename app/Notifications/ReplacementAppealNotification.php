<?php

/**
 * Database notification for replacement appeal updates.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Notifications;

use App\Models\ReplacementAppeal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReplacementAppealNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly ReplacementAppeal $appeal,
        private readonly string $event
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'appealId' => $this->appeal->appealId,
            'replacementId' => $this->appeal->replacementId,
            'event' => $this->event,
            'status' => $this->appeal->status,
            'message' => $this->event === 'submitted'
                ? "A new appeal ({$this->appeal->appealId}) is awaiting review."
                : "Your appeal ({$this->appeal->appealId}) was {$this->appeal->status}.",
        ];
    }
}
