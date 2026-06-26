<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 4 customers contoh — data nyata diinput Admin via aplikasi setelah deploy.
     */
    public function run(): void
    {
        $customers = [
            ['name' => "JAPACK'S INC.",       'is_active' => true],
            ['name' => 'STC COMPANY LIMITED',  'is_active' => true],
            ['name' => 'JMP HOLDING (AUS)',    'is_active' => true],
            ['name' => 'SMYJ PTY LTD (JMP)',   'is_active' => true],
        ];

        foreach ($customers as $data) {
            Customer::create($data);
        }

        $this->command->info('✅ CustomerSeeder: 4 customers seeded.');
    }
}
