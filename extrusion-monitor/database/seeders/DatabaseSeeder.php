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
            CustomerSeeder::class,
            MachineSeeder::class,
            HeaterConfigSeeder::class,  // bergantung pada MachineSeeder
            ProductSeeder::class,       // bergantung pada CustomerSeeder
            DisplaySettingSeeder::class,
            MachineLogSeeder::class,    // bergantung pada MachineSeeder, UserSeeder, CustomerSeeder
        ]);

        $this->command->newLine();
        $this->command->info('🎉 Semua seeder selesai! Jalankan verifikasi:');
        $this->command->line('   php artisan tinker');
        $this->command->line('   User::count();           // 51');
        $this->command->line('   Machine::count();        // 62');
        $this->command->line('   Customer::count();       // 4');
        $this->command->line('   Product::count();        // 2');
        $this->command->line('   DisplaySetting::count(); // 1');
    }
}
