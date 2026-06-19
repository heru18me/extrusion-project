<?php

namespace Database\Seeders;

use App\Models\Machine;
use Illuminate\Database\Seeder;

class MachineSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 3 mesin contoh untuk development & testing.
     * Admin menambah 14 mesin nyata (A1–B6) via aplikasi setelah deploy.
     */
    public function run(): void
    {
        $machines = [
            [
                'machine_number' => 'A1',
                'max_rpm'        => 100.0,
                'max_line_speed' => 50.0,
                'max_blower_hz'  => 60.0,
                'die_head_size'  => 150.0,
                'input_mode'     => 'iot',    // pilot IoT — ESP32 terpasang
                'is_active'      => true,
            ],
            [
                'machine_number' => 'A2',
                'max_rpm'        => 100.0,
                'max_line_speed' => 50.0,
                'max_blower_hz'  => 60.0,
                'die_head_size'  => 150.0,
                'input_mode'     => 'manual',
                'is_active'      => true,
            ],
            [
                'machine_number' => 'B2',
                'max_rpm'        => 90.0,
                'max_line_speed' => 45.0,
                'max_blower_hz'  => 58.0,
                'die_head_size'  => 140.0,
                'input_mode'     => 'manual',
                'is_active'      => true,
            ],
        ];

        foreach ($machines as $machineData) {
            Machine::create($machineData);
        }

        $this->command->info('✅ MachineSeeder: 3 mesin contoh seeded (A1 IoT, A2 manual, B2 manual)');
    }
}
