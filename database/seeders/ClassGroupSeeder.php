<?php
/**
 * Seeder: TAR UMT Class Groups
 *
 * @author Choi Kah Wai (25WMR09822) - Class Group & Timetable Scheduling Module
 * @coauthor Ko Soon Lee (25WMR12907) - Seed data for integration testing
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClassGroupSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('class_groups')->insert([
            [
                'classGroupId' => 'CG0001',
                'groupCode' => 'RSD3S2G5',
                'courseId' => 'C0001',
                'year' => 2026,
                'semester' => 2,
                'capacity' => 30,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'classGroupId' => 'CG0002',
                'groupCode' => 'RSD3S2G1',
                'courseId' => 'C0001',
                'year' => 2026,
                'semester' => 2,
                'capacity' => 30,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'classGroupId' => 'CG0003',
                'groupCode' => 'RIS3S2G2',
                'courseId' => 'C0002',
                'year' => 2026,
                'semester' => 2,
                'capacity' => 25,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'classGroupId' => 'CG0004',
                'groupCode' => 'RSW3S2G1',
                'courseId' => 'C0003',
                'year' => 2026,
                'semester' => 2,
                'capacity' => 30,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
