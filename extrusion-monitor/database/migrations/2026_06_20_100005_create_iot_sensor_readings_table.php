<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Satu baris per mesin — ESP32 melakukan UPSERT setiap kirim data sensor.
     */
    public function up(): void
    {
        Schema::create('iot_sensor_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->unique()->constrained('machines')->cascadeOnDelete();
            $table->float('rpm')->nullable();         // dari sensor ESP32
            $table->float('line_speed')->nullable();  // dari sensor ESP32
            $table->float('blower_hz')->nullable();   // dari sensor ESP32 (jika ada)
            // Format: [{"zone":"C1","temp":180},{"zone":"C2","temp":175},...]
            $table->json('heater_data')->nullable();
            $table->timestamp('recorded_at');         // waktu terakhir ESP32 kirim
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iot_sensor_readings');
    }
};
