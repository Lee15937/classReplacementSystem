<?php

namespace Tests\Feature;

use App\Models\Replacement;
use App\Models\ReplacementAppeal;
use App\Models\User;
use App\Notifications\ReplacementAppealNotification;
use App\Notifications\ReplacementWorkflowNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_notifications_page_shows_unread_notification_count_and_message(): void
    {
        $student = User::findOrFail('U0005');
        $student->notify(new ReplacementAppealNotification(
            ReplacementAppeal::findOrFail('RA0001'),
            'reviewed'
        ));

        $this->actingAs($student)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('1 unread notification')
            ->assertSee('notification-count', false)
            ->assertSee('Your appeal (RA0001) was pending.');
    }

    public function test_opening_notification_marks_it_read_and_redirects_to_appeals(): void
    {
        $student = User::findOrFail('U0005');
        $student->notify(new ReplacementAppealNotification(
            ReplacementAppeal::findOrFail('RA0001'),
            'reviewed'
        ));
        $notification = $student->unreadNotifications()->firstOrFail();

        $this->actingAs($student)
            ->post(route('notifications.open', $notification->id))
            ->assertRedirect(route('student.appeals.index'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_opening_an_approved_replacement_notification_takes_student_to_appeals(): void
    {
        $student = User::findOrFail('U0005');
        $student->notify(new ReplacementWorkflowNotification(
            Replacement::findOrFail('R0001'),
            'class_approved'
        ));
        $notification = $student->unreadNotifications()->firstOrFail();

        $this->actingAs($student)
            ->post(route('notifications.open', $notification->id))
            ->assertRedirect(route('student.appeals.index'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_users_cannot_open_another_users_notification(): void
    {
        $owner = User::findOrFail('U0005');
        $owner->notify(new ReplacementAppealNotification(
            ReplacementAppeal::findOrFail('RA0001'),
            'reviewed'
        ));
        $notification = $owner->unreadNotifications()->firstOrFail();

        $this->actingAs(User::findOrFail('U0006'))
            ->post(route('notifications.open', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_mark_all_read_only_updates_the_authenticated_users_notifications(): void
    {
        $student = User::findOrFail('U0005');
        $student->notify(new ReplacementAppealNotification(
            ReplacementAppeal::findOrFail('RA0001'),
            'reviewed'
        ));
        $notification = $student->unreadNotifications()->firstOrFail();
        $otherUser = User::findOrFail('U0006');
        $otherUser->notify(new ReplacementAppealNotification(
            ReplacementAppeal::findOrFail('RA0001'),
            'reviewed'
        ));
        $otherNotification = $otherUser->unreadNotifications()->firstOrFail();

        $this->actingAs($student)
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }
}
