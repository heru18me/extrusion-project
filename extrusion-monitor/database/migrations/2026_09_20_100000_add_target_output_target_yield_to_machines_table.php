<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('machines', function (Blueprint $table) {
            $table->float('target_output_per_shift')->nullable()->after('die_head_size');
            $table->float('target_yield')->nullable()->after('target_output_per_shift');
        });
    }

    public function down(): void
    {
        Schema::table('machines', function (Blueprint $table) {
            $table->dropColumn(['target_output_per_shift', 'target_yield']);
        });
    }
};
