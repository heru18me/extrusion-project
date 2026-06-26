<?php

namespace Database\Seeders;

use App\Models\Machine;
use Illuminate\Database\Seeder;

class MachineSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * 62 mesin: 60 aktif + 2 dismantled (A6, C4).
     * IoT pilot: A3 dan B10.
     * max_rpm, max_line_speed, max_blower_hz → default 0, Admin set via aplikasi.
     * Format: [machine_number, die_head_size, is_active, input_mode]
     */
    public function run(): void
    {
        $machines = [
            // === GRUP A — EXT1 ===
            ['A3',    150, true,  'iot'],    // IoT pilot EXT1
            ['A4',    180, true,  'manual'],
            ['A5(a)', 120, true,  'manual'],
            ['A5(b)', 120, true,  'manual'],
            ['A6',    120, false, 'manual'], // dismantled
            ['A7',    125, true,  'manual'],
            ['A8',    180, true,  'manual'],
            ['A9',    180, true,  'manual'],
            ['A10',   100, true,  'manual'],

            // === GRUP A — EXT2 ===
            ['A11',   120, true,  'manual'],
            ['A12',   150, true,  'manual'],
            ['A16',   400, true,  'manual'],
            ['A17',   180, true,  'manual'],
            ['A18',   300, true,  'manual'],
            ['A20',   200, true,  'manual'],
            ['A21',   300, true,  'manual'],
            ['A22',   300, true,  'manual'],

            // === GRUP B ===
            ['B1R',   100, true,  'manual'],
            ['B1L',   100, true,  'manual'],
            ['B2',     60, true,  'manual'],
            ['B3',     80, true,  'manual'],
            ['B4',     80, true,  'manual'],
            ['B5',     80, true,  'manual'],
            ['B6',    100, true,  'manual'],
            ['B7',     80, true,  'manual'],
            ['B8',     80, true,  'manual'],
            ['B9',     60, true,  'manual'],
            ['B10',    60, true,  'iot'],    // IoT pilot EXT1
            ['B11',    60, true,  'manual'],
            ['B12',    55, true,  'manual'],
            ['B13',   100, true,  'manual'],
            ['B14',   100, true,  'manual'],

            // === GRUP C ===
            ['C1',    100, true,  'manual'],
            ['C2',    100, true,  'manual'],
            ['C3',     80, true,  'manual'],
            ['C4',     60, false, 'manual'], // dismantled
            ['C5',    100, true,  'manual'],
            ['C6',    100, true,  'manual'],
            ['C7',     60, true,  'manual'],
            ['C8',     60, true,  'manual'],
            ['C9',    120, true,  'manual'],
            ['C10',   120, true,  'manual'],
            ['C11',   120, true,  'manual'],
            ['C12',   100, true,  'manual'],
            ['C13',   100, true,  'manual'],
            ['C14',   100, true,  'manual'],

            // === GRUP D ===
            ['D1',     80, true,  'manual'],
            ['D2',     80, true,  'manual'],
            ['D3',     80, true,  'manual'],
            ['D4',     80, true,  'manual'],
            ['D5',     80, true,  'manual'],
            ['D6',     60, true,  'manual'],
            ['D7',     80, true,  'manual'],
            ['D8',     80, true,  'manual'],
            ['D9',     60, true,  'manual'],
            ['D10',    80, true,  'manual'],
            ['D11',    80, true,  'manual'],
            ['D12',    80, true,  'manual'],
            ['D13',    80, true,  'manual'],
            ['D14',    80, true,  'manual'],
            ['D15',    80, true,  'manual'],
            ['D16',    80, true,  'manual'],
        ];

        foreach ($machines as [$machineNumber, $dieHeadSize, $isActive, $inputMode]) {
            Machine::create([
                'machine_number' => $machineNumber,
                'die_head_size'  => $dieHeadSize,
                'is_active'      => $isActive,
                'input_mode'     => $inputMode,
                'max_rpm'        => 0,
                'max_line_speed' => 0,
                'max_blower_hz'  => 0,
            ]);
        }

        $total     = count($machines);
        $active    = count(array_filter($machines, fn($m) => $m[2] === true));
        $iot       = count(array_filter($machines, fn($m) => $m[3] === 'iot'));
        $this->command->info("✅ MachineSeeder: {$total} mesin seeded ({$active} aktif, 2 dismantled, {$iot} IoT).");
    }
}
