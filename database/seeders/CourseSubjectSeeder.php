<?php
/**
 * Seeder: Course-Subject Curriculum Mappings
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseSubjectSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('course_subjects')->insert([
            ['courseSubjectId' => 'CS0001', 'courseId' => 'C0001', 'subjectId' => 'S0001', 'created_at' => $now, 'updated_at' => $now],
            ['courseSubjectId' => 'CS0002', 'courseId' => 'C0001', 'subjectId' => 'S0002', 'created_at' => $now, 'updated_at' => $now],
            ['courseSubjectId' => 'CS0003', 'courseId' => 'C0001', 'subjectId' => 'S0003', 'created_at' => $now, 'updated_at' => $now],
            ['courseSubjectId' => 'CS0004', 'courseId' => 'C0001', 'subjectId' => 'S0006', 'created_at' => $now, 'updated_at' => $now],
            ['courseSubjectId' => 'CS0005', 'courseId' => 'C0002', 'subjectId' => 'S0001', 'created_at' => $now, 'updated_at' => $now],
            ['courseSubjectId' => 'CS0006', 'courseId' => 'C0002', 'subjectId' => 'S0004', 'created_at' => $now, 'updated_at' => $now],
            ['courseSubjectId' => 'CS0007', 'courseId' => 'C0003', 'subjectId' => 'S0002', 'created_at' => $now, 'updated_at' => $now],
            ['courseSubjectId' => 'CS0008', 'courseId' => 'C0003', 'subjectId' => 'S0005', 'created_at' => $now, 'updated_at' => $now],
            ['courseSubjectId' => 'CS0009', 'courseId' => 'C0004', 'subjectId' => 'S0004', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
