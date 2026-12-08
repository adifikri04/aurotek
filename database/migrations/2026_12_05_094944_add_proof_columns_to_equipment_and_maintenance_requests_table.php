<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('equipment')) {
            Schema::table('equipment', function (Blueprint $table): void {
                if (! Schema::hasColumn('equipment', 'proof_path')) {
                    $table->string('proof_path')->nullable();
                }
                if (! Schema::hasColumn('equipment', 'proof_name')) {
                    $table->string('proof_name')->nullable();
                }
            });
        }

        if (Schema::hasTable('maintenance_requests')) {
            Schema::table('maintenance_requests', function (Blueprint $table): void {
                if (! Schema::hasColumn('maintenance_requests', 'proof_path')) {
                    $table->string('proof_path')->nullable();
                }
                if (! Schema::hasColumn('maintenance_requests', 'proof_name')) {
                    $table->string('proof_name')->nullable();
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
                $cols = array_filter(['proof_path', 'proof_name'], fn (string $c): bool => Schema::hasColumn('equipment', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('maintenance_requests')) {
            Schema::table('maintenance_requests', function (Blueprint $table): void {
                $cols = array_filter(['proof_path', 'proof_name'], fn (string $c): bool => Schema::hasColumn('maintenance_requests', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
