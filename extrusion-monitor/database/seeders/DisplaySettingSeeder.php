<?php

namespace Database\Seeders;

use App\Models\DisplaySetting;
use Illuminate\Database\Seeder;

class DisplaySettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Buat satu baris default dengan id=1.
     * Konfigurasi monitor dinding fullscreen.
     */
    public function run(): void
    {
        DisplaySetting::create([
            'id'               => 1,
            'columns'          => 2,
            'interval_seconds' => 10,
            'auto_slide'       => true,
            'is_public'        => false,
            'public_token'     => null,
        ]);

        $this->command->info('✅ DisplaySettingSeeder: 1 baris default seeded (id=1, columns=2, interval=10s)');
    }
}
