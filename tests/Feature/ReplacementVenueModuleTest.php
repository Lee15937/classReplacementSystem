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
use App\Models\VenueAllocation;
use App\Notifications\ReplacementAppealNotification;
use App\Notifications\ReplacementWorkflowNotification;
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

    public function test_student_appeal_api_enforces_ownership_and_allows_scoped_module_reads(): void
    {
        $this->withToken(InternalApiToken::generate('student', 'U0006'))
            ->getJson('/api/appeals/byStudent/U0005')
            ->assertForbidden();

        $this->withToken(InternalApiToken::generate('student', 'U0005'))
            ->getJson('/api/appeals/byStudent/U0005')
            ->assertOk()
            ->assertJsonPath('status', 'S')
            ->assertJsonMissingPath('data.0.evidencePath');

        $this->withToken(InternalApiToken::generate('module4', 'SYSTEM'))
            ->getJson('/api/appeals/byStudent/U0005')
            ->assertOk()
            ->assertJsonPath('data.0.appealStatus', 'pending')
            ->assertJsonMissingPath('data.0.evidencePath')
            ->assertJsonMissingPath('data.0.reason')
            ->assertJsonMissingPath('data.0.adminRemarks');

        $this->withToken(InternalApiToken::generate('admin', 'U0001'))
            ->getJson('/api/appeals/byStudent/U0005')
            ->assertOk();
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
            '*/venues/allocate' => Http::response([
                'status' => 'S',
                'requestID' => 'TEST-VENUE',
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [
                    'replacementId' => 'R0002',
                    'venueId' => 'V0001',
                    'status' => 'locked',
                ],
            ], 201),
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

        foreach (User::query()->where('role', 'admin')->get() as $admin) {
            $notification = $admin->notifications()
                ->where('type', ReplacementWorkflowNotification::class)
                ->firstOrFail();
            $this->assertSame($replacement->replacementId, $notification->data['replacementId']);
            $this->assertSame('submitted', $notification->data['event']);
        }

        $this->actingAs(User::findOrFail('U0001'))
            ->put("/admin/replacements/{$replacement->replacementId}/decision", [
                'status' => 'approved',
                'cancellationVerified' => '1',
            ])
            ->assertRedirect('/admin/replacements');

        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/venues/allocate')
            && $request->method() === 'POST'
            && $request['replacementId'] === $replacement->replacementId
            && $request['venueId'] === 'V0001');
        $this->assertDatabaseHas('replacements', [
            'replacementId' => $replacement->replacementId,
            'status' => 'approved',
        ]);
        $this->assertSame(
            3,
            ReplacementRoster::query()->where('replacementId', $replacement->replacementId)->count()
        );

        $lecturerNotification = User::findOrFail('U0002')
            ->notifications()
            ->where('type', ReplacementWorkflowNotification::class)
            ->firstOrFail();
        $this->assertSame('approved', $lecturerNotification->data['event']);

        $studentIds = CourseEnrollment::query()
            ->where('classGroupId', $replacement->timetable->classGroupId)
            ->where('status', 'active')
            ->pluck('userId');
        foreach ($studentIds as $studentId) {
            $studentNotification = User::findOrFail($studentId)
                ->notifications()
                ->where('type', ReplacementWorkflowNotification::class)
                ->firstOrFail();
            $this->assertSame('class_approved', $studentNotification->data['event']);
            $this->assertStringContainsString('submit an appeal', $studentNotification->data['message']);
        }
    }

    public function test_rejected_replacement_notifies_the_requesting_lecturer(): void
    {
        $replacement = Replacement::findOrFail('R0001');
        $replacement->update(['status' => 'pending']);

        $this->actingAs(User::findOrFail('U0001'))
            ->put("/admin/replacements/{$replacement->replacementId}/decision", ['status' => 'rejected'])
            ->assertRedirect('/admin/replacements');

        $notification = $replacement->requester->notifications()
            ->where('type', ReplacementWorkflowNotification::class)
            ->firstOrFail();

        $this->assertSame('rejected', $notification->data['event']);
        $this->assertSame($replacement->replacementId, $notification->data['replacementId']);
    }

    public function test_admin_cannot_approve_replacement_without_confirming_class_cancellation(): void
    {
        $replacement = Replacement::findOrFail('R0001');
        $replacement->update(['status' => 'pending']);

        $this->actingAs(User::findOrFail('U0001'))
            ->from('/admin/replacements')
            ->put("/admin/replacements/{$replacement->replacementId}/decision", ['status' => 'approved'])
            ->assertSessionHasErrors('cancellationVerified');

        $this->assertDatabaseHas('replacements', [
            'replacementId' => $replacement->replacementId,
            'status' => 'pending',
        ]);
    }

    public function test_failed_venue_api_allocation_keeps_replacement_pending(): void
    {
        Http::fake([
            '*/venues/allocate' => Http::response([
                'status' => 'F',
                'requestID' => 'TEST-VENUE-FAIL',
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'message' => 'Venue is unavailable.',
                'data' => null,
            ], 409),
        ]);
        $replacement = Replacement::findOrFail('R0001');
        $replacement->update(['status' => 'pending']);
        VenueAllocation::query()->where('replacementId', $replacement->replacementId)->delete();

        $this->actingAs(User::findOrFail('U0001'))
            ->from('/admin/replacements')
            ->put("/admin/replacements/{$replacement->replacementId}/decision", [
                'status' => 'approved',
                'cancellationVerified' => '1',
            ])
            ->assertSessionHasErrors('venueId');

        $this->assertDatabaseHas('replacements', [
            'replacementId' => $replacement->replacementId,
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('venue_allocations', [
            'replacementId' => $replacement->replacementId,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $replacement->requestedBy,
            'type' => ReplacementWorkflowNotification::class,
        ]);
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

    public function test_venue_api_verifies_replacement_details_through_module_five(): void
    {
        $replacement = Replacement::findOrFail('R0001');
        Http::fake([
            '*/replacements/R0001*' => Http::response([
                'status' => 'S',
                'requestID' => 'TEST-REPLACEMENT',
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => $replacement->toArray(),
            ]),
        ]);
        $token = InternalApiToken::generate('admin', 'U0001');

        $this->withToken($token)
            ->postJson('/api/venues/allocate', [
                'replacementId' => $replacement->replacementId,
                'venueId' => 'V0002',
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'S');

        Http::assertSent(function ($request): bool {
            $authorization = $request->header('Authorization');
            $token = is_array($authorization) ? ($authorization[0] ?? '') : (string) $authorization;
            $claims = InternalApiToken::verify(substr($token, 7));

            return str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), '/replacements/R0001')
                && $request->method() === 'GET'
                && ($claims['role'] ?? null) === 'module4';
        });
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
