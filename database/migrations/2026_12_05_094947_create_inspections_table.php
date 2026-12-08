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
        if (! Schema::hasTable('inspections')) {
            Schema::create('inspections', function (Blueprint $table): void {
                $table->increments('inspection_id');
                $table->string('title');
                $table->string('inspector_organization');
                $table->integer('inspection_year');
                $table->date('inspection_date');
                $table->date('expiry_date')->nullable();
                $table->string('status')->default('Passed');
                $table->text('notes')->nullable();
                $table->string('certificate_path')->nullable();
                $table->string('certificate_name')->nullable();
                $table->integer('uploaded_by')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
