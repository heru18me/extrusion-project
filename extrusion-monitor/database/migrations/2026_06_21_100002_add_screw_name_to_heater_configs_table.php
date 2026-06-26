<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('heater_configs', function (Blueprint $table) {
            $table->string('screw_name')->nullable()->after('machine_id');
        });
    }

    public function down(): void
    {
        Schema::table('heater_configs', function (Blueprint $table) {
            $table->dropColumn('screw_name');
        });
    }
};
