<?php
/**
 * Seeder: Sample Replacements, Venue Allocations, and Replacement Appeals
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 * @coauthor Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 * @coauthor Ko Soon Lee (25WMR12907) - Seed data for integration testing
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReplacementSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('replacements')->insert([
            [
                'replacementId' => 'R0001',
                'timetableId' => 'T0001',
                'requestedBy' => 'U0002',
                'originalDate' => '2026-12-07',
                'replacementDate' => '2026-12-11',
                'startTime' => '14:00:00',
                'endTime' => '16:00:00',
                'reason' => 'Public holiday class replacement for BMIT3173 Lecture',
                'status' => 'approved',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('venue_allocations')->insert([
            [
                'allocationId' => 'VA0001',
                'replacementId' => 'R0001',
                'venueId' => 'V0002',
                'allocationDate' => '2026-12-11',
                'startTime' => '14:00:00',
                'endTime' => '16:00:00',
                'addons' => json_encode(['ProjectorAddon', 'LabSoftwareAddon']),
                'status' => 'locked',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('replacement_appeals')->insert([
            [
                'appealId' => 'RA0001',
                'replacementId' => 'R0001',
                'studentId' => 'U0005',
                'reason' => 'Clashes with elective consultation session on Friday afternoon.',
                'evidencePath' => null,
                'status' => 'pending',
                'adminRemarks' => null,
                'reviewedBy' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
