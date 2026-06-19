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
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('machine_number')->unique(); // A1–B6
            $table->float('max_rpm')->default(0);         // harus > 0 sebelum dipakai
            $table->float('max_line_speed')->default(0);  // harus > 0 sebelum dipakai
            $table->float('max_blower_hz')->default(0);   // harus > 0 sebelum dipakai
            $table->float('die_head_size')->default(0);   // mm, harus > 0 sebelum dipakai
            $table->boolean('is_active')->default(true);
            $table->enum('input_mode', ['manual', 'iot'])->default('manual'); // ubah via Setting
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
