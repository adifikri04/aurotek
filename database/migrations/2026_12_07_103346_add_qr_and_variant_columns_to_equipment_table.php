<?php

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
                if (! Schema::hasColumn('equipment', 'serial_number')) {
                    $table->string('serial_number', 100)->nullable();
                }
                if (! Schema::hasColumn('equipment', 'size')) {
                    $table->string('size', 50)->nullable();
                }
                if (! Schema::hasColumn('equipment', 'qr_token')) {
                    $table->string('qr_token', 64)->nullable()->unique();
                }
            });

            DB::table('equipment')
                ->whereNull('qr_token')
                ->orWhere('qr_token', '')
                ->orderBy('equipment_id')
                ->get(['equipment_id'])
                ->each(function (object $row): void {
                    DB::table('equipment')
                        ->where('equipment_id', $row->equipment_id)
                        ->update(['qr_token' => Str::random(16)]);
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
                $cols = array_filter(['serial_number', 'size', 'qr_token'], fn (string $c): bool => Schema::hasColumn('equipment', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
