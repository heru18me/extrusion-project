<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('display_settings', function (Blueprint $table) {
            // Animation duration (seconds) for wall display ticker: 30=fast, 60=normal, 90=slow, 120=very slow
            $table->unsignedTinyInteger('ticker_speed')->default(60)->after('public_token');
        });
    }

    public function down(): void
    {
        Schema::table('display_settings', function (Blueprint $table) {
            $table->dropColumn('ticker_speed');
        });
    }
};
