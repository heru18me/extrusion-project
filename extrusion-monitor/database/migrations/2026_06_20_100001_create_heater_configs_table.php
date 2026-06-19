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
        Schema::create('heater_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->string('zone_name'); // C1, C2, C3, C4, C5, AD, J, D1, D2, D3, D4, D5
            $table->integer('order_position');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Index untuk query performa
            $table->index(['machine_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('heater_configs');
    }
};
