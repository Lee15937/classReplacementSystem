<?php

/**
 * Feature coverage for replacement and venue approval workflows.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace Tests\Feature;

use App\Models\CourseEnrollment;
use App\Models\Replacement;
use App\Models\ReplacementAppeal;
use App\Models\ReplacementRoster;
use App\Models\User;
use App\Notifications\ReplacementAppealNotification;
use App\Support\InternalApiToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReplacementVenueModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_appeal_decision_is_audited_notified_and_updates_headcount(): void
    {
        $replacement = Replacement::findOrFail('R0001');
        $enrollmentCount = CourseEnrollment::query()
            ->where('classGroupId', $replacement->timetable->classGroupId)
            ->where('status', 'active')
            ->count();

        $response = $this->actingAs(User::findOrFail('U0001'))
            ->put('/admin/appeals/RA0001', [
                'status' => 'approved',
                'adminRemarks' => '<script>alert(1)</script> Approved with evidence.',
            ]);

        $response->assertRedirect('/admin/appeals/RA0001');
        $this->assertDatabaseHas('replacement_appeals', [
            'appealId' => 'RA0001',
            'status' => 'approved',
            'adminRemarks' => 'alert(1) Approved with evidence.',
            'reviewedBy' => 'U0001',
        ]);
        $this->assertDatabaseHas('replacement_appeal_audits', [
            'appealId' => 'RA0001',
            'actorId' => 'U0001',
            'event' => 'reviewed',
            'oldStatus' => 'pending',
            'newStatus' => 'approved',
        ]);
        $this->assertDatabaseHas('replacements', [
            'replacementId' => 'R0001',
            'headcount' => max(0, $enrollmentCount - 1),
        ]);
        $this->assertDatabaseHas('replacement_rosters', [
            'replacementId' => 'R0001',
            'studentId' => 'U0005',
            'appealId' => 'RA0001',
            'status' => 'excused',
        ]);
        $this->assertDatabaseHas('replacement_rosters', [
            'replacementId' => 'R0001',
            'studentId' => 'U0006',
            'status' => 'assigned',
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => 'U0005',
            'type' => ReplacementAppealNotification::class,
        ]);
    }

    public function test_lecturer_can_request_and_admin_can_reserve_a_conflict_free_room(): void
    {
        Http::fake([
            '*/timetables/T0001*' => Http::response([
                'status' => 'S',
                'requestID' => 'TEST-TIMETABLE',
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [
                    'timetableId' => 'T0001',
                    'lecturerId' => 'U0002',
                    'dayOfWeek' => 'Monday',
                ],
            ]),
        ]);

        $replacementDate = Carbon::today()->next('Monday')->addWeek()->toDateString();
        $response = $this->actingAs(User::findOrFail('U0002'))
            ->post('/lecturer/replacements', [
                'timetableId' => 'T0001',
                'originalDate' => Carbon::today()->previous('Monday')->toDateString(),
                'replacementDate' => $replacementDate,
                'startTime' => '12:00',
                'endTime' => '13:00',
                'requestedVenueId' => 'V0001',
                'reason' => 'Replacement class due to campus closure.',
            ]);

        $response->assertRedirect('/lecturer/replacements/create');
        $replacement = Replacement::query()
            ->where('requestedBy', 'U0002')
            ->where('requestedVenueId', 'V0001')
            ->whereDate('replacementDate', $replacementDate)
            ->firstOrFail();
        $this->assertSame('pending', $replacement->status);

        $this->actingAs(User::findOrFail('U0001'))
            ->put("/admin/replacements/{$replacement->replacementId}/decision", ['status' => 'approved'])
            ->assertRedirect('/admin/replacements');

        $this->assertDatabaseHas('venue_allocations', [
            'replacementId' => $replacement->replacementId,
            'venueId' => 'V0001',
            'allocationDate' => $replacementDate,
            'status' => 'locked',
        ]);
        $this->assertDatabaseHas('replacements', [
            'replacementId' => $replacement->replacementId,
            'status' => 'approved',
        ]);
        $this->assertSame(
            3,
            ReplacementRoster::query()->where('replacementId', $replacement->replacementId)->count()
        );
    }

    public function test_venue_availability_api_excludes_recurring_timetable_conflicts(): void
    {
        $date = Carbon::today()->next('Monday')->toDateString();
        $token = InternalApiToken::generate('admin', 'U0001');

        $response = $this->withToken($token)->getJson(
            "/api/venues/available-slots?date={$date}&startTime=09:30&endTime=10:30"
        );

        $response->assertOk()->assertJson(['status' => 'S']);
        $this->assertNotContains(
            'V0001',
            collect($response->json('data'))->pluck('venueId')->all()
        );
    }

    public function test_replacement_appeal_and_venue_pages_render_for_their_roles(): void
    {
        $admin = User::findOrFail('U0001');
        foreach ([
            '/admin/appeals',
            '/admin/appeals/RA0001',
            '/admin/replacements',
            '/admin/venues',
        ] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }

        $this->actingAs(User::findOrFail('U0002'))
            ->get('/lecturer/replacements/create')
            ->assertOk();
        $this->actingAs(User::findOrFail('U0006'))
            ->get('/student/appeals')
            ->assertOk();
    }

    public function test_medical_evidence_is_required_and_only_downloadable_by_admins(): void
    {
        Storage::fake('local');

        $this->actingAs(User::findOrFail('U0006'))
            ->from('/student/replacements/R0001/appeal')
            ->post('/student/replacements/R0001/appeal', [
                'appealType' => 'medical',
                'reason' => '<script>alert(1)</script> Medical reason supported by attached documentation.',
            ])
            ->assertSessionHasErrors('evidence');
        $this->assertDatabaseMissing('replacement_appeals', [
            'replacementId' => 'R0001',
            'studentId' => 'U0006',
        ]);

        $this->actingAs(User::findOrFail('U0006'))
            ->post('/student/replacements/R0001/appeal', [
                'appealType' => 'medical',
                'reason' => '<script>alert(1)</script> Medical reason supported by attached documentation.',
                'evidence' => UploadedFile::fake()->create('payload.php', 20, 'application/x-php'),
            ])
            ->assertSessionHasErrors('evidence');

        $this->actingAs(User::findOrFail('U0006'))
            ->post('/student/replacements/R0001/appeal', [
                'appealType' => 'medical',
                'reason' => '<script>alert(1)</script> Medical reason supported by attached documentation.',
                'evidence' => UploadedFile::fake()->create('proof.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect('/student/appeals');

        $appeal = ReplacementAppeal::query()
            ->where('replacementId', 'R0001')
            ->where('studentId', 'U0006')
            ->firstOrFail();
        $this->assertNotNull($appeal->evidencePath);
        $this->assertSame(
            'alert(1) Medical reason supported by attached documentation.',
            $appeal->reason
        );
        Storage::disk('local')->assertExists($appeal->evidencePath);

        $this->actingAs(User::findOrFail('U0006'))
            ->get("/admin/appeals/{$appeal->appealId}/evidence")
            ->assertForbidden();
        $this->actingAs(User::findOrFail('U0001'))
            ->get("/admin/appeals/{$appeal->appealId}/evidence")
            ->assertOk();
    }

    public function test_rejected_appeal_keeps_student_assigned_to_replacement_roster(): void
    {
        ReplacementAppeal::create([
            'appealId' => 'RA0002',
            'replacementId' => 'R0001',
            'studentId' => 'U0006',
            'reason' => 'A valid timetable clash appeal.',
            'appealType' => 'clash',
            'status' => 'pending',
        ]);

        $this->actingAs(User::findOrFail('U0001'))
            ->put('/admin/appeals/RA0002', ['status' => 'rejected'])
            ->assertRedirect('/admin/appeals/RA0002');

        $this->assertDatabaseHas('replacement_rosters', [
            'replacementId' => 'R0001',
            'studentId' => 'U0006',
            'appealId' => null,
            'status' => 'assigned',
        ]);
        $this->assertDatabaseHas('replacements', [
            'replacementId' => 'R0001',
            'headcount' => 3,
        ]);
    }
}
