<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Raw SQL — doctrine/dbal isn't installed, so Blueprint::change() is unavailable.
        // SQLite (used in tests) has no MODIFY COLUMN and doesn't enforce integer width by
        // declared type anyway (INTEGER affinity accepts any 64-bit value), so skip there.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE display_settings MODIFY ticker_speed SMALLINT UNSIGNED NOT NULL DEFAULT 120');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE display_settings MODIFY ticker_speed TINYINT UNSIGNED NOT NULL DEFAULT 60');
        }
    }
};
