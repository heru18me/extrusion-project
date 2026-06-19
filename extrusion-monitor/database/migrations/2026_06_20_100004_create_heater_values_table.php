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
        Schema::create('heater_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('log_id')->constrained('machine_logs')->cascadeOnDelete();
            $table->foreignId('heater_config_id')->constrained('heater_configs')->restrictOnDelete();
            $table->float('temperature_celsius');
            $table->timestamps();

            // Indexes untuk query heater per log
            $table->index('log_id');
            $table->index('heater_config_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('heater_values');
    }
};
