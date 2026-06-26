<?php

namespace Database\Seeders;

use App\Models\Machine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HeaterConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * EXT1 + A20 → screw_name = null (single screw)
     * EXT2 A11,A12,A16,A17,A18,A21,A22 → screw_name = 'A-OUT'|'B-MID'|'C-INNER'
     * A6, C4 → dismantled, skip.
     * order_position resets to 1 for each screw group.
     */
    public function run(): void
    {
        // Lookup: machine_number → id
        $machineIds = Machine::pluck('id', 'machine_number')->toArray();

        // ── EXT1 + A20 — single screw (screw_name = null) ───────────────────
        $heaterMapExt1 = [
            'A3'    => ['C1', 'C2', 'AD', 'D1', 'D2'],
            'A4'    => ['C1', 'C2', 'AD', 'D1', 'D2'],
            'A5(a)' => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'A5(b)' => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            // A6 → dismantled, skip
            'A7'    => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J', 'D1', 'D2'],
            'A8'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'A9'    => ['C1', 'C2', 'C3', 'C4', 'AD', 'D1', 'D2'],
            'A10'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],

            'B1R'   => ['C1', 'C2', 'C3', 'AD', 'DHR', 'DR1', 'DR2'],
            'B1L'   => ['C1', 'C2', 'C3', 'AD', 'DHL', 'DL1', 'DL2'],
            'B2'    => ['C1', 'C2', 'AD', 'D1', 'D2'],
            'B3'    => ['C1', 'C2', 'AD', 'D1', 'D2'],
            'B4'    => ['C1', 'C2', 'AD', 'D1', 'D2'],
            'B5'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'B6'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'B7'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'B8'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'B9'    => ['C1', 'C2', 'AD', 'D1'],
            'B10'   => ['C1', 'C2', 'AD', 'D1'],
            'B11'   => ['C1', 'C2', 'AD', 'D1', 'D2'],
            'B12'   => ['C1', 'C2', 'AD', 'D1'],
            'B13'   => ['C1', 'C2', 'C3', 'C4', 'AD', 'D1', 'D2'],
            'B14'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],

            // C4 → dismantled, skip
            'C1'    => ['C1', 'C2', 'C3', 'C4', 'AD', 'D1', 'D2'],
            'C2'    => ['C1', 'C2', 'AD', 'D1', 'D2'],
            'C3'    => ['C1', 'C2', 'C3', 'AD', 'J', 'D1', 'D2'],
            'C5'    => ['C1', 'C2', 'AD', 'D1', 'D2'],
            'C6'    => ['C1', 'C2', 'C3', 'SC', 'AD', 'D1', 'D2'],
            'C7'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'C8'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'C9'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'C10'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'C11'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'C12'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'C13'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'C14'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],

            'D1'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D2'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D3'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D4'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D5'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D6'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D7'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D8'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D9'    => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D10'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D11'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D12'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D13'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D14'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D15'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],
            'D16'   => ['C1', 'C2', 'C3', 'AD', 'D1', 'D2'],

            // A20 — single screw EXT2 (screw_name = null)
            'A20'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J', 'D1', 'D2', 'D3', 'D4'],
        ];

        // ── EXT2 multi-screw ─────────────────────────────────────────────────
        $heaterMapExt2 = [
            'A11' => [
                'A-OUT'   => ['C1', 'C2', 'C3', 'AD', 'J'],
                'B-MID'   => ['C1', 'C2', 'C3', 'AD', 'J', 'CF', 'D1', 'D2', 'D3'],
                'C-INNER' => ['C1', 'C2', 'C3', 'AD', 'J'],
            ],
            'A12' => [
                'A-OUT'   => ['C1', 'C2', 'C3', 'AD', 'J'],
                'B-MID'   => ['C1', 'C2', 'C3', 'AD', 'J', 'CF', 'D1', 'D2', 'D3'],
                'C-INNER' => ['C1', 'C2', 'C3', 'AD', 'J'],
            ],
            'A16' => [
                'A-OUT'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],
                'B-MID'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J', 'D1', 'D2', 'D3', 'D4', 'D5'],
                'C-INNER' => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],
            ],
            'A17' => [
                'A-OUT'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],
                'B-MID'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J', 'D1', 'D2', 'D3', 'D4', 'D5'],
                'C-INNER' => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],
            ],
            'A18' => [
                'A-OUT'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],
                'B-MID'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J', 'D1', 'D2', 'D3', 'D4', 'D5'],
                'C-INNER' => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],
            ],
            'A21' => [
                'A-OUT'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],
                'B-MID'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J', 'D1', 'D2', 'D3', 'D4', 'D5'],
                'C-INNER' => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],
            ],
            'A22' => [
                'A-OUT'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],
                'B-MID'   => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J', 'D1', 'D2', 'D3', 'D4', 'D5'],
                'C-INNER' => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],
            ],
        ];

        $records = [];
        $now     = now();

        // Build EXT1 / single-screw records
        foreach ($heaterMapExt1 as $machineNumber => $zones) {
            if (!isset($machineIds[$machineNumber])) {
                $this->command->warn("⚠️  Mesin {$machineNumber} tidak ditemukan, skip.");
                continue;
            }

            foreach ($zones as $index => $zone) {
                $records[] = [
                    'machine_id'     => $machineIds[$machineNumber],
                    'screw_name'     => null,
                    'zone_name'      => $zone,
                    'order_position' => $index + 1,
                    'is_active'      => true,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];
            }
        }

        // Build EXT2 multi-screw records
        foreach ($heaterMapExt2 as $machineNumber => $screws) {
            if (!isset($machineIds[$machineNumber])) {
                $this->command->warn("⚠️  Mesin {$machineNumber} tidak ditemukan, skip.");
                continue;
            }

            foreach ($screws as $screwName => $zones) {
                foreach ($zones as $index => $zone) {
                    $records[] = [
                        'machine_id'     => $machineIds[$machineNumber],
                        'screw_name'     => $screwName,
                        'zone_name'      => $zone,
                        'order_position' => $index + 1,
                        'is_active'      => true,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ];
                }
            }
        }

        DB::table('heater_configs')->insert($records);

        $this->command->info('✅ HeaterConfigSeeder: ' . count($records) . ' heater configs seeded.');
    }
}
