<?php
/**
 * Seeder: TAR UMT Academic Courses
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('courses')->insert([
            [
                'courseId' => 'C0001',
                'courseCode' => 'RSD',
                'courseName' => 'Bachelor of Information Technology (Honours) in Software Systems Development',
                'faculty' => 'Faculty of Computing and Information Technology (FOCS)',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'courseId' => 'C0002',
                'courseCode' => 'RIS',
                'courseName' => 'Bachelor of Information Systems (Honours) in Enterprise Information Systems',
                'faculty' => 'Faculty of Computing and Information Technology (FOCS)',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'courseId' => 'C0003',
                'courseCode' => 'RSW',
                'courseName' => 'Bachelor of Software Engineering (Honours)',
                'faculty' => 'Faculty of Computing and Information Technology (FOCS)',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'courseId' => 'C0004',
                'courseCode' => 'RDS',
                'courseName' => 'Bachelor of Computer Science (Honours) in Data Science',
                'faculty' => 'Faculty of Computing and Information Technology (FOCS)',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'courseId' => 'C0005',
                'courseCode' => 'RAC',
                'courseName' => 'Bachelor of Accounting (Honours)',
                'faculty' => 'Faculty of Accountancy, Finance and Business (FAFB)',
                'status' => 'inactive',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
