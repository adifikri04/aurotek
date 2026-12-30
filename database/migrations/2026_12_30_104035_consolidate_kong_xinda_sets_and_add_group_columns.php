<?php

use Database\Seeders\EquipmentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('equipment')) {
            Schema::table('equipment', function (Blueprint $table): void {
                if (! Schema::hasColumn('equipment', 'group_size')) {
                    $table->integer('group_size')->default(1);
                }
                if (! Schema::hasColumn('equipment', 'group_items')) {
                    $table->text('group_items')->nullable();
                }
            });

            DB::transaction(function (): void {
                DB::table('equipment')
                    ->where('name', 'like', 'Seat Harness - Kong (Red Black) [SET %')
                    ->orWhere('name', 'like', 'Helmet - Xinda (%) [SET %')
                    ->delete();

                foreach (EquipmentSeeder::kongGroupSets() as $setItem) {
                    $exists = DB::table('equipment')
                        ->where('name', $setItem['name'])
                        ->exists();

                    if (! $exists) {
                        DB::table('equipment')->insert([
                            'name' => $setItem['name'],
                            'category' => $setItem['category'],
                            'serial_number' => $setItem['serial_number'],
                            'size' => $setItem['size'],
                            'qr_token' => Str::random(16),
                            'status' => $setItem['status'],
                            'usage_count' => 0,
                            'max_usage_limit' => $setItem['max_usage_limit'],
                            'geographical_area' => $setItem['geographical_area'],
                            'group_size' => $setItem['group_size'],
                            'group_items' => json_encode($setItem['group_items']),
                        ]);
                    }
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('equipment')) {
            Schema::table('equipment', function (Blueprint $table): void {
                $cols = array_filter(['group_size', 'group_items'], fn (string $c): bool => Schema::hasColumn('equipment', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
