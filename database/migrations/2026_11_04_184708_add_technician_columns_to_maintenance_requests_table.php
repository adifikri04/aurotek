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
        Schema::table('maintenance_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('maintenance_requests', 'technician_notes')) {
                $table->text('technician_notes')->nullable();
            }
            if (! Schema::hasColumn('maintenance_requests', 'technician_id')) {
                $table->integer('technician_id')->nullable();
            }
            if (! Schema::hasColumn('maintenance_requests', 'completed_at')) {
                $table->timestamp('completed_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropColumn(['technician_notes', 'technician_id', 'completed_at']);
        });
    }
};
