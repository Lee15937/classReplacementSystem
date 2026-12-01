<?php
/**
 * Seeder: TAR UMT Users (Admin, Lecturers, Students)
 *
 * @author Edison Wong Ka Wang (25WMR09826) - User Identity & Course Enrollment Module
 * @coauthor Ko Soon Lee (25WMR12907) - Seed data for integration testing
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $password = Hash::make('Password@123');

        DB::table('users')->insert([
            [
                'userId' => 'U0001',
                'name' => 'Dr. Lim Wei Ming',
                'email' => 'admin@tarumt.edu.my',
                'password' => $password,
                'role' => 'admin',
                'phone' => '03-41450123',
                'department' => 'FOCS Academic Office',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'userId' => 'U0002',
                'name' => 'Ms. Tan Mei Ling',
                'email' => 'tanml@tarumt.edu.my',
                'password' => $password,
                'role' => 'lecturer',
                'phone' => '012-3456781',
                'department' => 'Department of Software Engineering',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'userId' => 'U0003',
                'name' => 'Mr. Chong Kah Seng',
                'email' => 'chongks@tarumt.edu.my',
                'password' => $password,
                'role' => 'lecturer',
                'phone' => '012-3456782',
                'department' => 'Department of Information Systems',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'userId' => 'U0004',
                'name' => 'Dr. Nurul Aisyah binti Razak',
                'email' => 'aisyah@tarumt.edu.my',
                'password' => $password,
                'role' => 'lecturer',
                'phone' => '012-3456783',
                'department' => 'Department of Data Science',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'userId' => 'U0005',
                'name' => 'Ko Soon Lee',
                'email' => 'kosl@student.tarumt.edu.my',
                'password' => $password,
                'role' => 'student',
                'phone' => '011-22334455',
                'department' => 'FOCS',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'userId' => 'U0006',
                'name' => 'Edison Wong Ka Wang',
                'email' => 'edisonwkw@student.tarumt.edu.my',
                'password' => $password,
                'role' => 'student',
                'phone' => '011-22334456',
                'department' => 'FOCS',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'userId' => 'U0007',
                'name' => 'Choi Kah Wai',
                'email' => 'choikw@student.tarumt.edu.my',
                'password' => $password,
                'role' => 'student',
                'phone' => '011-22334457',
                'department' => 'FOCS',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'userId' => 'U0008',
                'name' => 'Gan Jue Yu',
                'email' => 'ganjy@student.tarumt.edu.my',
                'password' => $password,
                'role' => 'student',
                'phone' => '011-22334458',
                'department' => 'FOCS',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'userId' => 'U0009',
                'name' => 'Lee Mee Liang',
                'email' => 'leeml@student.tarumt.edu.my',
                'password' => $password,
                'role' => 'student',
                'phone' => '011-22334459',
                'department' => 'FOCS',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
