<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Urutan penting — seeder belakang bergantung pada seeder sebelumnya.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            MachineSeeder::class,
            HeaterConfigSeeder::class,  // bergantung pada MachineSeeder
            ProductSeeder::class,
            DisplaySettingSeeder::class,
        ]);

        $this->command->newLine();
        $this->command->info('🎉 Semua seeder selesai! Jalankan verifikasi:');
        $this->command->line('   php artisan tinker');
        $this->command->line('   User::count();           // 6');
        $this->command->line('   Machine::count();        // 3');
        $this->command->line('   HeaterConfig::count();   // 21');
        $this->command->line('   Product::count();        // 5');
        $this->command->line('   DisplaySetting::count(); // 1');
    }
}
