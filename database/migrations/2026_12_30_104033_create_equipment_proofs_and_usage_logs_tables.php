<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('equipment_proofs')) {
            Schema::create('equipment_proofs', function (Blueprint $table): void {
                $table->increments('proof_id');
                $table->integer('equipment_id')->index();
                $table->string('file_path');
                $table->string('file_name');
                $table->integer('uploaded_by')->nullable();
                $table->timestamp('created_at')->nullable();
            });

            if (Schema::hasTable('equipment')) {
                $existingProofs = DB::table('equipment')
                    ->whereNotNull('proof_path')
                    ->where('proof_path', '!=', '')
                    ->get(['equipment_id', 'proof_path', 'proof_name']);

                foreach ($existingProofs as $row) {
                    DB::table('equipment_proofs')->insert([
                        'equipment_id' => $row->equipment_id,
                        'file_path' => $row->proof_path,
                        'file_name' => $row->proof_name ?: basename((string) $row->proof_path),
                        'uploaded_by' => null,
                        'created_at' => now(),
                    ]);
                }
            }
        }

        if (! Schema::hasTable('usage_logs')) {
            Schema::create('usage_logs', function (Blueprint $table): void {
                $table->increments('usage_log_id');
                $table->integer('equipment_id')->index();
                $table->integer('logged_by')->nullable();
                $table->string('logged_by_name')->nullable();
                $table->integer('added_usage')->default(1);
                $table->integer('usage_before')->default(0);
                $table->integer('usage_after')->default(0);
                $table->integer('units_count')->default(1);
                $table->string('source', 30)->default('manual');
                $table->date('activity_date')->index();
                $table->string('agency_name')->nullable();
                $table->string('program_name')->nullable();
                $table->integer('participant_count')->nullable();
                $table->text('activity_schedule')->nullable();
                $table->timestamp('logged_at')->nullable()->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usage_logs');
        Schema::dropIfExists('equipment_proofs');
    }
};
