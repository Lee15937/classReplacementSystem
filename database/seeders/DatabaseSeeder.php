<?php
/**
 * Master Database Seeder for TAR UMT Class Replacement Management System
 *
 * @author Ko Soon Lee (25WMR12907)
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CourseSeeder::class,
            SubjectSeeder::class,
            CourseSubjectSeeder::class,
            ClassGroupSeeder::class,
            CourseEnrollmentSeeder::class,
            VenueSeeder::class,
            TimetableSeeder::class,
            ReplacementSeeder::class,
        ]);
    }
}
