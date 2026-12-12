<?php

/**
 * Database notification for class replacement request workflow events.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Notifications;

use App\Models\Replacement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReplacementWorkflowNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Replacement $replacement,
        private readonly string $event
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $message = match ($this->event) {
            'submitted' => sprintf(
                'A new replacement request (%s) from %s is awaiting review.',
                $this->replacement->replacementId,
                $this->replacement->requester?->name ?? 'a lecturer'
            ),
            'approved' => "Your replacement request ({$this->replacement->replacementId}) has been approved.",
            'rejected' => "Your replacement request ({$this->replacement->replacementId}) has been rejected.",
            'class_approved' => sprintf(
                'Replacement class %s on %s from %s to %s was approved. Check your timetable and submit an appeal if you have an eligible issue.',
                $this->replacement->replacementId,
                $this->replacement->replacementDate,
                substr($this->replacement->startTime, 0, 5),
                substr($this->replacement->endTime, 0, 5)
            ),
            default => throw new \InvalidArgumentException("Unsupported replacement notification event: {$this->event}"),
        };

        return [
            'replacementId' => $this->replacement->replacementId,
            'event' => $this->event,
            'status' => $this->replacement->status,
            'message' => $message,
        ];
    }
}
