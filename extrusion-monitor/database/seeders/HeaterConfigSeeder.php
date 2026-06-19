<?php

namespace Database\Seeders;

use App\Models\HeaterConfig;
use App\Models\Machine;
use Illuminate\Database\Seeder;

class HeaterConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Konfigurasi zona heater untuk 3 mesin contoh.
     * Zona dipilih dari daftar lengkap: C1 C2 C3 C4 C5 AD J D1 D2 D3 D4 D5
     */
    public function run(): void
    {
        $zoneMap = [
            // A1: 9 zona (mesin besar dengan IoT)
            'A1' => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J', 'D1', 'D2'],

            // A2: 7 zona (mesin menengah)
            'A2' => ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J'],

            // B2: 5 zona (mesin kecil)
            'B2' => ['C1', 'C2', 'AD', 'D1', 'D2'],
        ];

        foreach ($zoneMap as $machineNumber => $zones) {
            $machine = Machine::where('machine_number', $machineNumber)->first();

            if (!$machine) {
                $this->command->warn("⚠️  Mesin {$machineNumber} tidak ditemukan, skip.");
                continue;
            }

            foreach ($zones as $index => $zone) {
                HeaterConfig::create([
                    'machine_id'     => $machine->id,
                    'zone_name'      => $zone,
                    'order_position' => $index + 1,
                    'is_active'      => true,
                ]);
            }

            $count = count($zones);
            $this->command->line("   → Mesin {$machineNumber}: {$count} zona heater");
        }

        $total = 9 + 7 + 5; // = 21
        $this->command->info("✅ HeaterConfigSeeder: {$total} heater configs seeded (A1:9, A2:7, B2:5)");
    }
}
