<?php
/**
 * Seeder: TAR UMT Subjects
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('subjects')->insert([
            [
                'subjectId' => 'S0001',
                'subjectCode' => 'BMIT3173',
                'subjectName' => 'Integrative Programming',
                'creditHours' => 3,
                'category' => 'Core',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'subjectId' => 'S0002',
                'subjectCode' => 'BMSE3343',
                'subjectName' => 'Agile Software Development',
                'creditHours' => 3,
                'category' => 'Core',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'subjectId' => 'S0003',
                'subjectCode' => 'BACS2023',
                'subjectName' => 'Object-Oriented Programming',
                'creditHours' => 3,
                'category' => 'Core',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'subjectId' => 'S0004',
                'subjectCode' => 'BAIT3003',
                'subjectName' => 'Data Warehousing and Distributed Database Systems',
                'creditHours' => 3,
                'category' => 'Elective',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'subjectId' => 'S0005',
                'subjectCode' => 'BACS2063',
                'subjectName' => 'Data Structures and Algorithms',
                'creditHours' => 3,
                'category' => 'Core',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'subjectId' => 'S0006',
                'subjectCode' => 'MPU3193',
                'subjectName' => 'Philosophy and Current Issues',
                'creditHours' => 3,
                'category' => 'General',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
