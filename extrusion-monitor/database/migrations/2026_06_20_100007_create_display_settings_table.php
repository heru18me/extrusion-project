<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Satu baris saja (id=1) — konfigurasi monitor dinding fullscreen.
     */
    public function up(): void
    {
        Schema::create('display_settings', function (Blueprint $table) {
            $table->id(); // selalu 1
            $table->tinyInteger('columns')->default(2);      // kolom grid fullscreen (1–4)
            $table->integer('interval_seconds')->default(10); // detik antar slide (5–60)
            $table->boolean('auto_slide')->default(true);
            $table->boolean('is_public')->default(false);    // aktifkan display token
            $table->string('public_token')->nullable();      // token untuk /display/{token}
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('display_settings');
    }
};
