<?php
/**
 * Seeder: Student Course Enrollments with ClassGroup Assignment
 *
 * Explicitly maps each student to both their academic Course AND ClassGroup
 * (addresses Practical Tutor Review Point #1).
 *
 * @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
 * @coauthor Ko Soon Lee (25WMR12907) - Seed data for cross-module API consumption
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseEnrollmentSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('course_enrollments')->insert([
            [
                'enrollmentId' => 'CE0001',
                'userId' => 'U0005',
                'courseId' => 'C0001',
                'classGroupId' => 'CG0001',
                'year' => 2026,
                'semester' => 2,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'enrollmentId' => 'CE0002',
                'userId' => 'U0006',
                'courseId' => 'C0001',
                'classGroupId' => 'CG0001',
                'year' => 2026,
                'semester' => 2,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'enrollmentId' => 'CE0003',
                'userId' => 'U0007',
                'courseId' => 'C0001',
                'classGroupId' => 'CG0001',
                'year' => 2026,
                'semester' => 2,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'enrollmentId' => 'CE0004',
                'userId' => 'U0008',
                'courseId' => 'C0002',
                'classGroupId' => 'CG0003',
                'year' => 2026,
                'semester' => 2,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'enrollmentId' => 'CE0005',
                'userId' => 'U0009',
                'courseId' => 'C0003',
                'classGroupId' => 'CG0004',
                'year' => 2026,
                'semester' => 2,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
