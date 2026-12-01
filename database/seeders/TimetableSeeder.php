<?php
/**
 * Seeder: Weekly Timetable Slots
 *
 * @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
 * @coauthor Ko Soon Lee (25WMR12907) - Seed data for cross-module API consumption
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TimetableSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('timetables')->insert([
            [
                'timetableId' => 'T0001',
                'courseSubjectId' => 'CS0001',
                'classGroupId' => 'CG0001',
                'lecturerId' => 'U0002',
                'venueId' => 'V0001',
                'dayOfWeek' => 'Monday',
                'startTime' => '09:00:00',
                'endTime' => '11:00:00',
                'sessionType' => 'Lecture',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'timetableId' => 'T0002',
                'courseSubjectId' => 'CS0001',
                'classGroupId' => 'CG0001',
                'lecturerId' => 'U0002',
                'venueId' => 'V0002',
                'dayOfWeek' => 'Wednesday',
                'startTime' => '14:00:00',
                'endTime' => '16:00:00',
                'sessionType' => 'Practical',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'timetableId' => 'T0003',
                'courseSubjectId' => 'CS0002',
                'classGroupId' => 'CG0001',
                'lecturerId' => 'U0003',
                'venueId' => 'V0003',
                'dayOfWeek' => 'Tuesday',
                'startTime' => '10:00:00',
                'endTime' => '12:00:00',
                'sessionType' => 'Tutorial',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'timetableId' => 'T0004',
                'courseSubjectId' => 'CS0005',
                'classGroupId' => 'CG0003',
                'lecturerId' => 'U0002',
                'venueId' => 'V0002',
                'dayOfWeek' => 'Thursday',
                'startTime' => '09:00:00',
                'endTime' => '11:00:00',
                'sessionType' => 'Practical',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'timetableId' => 'T0005',
                'courseSubjectId' => 'CS0007',
                'classGroupId' => 'CG0004',
                'lecturerId' => 'U0004',
                'venueId' => 'V0001',
                'dayOfWeek' => 'Friday',
                'startTime' => '11:00:00',
                'endTime' => '13:00:00',
                'sessionType' => 'Lecture',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
