<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EquipmentSeeder extends Seeder
{
    /**
     * Seed Aurora's confirmed fleet (Kayaks & ATVs) alongside the real PPE & hardware inventory.
     */
    public function run(): void
    {
        $fleetItems = [];

        // 1. Confirmed Kayaks (30 units)
        for ($i = 1; $i <= 30; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $fleetItems[] = [
                'name' => "Kayak #{$num}",
                'category' => 'Water Sports',
                'serial_number' => null,
                'size' => null,
                'geographical_area' => 'Waterfront / Lake Dock',
                'usage_count' => 0,
                'max_usage_limit' => 200,
                'status' => 'Good',
            ];
        }

        // 2. Confirmed ATVs (10 units)
        for ($i = 1; $i <= 10; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $fleetItems[] = [
                'name' => "All-Terrain Vehicle (ATV) – 200 CC #{$num}",
                'category' => 'ATV Equipment',
                'serial_number' => null,
                'size' => null,
                'geographical_area' => 'ATV Track & Motor Pool',
                'usage_count' => 0,
                'max_usage_limit' => 100,
                'status' => 'Good',
            ];
        }

        $realInventory = $this->buildRealInventory();

        DB::transaction(function () use ($fleetItems, $realInventory): void {
            // Preserve existing Kayaks & ATVs without overwriting live usage_count/status
            foreach ($fleetItems as $item) {
                $exists = Equipment::where('name', $item['name'])->exists();
                if (! $exists) {
                    Equipment::create(array_merge($item, [
                        'qr_token' => Str::random(16),
                    ]));
                }
            }

            // Build key-occurrence index of existing real items to keep seeding idempotent
            $existingCounts = [];
            $existingRows = DB::table('equipment')
                ->where('name', 'not like', 'Kayak #%')
                ->where('name', 'not like', 'All-Terrain Vehicle (ATV)%')
                ->get(['name', 'serial_number', 'size']);

            foreach ($existingRows as $row) {
                $key = $this->itemSignature($row->name, $row->serial_number, $row->size);
                $existingCounts[$key] = ($existingCounts[$key] ?? 0) + 1;
            }

            $toInsert = [];
            $seenCounts = [];

            foreach ($realInventory as $item) {
                $key = $this->itemSignature($item['name'], $item['serial_number'] ?? null, $item['size'] ?? null);
                $seenCounts[$key] = ($seenCounts[$key] ?? 0) + 1;

                if ($seenCounts[$key] <= ($existingCounts[$key] ?? 0)) {
                    continue;
                }

                $toInsert[] = [
                    'name' => $item['name'],
                    'category' => $item['category'],
                    'serial_number' => $item['serial_number'] ?? null,
                    'size' => $item['size'] ?? null,
                    'qr_token' => Str::random(16),
                    'status' => $item['status'],
                    'usage_count' => 0,
                    'max_usage_limit' => $item['max_usage_limit'],
                    'geographical_area' => $item['geographical_area'],
                    'group_size' => $item['group_size'] ?? 1,
                    'group_items' => isset($item['group_items']) ? json_encode($item['group_items']) : null,
                ];
            }

            foreach (array_chunk($toInsert, 100) as $chunk) {
                DB::table('equipment')->insert($chunk);
            }
        });
    }

    /**
     * Build the 4 grouped Kong Harness + Xinda Helmet sets (SET A - SET D, 10 pairs each).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function kongGroupSets(): array
    {
        $kongSets = [
            ['SET A', 'A1', '264939 (0012)', 'XB (1)', 'Blue'],
            ['SET A', 'A2', '264939 (0406)', 'XB (2)', 'Blue'],
            ['SET A', 'A3', '264939 (0392)', 'XB (3)', 'Blue'],
            ['SET A', 'A4', '264939 (0409)', 'XB (4)', 'Blue'],
            ['SET A', 'A5', '264939 (0407)', 'XB (5)', 'Blue'],
            ['SET A', 'A6', '264939 (0419)', 'XB (6)', 'Blue'],
            ['SET A', 'A7', '264939 (0410)', 'XB (7)', 'Blue'],
            ['SET A', 'A8', '264939 (0417)', 'XB (8)', 'Blue'],
            ['SET A', 'A9', '264939 (0006)', 'XB (9)', 'Blue'],
            ['SET A', 'A10', '264939 (0418)', 'XB (10)', 'Blue'],
            ['SET B', 'B11', '264939 (0412)', 'XB (11)', 'Blue'],
            ['SET B', 'B12', '264939 (0135)', 'XB (12)', 'Blue'],
            ['SET B', 'B13', '264939 (0007)', 'XB (13)', 'Blue'],
            ['SET B', 'B14', '264939 (0413)', 'XB (14)', 'Blue'],
            ['SET B', 'B15', '264939 (0411)', 'XB (15)', 'Blue'],
            ['SET B', 'B16', '264939 (0394)', 'XB (16)', 'Blue'],
            ['SET B', 'B17', '264939 (0009)', 'XB (17)', 'Blue'],
            ['SET B', 'B18', '264939 (0014)', 'XB (18)', 'Blue'],
            ['SET B', 'B19', '264939 (0393)', 'XB (19)', 'Blue'],
            ['SET B', 'B20', '264939 (0389)', 'XB (20)', 'Blue'],
            ['SET C', 'C21', '264939 (0387)', 'XR (21)', 'Red'],
            ['SET C', 'C22', '264939 (0382)', 'XR (22)', 'Red'],
            ['SET C', 'C23', '264939 (0395)', 'XR (23)', 'Red'],
            ['SET C', 'C24', '264939 (0391)', 'XR (24)', 'Red'],
            ['SET C', 'C25', '264939 (0005)', 'XR (25)', 'Red'],
            ['SET C', 'C26', '264939 (0388)', 'XR (26)', 'Red'],
            ['SET C', 'C27', '264939 (0383)', 'XR (27)', 'Red'],
            ['SET C', 'C28', '264939 (0415)', 'XR (28)', 'Red'],
            ['SET C', 'C29', '264939 (0384)', 'XR (29)', 'Red'],
            ['SET C', 'C30', '264939 (0416)', 'XR (30)', 'Red'],
            ['SET D', 'D31', '264939 (0015)', 'XO (31)', 'Orange'],
            ['SET D', 'D32', '264939 (0008)', 'XO (32)', 'Orange'],
            ['SET D', 'D33', '264939 (0380)', 'XO (33)', 'Orange'],
            ['SET D', 'D34', '264939 (0013)', 'XO (34)', 'Orange'],
            ['SET D', 'D35', '264939 (0390)', 'XO (35)', 'Orange'],
            ['SET D', 'D36', '264939 (0385)', 'XO (36)', 'Orange'],
            ['SET D', 'D37', '264939 (0386)', 'XO (37)', 'Orange'],
            ['SET D', 'D38', '264939 (0420)', 'XO (38)', 'Orange'],
            ['SET D', 'D39', '264939 (0414)', 'XO (39)', 'Orange'],
            ['SET D', 'D40', '264939 (0414)', 'XO (40)', 'Orange'],
        ];

        $grouped = [];
        foreach ($kongSets as [$setGroup, $setCode, $harnessTag, $helmetCode, $helmetColor]) {
            $grouped[$setGroup]['color'] = $helmetColor;
            $grouped[$setGroup]['items'][] = [
                'set_code' => $setCode,
                'harness' => 'Seat Harness - Kong (Red Black)',
                'harness_tag' => $harnessTag,
                'helmet' => "Helmet - Xinda ({$helmetColor})",
                'helmet_code' => $helmetCode,
            ];
        }

        $sets = [];
        foreach ($grouped as $setGroup => $info) {
            $firstCode = $info['items'][0]['set_code'];
            $lastCode = $info['items'][count($info['items']) - 1]['set_code'];
            $firstHelmet = $info['items'][0]['helmet_code'];
            $lastHelmet = $info['items'][count($info['items']) - 1]['helmet_code'];
            $color = $info['color'];

            $sets[] = [
                'name' => "{$setGroup} - Kong Seat Harness & Xinda {$color} Helmet Set (10 Items)",
                'category' => 'High Rope & Adventure',
                'serial_number' => "{$setGroup} ({$firstCode}–{$lastCode} / {$firstHelmet}–{$lastHelmet})",
                'size' => 'Free Size (10 Pairs)',
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 200,
                'status' => 'Good',
                'group_size' => count($info['items']),
                'group_items' => $info['items'],
            ];
        }

        return $sets;
    }

    private function itemSignature(string $name, ?string $serialNumber, ?string $size): string
    {
        return $name.'|'.($serialNumber ?? '').'|'.($size ?? '');
    }

    /**
     * Build Aurora's real equipment inventory list from the inspection workbook.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildRealInventory(): array
    {
        $items = [];

        // Sheet 1: Harness Rock (49 units)
        $rockHarnessesGood = [
            '25361/605', '253616/629', '021717/686', '253616/621', '071117/264',
            '021717/668', '021717/683', '021717/688', '253616/627', '253616/634',
            '253616/620', '071117/284', '021717/669', '021217/427', '021217/453',
            '071117/252', '021717/691', '253616/628', '253616/640', '071117/297',
            '021217/423', '021717/662', '021717/665', '021717/682', '021717/666',
            '253616/636', '253616/603', '021717/698', '071117/259', '253616/638',
            '021717/696', '021717/699', '071117/290', '021717/664', '253616/616',
            '021717/676', '253616/603', '253616/607', '253616/649', '021717/674',
            '071117/287', '071717/440',
        ];
        foreach ($rockHarnessesGood as $tag) {
            $items[] = [
                'name' => 'Seat Harness - Rock Empire (Blue)',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 200,
                'status' => 'Good',
            ];
        }
        $rockHarnessesPoor = [
            '021717/671', '253616/647', '021717/700', '071117/261',
            '021717/663', '021717/679', '071117/265',
        ];
        foreach ($rockHarnessesPoor as $tag) {
            $items[] = [
                'name' => 'Seat Harness - Rock Empire (Blue)',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 200,
                'status' => 'Poor',
            ];
        }

        // Sheet 2: Harnes CAMP (9 units - all Move to Quarantine -> Poor)
        foreach (['C01', 'C02', 'C03', 'C04', 'C05', 'C06', 'C07', 'C08'] as $tag) {
            $items[] = [
                'name' => 'Seat Harness - CAMP Black',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 200,
                'status' => 'Poor',
            ];
        }
        $items[] = [
            'name' => 'Full Harness - CAMP Red',
            'category' => 'High Rope & Adventure',
            'serial_number' => 'C1759',
            'geographical_area' => 'Adventure Park Gear House',
            'max_usage_limit' => 200,
            'status' => 'Poor',
        ];

        // Sheet 3: Harness Petzl (7 units)
        foreach (['S236', 'S213', 'S072', 'S276', 'S255'] as $tag) {
            $items[] = [
                'name' => 'Seat Harness Kids - Petzl Simba (Black)',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 200,
                'status' => 'Good',
            ];
        }
        foreach (['170101/23kN', '170102/23kN'] as $tag) {
            $items[] = [
                'name' => 'Seat Harness - Petzl Falcon (Yellow)',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 200,
                'status' => 'Good',
            ];
        }

        // Sheet 4: Harness Simond (23 units)
        for ($i = 0; $i < 4; $i++) {
            $items[] = [
                'name' => 'Seat Harness - Simond (Grey Black)',
                'category' => 'High Rope & Adventure',
                'size' => 'S - M',
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 200,
                'status' => 'Good',
            ];
        }
        for ($i = 0; $i < 19; $i++) {
            $items[] = [
                'name' => 'Seat Harness - Simond (Grey Black)',
                'category' => 'High Rope & Adventure',
                'size' => 'L - XXL',
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 200,
                'status' => 'Good',
            ];
        }

        // Sheet 5: Grouped Kong Harness & Xinda Helmet Sets (4 Groups: SET A - SET D, 10 items per group)
        foreach (self::kongGroupSets() as $setItem) {
            $items[] = $setItem;
        }

        // Sheet 8: Helmet Rock (9 Red + 45 Blue = 54 units)
        $items[] = [
            'name' => 'Helmet - Rock Helmets (Red)',
            'category' => 'High Rope & Adventure',
            'serial_number' => 'RH 007',
            'geographical_area' => 'Adventure Park Gear House',
            'max_usage_limit' => 250,
            'status' => 'Poor',
        ];
        foreach (['RH 001', 'RH 002', 'RH 006', 'RH 006', 'RH 008', 'RH 009', 'RH 010', 'RH 011'] as $tag) {
            $items[] = [
                'name' => 'Helmet - Rock Helmets (Red)',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 250,
                'status' => 'Good',
            ];
        }
        $blueRockHelmetsPoor = [
            'RH 019', 'RH 014', 'RH 016', 'RH 005', 'RH 028',
            'RH 034', 'RH 004', 'RH 010', 'RH 003', 'RH 030',
            'RH 007', 'RH 044', 'RH 011', 'RH 009', 'RH026',
            'RH039', 'RH038', 'RH037', 'RH036', 'RH035',
            'RH031', 'RH013', 'RH029', 'RH043', 'RH002',
            'RH042', 'RH015', 'RH045', 'RH040', 'RH023',
            'RH041', 'RH033', 'RH020', 'RH017', 'RH022',
            'RH024', 'RH032', 'RH025', 'RH018', 'RH027',
            'RH021', 'RH012', 'RH006', 'RH001', 'RH008',
        ];
        foreach ($blueRockHelmetsPoor as $tag) {
            $items[] = [
                'name' => 'Helmet - Rock Helmets (Blue)',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 250,
                'status' => 'Poor',
            ];
        }

        // Sheet 9: Helmet Kids (5 units)
        foreach (['PP001', 'PP002', 'PP003', 'PP004', 'PP005'] as $tag) {
            $items[] = [
                'name' => 'Helmet Kids - Petzl Picchu (Orange)',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 250,
                'status' => 'Good',
            ];
        }

        // Sheet 10: Helmet Axello (1 unit)
        $items[] = [
            'name' => 'Helmet - Axello',
            'category' => 'High Rope & Adventure',
            'geographical_area' => 'Adventure Park Gear House',
            'max_usage_limit' => 250,
            'status' => 'Good',
        ];

        // Sheet 11: Hardware (71 units)
        $petzlTripleLockGood = [
            '18J0159248057', '19B0178250743', '18J0159248132', '19B0178250311',
            '19B0178250355', '19B0178250262', '18J0159248163', '19B0178250298',
            '19B0178250349', '19B0178250310', '19B0178250919', '19B1078250378',
            '19B0178250209', '19B0178250206', '19B0178250303', '19B0178250250',
            '19B0178250290', '18J0159248086', '19B0178250282', '18J0159248050',
            '19B0178250322', '19B0178250319', '19B0178250253',
        ];
        foreach ($petzlTripleLockGood as $tag) {
            $items[] = [
                'name' => 'Alloy Carabiner - PETZL Triple lock',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 500,
                'status' => 'Good',
            ];
        }

        foreach (['18118VW0575', '18118VW0586', '18118VW0576', '18209VW1792', '18209VW1795', '18118VW0561', '18118VW0565'] as $tag) {
            $items[] = [
                'name' => 'Alloy Carabiner - PETZL Double lock (Vertigo WL)',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 500,
                'status' => 'Good',
            ];
        }
        foreach (['18209VW1800', '18118VW0566', '18118VW0564', '18209VW1790', '18118VW0570', '18209VW1785'] as $tag) {
            $items[] = [
                'name' => 'Alloy Carabiner - PETZL Double lock (Vertigo WL)',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 500,
                'status' => 'Poor',
            ];
        }

        foreach (['1350', '259', '702', '633', '692', '958', '709', '1318'] as $tag) {
            $items[] = [
                'name' => 'Carabiner - Rock Empire Pear shape (screw gate)',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 500,
                'status' => 'Good',
            ];
        }
        $items[] = [
            'name' => 'Carabiner - Rock Empire Pear shape (screw gate)',
            'category' => 'High Rope & Adventure',
            'serial_number' => '955',
            'geographical_area' => 'Adventure Park Gear House',
            'max_usage_limit' => 500,
            'status' => 'Poor',
        ];

        foreach (['18H0150404332', '18118VW0600'] as $tag) {
            $items[] = [
                'name' => 'Trolley - PETZL TracPlus',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 400,
                'status' => 'Good',
            ];
        }

        foreach (['IT001', 'IT002', 'IT003', 'IT004', 'IT005', 'IT006'] as $tag) {
            $items[] = [
                'name' => 'Zipline Trolley - Impact Trolley',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 400,
                'status' => 'Good',
            ];
        }

        foreach (['LS1', 'LS2', 'LS3', 'LS4', 'LS5'] as $tag) {
            $items[] = [
                'name' => 'Zipline Trolley - Light Speed',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 400,
                'status' => 'Good',
            ];
        }

        foreach (['390', '994', '320', '363', '416', '352', '389', '1004', null, '990', '387', '403', '383'] as $tag) {
            $items[] = [
                'name' => 'Safe Roller - Koala',
                'category' => 'High Rope & Adventure',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 400,
                'status' => 'Good',
            ];
        }

        // Sheet 12: Gloves (8 units)
        foreach ([['G103', 'Good'], ['G105', 'Poor'], ['G104', 'Good']] as [$tag, $status]) {
            $items[] = [
                'name' => 'Glove - Black Petzl',
                'category' => 'Safety & Rescue',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 200,
                'status' => $status,
            ];
        }
        foreach (['RE01/02', 'RE03/4', 'RE05/06', 'RE07/08', 'RE09/10'] as $tag) {
            $items[] = [
                'name' => 'Glove - Rock Empire (Black/white)',
                'category' => 'Safety & Rescue',
                'serial_number' => $tag,
                'geographical_area' => 'Adventure Park Gear House',
                'max_usage_limit' => 200,
                'status' => 'Good',
            ];
        }

        return $items;
    }
}
