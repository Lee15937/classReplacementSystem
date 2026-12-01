<?php
/**
 * Seeder: TAR UMT Campus Venues
 *
 * @author Gan Jue Yu (25WMR01003) - Campus Venue & Facility Allocation Module
 * @coauthor Ko Soon Lee (25WMR12907) - Seed data for integration testing
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VenueSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('venues')->insert([
            [
                'venueId' => 'V0001',
                'venueCode' => 'DKABA',
                'venueName' => 'Dewan Kuliah A (Block A)',
                'venueType' => 'Lecture Hall',
                'block' => 'Block A',
                'capacity' => 150,
                'amenities' => 'Dual Projector, PA System, Air Conditioning, Recording Camera',
                'status' => 'available',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'venueId' => 'V0002',
                'venueCode' => 'B201',
                'venueName' => 'FOCS Software Engineering Lab 1',
                'venueType' => 'Computer Lab',
                'block' => 'Block B',
                'capacity' => 40,
                'amenities' => '40 Workstations, Projector, XAMPP/Laravel Stack, Whiteboard',
                'status' => 'available',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'venueId' => 'V0003',
                'venueCode' => 'B205',
                'venueName' => 'FOCS Tutorial Room 205',
                'venueType' => 'Tutorial Room',
                'block' => 'Block B',
                'capacity' => 35,
                'amenities' => 'Projector, Whiteboard, Air Conditioning',
                'status' => 'available',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'venueId' => 'V0004',
                'venueCode' => 'M102',
                'venueName' => 'Block M Computer Lab 2',
                'venueType' => 'Computer Lab',
                'block' => 'Block M',
                'capacity' => 35,
                'amenities' => '35 Workstations, Dual Monitors, Projector',
                'status' => 'maintenance',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
