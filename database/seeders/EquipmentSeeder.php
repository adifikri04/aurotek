<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [];

        // 1. Water sports equipment (30 Kayaks confirmed + accessories)
        for ($i = 1; $i <= 30; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $items[] = [
                'name' => "Kayak #{$num}",
                'category' => 'Water Sports',
                'geographical_area' => 'Waterfront / Lake Dock',
                'usage_count' => rand(5, 45),
                'max_usage_limit' => 200,
                'status' => 'Good',
            ];
        }

        $items = array_merge($items, [
            [
                'name' => 'Kayak Paddles (Set)',
                'category' => 'Water Sports',
                'geographical_area' => 'Waterfront Boat Shed',
                'usage_count' => 60,
                'max_usage_limit' => 500,
                'status' => 'Good',
            ],
            [
                'name' => 'Life Jackets / Personal Flotation Devices (PFD)',
                'category' => 'Water Sports',
                'geographical_area' => 'Waterfront Boat Shed',
                'usage_count' => 55,
                'max_usage_limit' => 300,
                'status' => 'Good',
            ],
            [
                'name' => 'Safety Helmets (Water Sports)',
                'category' => 'Water Sports',
                'geographical_area' => 'Waterfront Boat Shed',
                'usage_count' => 30,
                'max_usage_limit' => 250,
                'status' => 'Good',
            ],
            [
                'name' => 'Whitewater Rafting Boats',
                'category' => 'Water Sports',
                'geographical_area' => 'Riverside Launch Station',
                'usage_count' => 18,
                'max_usage_limit' => 150,
                'status' => 'Good',
            ],
            [
                'name' => 'Rescue Throw Bags (Water Sports)',
                'category' => 'Water Sports',
                'geographical_area' => 'Waterfront Rescue Post',
                'usage_count' => 6,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
            [
                'name' => 'Water Rescue Equipment',
                'category' => 'Water Sports',
                'geographical_area' => 'Waterfront Rescue Post',
                'usage_count' => 10,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
        ]);

        // 2. High rope and adventure equipment
        $items = array_merge($items, [
            [
                'name' => 'Flying Fox / Zipline Equipment',
                'category' => 'High Rope & Adventure',
                'geographical_area' => 'Adventure Park - Main Tower',
                'usage_count' => 75,
                'max_usage_limit' => 400,
                'status' => 'Good',
            ],
            [
                'name' => 'Safety Harnesses (Adventure)',
                'category' => 'High Rope & Adventure',
                'geographical_area' => 'Adventure Park Gear House',
                'usage_count' => 40,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
            [
                'name' => 'Climbing Ropes',
                'category' => 'High Rope & Adventure',
                'geographical_area' => 'Adventure Park Gear House',
                'usage_count' => 30,
                'max_usage_limit' => 150,
                'status' => 'Good',
            ],
            [
                'name' => 'Carabiners & Connectors (Adventure)',
                'category' => 'High Rope & Adventure',
                'geographical_area' => 'Adventure Park Gear House',
                'usage_count' => 90,
                'max_usage_limit' => 500,
                'status' => 'Good',
            ],
            [
                'name' => 'Pulleys (Zipline & Ropes)',
                'category' => 'High Rope & Adventure',
                'geographical_area' => 'Adventure Park Gear House',
                'usage_count' => 45,
                'max_usage_limit' => 300,
                'status' => 'Good',
            ],
            [
                'name' => 'Safety Helmets (High Rope)',
                'category' => 'High Rope & Adventure',
                'geographical_area' => 'Adventure Park Gear House',
                'usage_count' => 35,
                'max_usage_limit' => 250,
                'status' => 'Good',
            ],
            [
                'name' => 'Abseiling Equipment',
                'category' => 'High Rope & Adventure',
                'geographical_area' => 'Abseiling Platform Level 2',
                'usage_count' => 25,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
            [
                'name' => 'Wall Climbing Equipment',
                'category' => 'High Rope & Adventure',
                'geographical_area' => 'Climbing Wall Arena',
                'usage_count' => 50,
                'max_usage_limit' => 250,
                'status' => 'Good',
            ],
            [
                'name' => 'High Element Equipment',
                'category' => 'High Rope & Adventure',
                'geographical_area' => 'High Ropes Course - Canopy',
                'usage_count' => 55,
                'max_usage_limit' => 300,
                'status' => 'Good',
            ],
            [
                'name' => 'Obstacle Course Equipment',
                'category' => 'High Rope & Adventure',
                'geographical_area' => 'Ground Obstacle Zone',
                'usage_count' => 60,
                'max_usage_limit' => 350,
                'status' => 'Good',
            ],
        ]);

        // 3. Camping and outdoor equipment
        $items = array_merge($items, [
            [
                'name' => 'Camping Tents',
                'category' => 'Camping & Outdoor',
                'geographical_area' => 'Campsite Grounds',
                'usage_count' => 15,
                'max_usage_limit' => 100,
                'status' => 'Good',
            ],
            [
                'name' => 'Sleeping Bags',
                'category' => 'Camping & Outdoor',
                'geographical_area' => 'Campsite Storage Depot',
                'usage_count' => 20,
                'max_usage_limit' => 100,
                'status' => 'Good',
            ],
            [
                'name' => 'Ground Mats',
                'category' => 'Camping & Outdoor',
                'geographical_area' => 'Campsite Storage Depot',
                'usage_count' => 22,
                'max_usage_limit' => 150,
                'status' => 'Good',
            ],
            [
                'name' => 'Camping Cooking Equipment',
                'category' => 'Camping & Outdoor',
                'geographical_area' => 'Campfire & Outdoor Kitchen',
                'usage_count' => 25,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
            [
                'name' => 'Portable Lighting / Torches',
                'category' => 'Camping & Outdoor',
                'geographical_area' => 'Campsite Storage Depot',
                'usage_count' => 35,
                'max_usage_limit' => 300,
                'status' => 'Good',
            ],
            [
                'name' => 'Campfire Equipment',
                'category' => 'Camping & Outdoor',
                'geographical_area' => 'Campfire Circle',
                'usage_count' => 12,
                'max_usage_limit' => 150,
                'status' => 'Good',
            ],
            [
                'name' => 'Outdoor Activity Equipment',
                'category' => 'Camping & Outdoor',
                'geographical_area' => 'Recreational Field',
                'usage_count' => 30,
                'max_usage_limit' => 250,
                'status' => 'Good',
            ],
        ]);

        // 4. ATV equipment (10 ATVs confirmed + safety gear)
        for ($i = 1; $i <= 10; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $items[] = [
                'name' => "All-Terrain Vehicle (ATV) – 200 CC #{$num}",
                'category' => 'ATV Equipment',
                'geographical_area' => 'ATV Track & Motor Pool',
                'usage_count' => rand(10, 40),
                'max_usage_limit' => 100,
                'status' => 'Good',
            ];
        }

        $items = array_merge($items, [
            [
                'name' => 'Safety Helmets (ATV)',
                'category' => 'ATV Equipment',
                'geographical_area' => 'ATV Briefing Station',
                'usage_count' => 35,
                'max_usage_limit' => 250,
                'status' => 'Good',
            ],
            [
                'name' => 'Protective Equipment (ATV)',
                'category' => 'ATV Equipment',
                'geographical_area' => 'ATV Briefing Station',
                'usage_count' => 28,
                'max_usage_limit' => 250,
                'status' => 'Good',
            ],
            [
                'name' => 'Safety Gear (ATV)',
                'category' => 'ATV Equipment',
                'geographical_area' => 'ATV Briefing Station',
                'usage_count' => 24,
                'max_usage_limit' => 250,
                'status' => 'Good',
            ],
        ]);

        // 5. Safety and rescue equipment
        $items = array_merge($items, [
            [
                'name' => 'First Aid Kits',
                'category' => 'Safety & Rescue',
                'geographical_area' => 'Medical & Rescue Center',
                'usage_count' => 5,
                'max_usage_limit' => 50,
                'status' => 'Good',
            ],
            [
                'name' => 'Rescue Ropes',
                'category' => 'Safety & Rescue',
                'geographical_area' => 'Emergency Response Depot',
                'usage_count' => 10,
                'max_usage_limit' => 100,
                'status' => 'Good',
            ],
            [
                'name' => 'Rescue Throw Bags',
                'category' => 'Safety & Rescue',
                'geographical_area' => 'Emergency Response Depot',
                'usage_count' => 4,
                'max_usage_limit' => 150,
                'status' => 'Good',
            ],
            [
                'name' => 'Safety Harnesses (Rescue)',
                'category' => 'Safety & Rescue',
                'geographical_area' => 'Emergency Response Depot',
                'usage_count' => 8,
                'max_usage_limit' => 150,
                'status' => 'Good',
            ],
            [
                'name' => 'Life Jackets (Rescue)',
                'category' => 'Safety & Rescue',
                'geographical_area' => 'Emergency Response Depot',
                'usage_count' => 7,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
            [
                'name' => 'Safety Helmets (Rescue)',
                'category' => 'Safety & Rescue',
                'geographical_area' => 'Emergency Response Depot',
                'usage_count' => 6,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ],
            [
                'name' => 'Carabiners (Heavy Duty Rescue)',
                'category' => 'Safety & Rescue',
                'geographical_area' => 'Emergency Response Depot',
                'usage_count' => 15,
                'max_usage_limit' => 400,
                'status' => 'Good',
            ],
            [
                'name' => 'Rescue and Emergency Equipment',
                'category' => 'Safety & Rescue',
                'geographical_area' => 'Medical & Rescue Center',
                'usage_count' => 9,
                'max_usage_limit' => 150,
                'status' => 'Good',
            ],
        ]);

        foreach ($items as $item) {
            Equipment::updateOrCreate(
                ['name' => $item['name']],
                $item
            );
        }

        $this->call(FacilityEquipmentSeeder::class);
    }
}
