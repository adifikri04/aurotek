<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

class FacilityEquipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            [
                'name' => 'Dewan Serbaguna (Main Hall)',
                'category' => 'Facility',
                'geographical_area' => 'UPSI Adventure Complex',
                'usage_count' => 18,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
            [
                'name' => 'Dewan Kuliah / Seminar Room',
                'category' => 'Facility',
                'geographical_area' => 'Academic & Briefing Wing',
                'usage_count' => 24,
                'max_usage_limit' => 250,
                'status' => 'Good',
            ],
            [
                'name' => 'Campsite Grounds & Tapak Perkhemahan',
                'category' => 'Facility',
                'geographical_area' => 'Campsite Zone A',
                'usage_count' => 16,
                'max_usage_limit' => 150,
                'status' => 'Good',
            ],
            [
                'name' => 'Campsite Washroom & Shower Block',
                'category' => 'Facility',
                'geographical_area' => 'Campsite Zone A',
                'usage_count' => 32,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
            [
                'name' => 'Campsite Gazebo & Shelter',
                'category' => 'Facility',
                'geographical_area' => 'Campsite Zone B',
                'usage_count' => 12,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
            [
                'name' => 'Surau & Prayer Hall',
                'category' => 'Facility',
                'geographical_area' => 'Central Campus Grounds',
                'usage_count' => 45,
                'max_usage_limit' => 300,
                'status' => 'Good',
            ],
            [
                'name' => 'Dewan Makan (Dining Hall)',
                'category' => 'Facility',
                'geographical_area' => 'Central Campus Grounds',
                'usage_count' => 38,
                'max_usage_limit' => 250,
                'status' => 'Good',
            ],
            [
                'name' => 'Dormitory / Chalet Block',
                'category' => 'Facility',
                'geographical_area' => 'Accommodation Wing',
                'usage_count' => 28,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
            [
                'name' => 'Facility PA & Audio System (Dewan)',
                'category' => 'Facility',
                'geographical_area' => 'Dewan Serbaguna',
                'usage_count' => 20,
                'max_usage_limit' => 150,
                'status' => 'Good',
            ],
            [
                'name' => 'Main Power & Backup Generator',
                'category' => 'Facility',
                'geographical_area' => 'Utility Compound',
                'usage_count' => 9,
                'max_usage_limit' => 120,
                'status' => 'Good',
            ],
        ];

        foreach ($items as $item) {
            Equipment::updateOrCreate(
                ['name' => $item['name']],
                $item
            );
        }
    }
}
