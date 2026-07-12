<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Machine;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MachineLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Generate dummy machine logs untuk 30 hari terakhir — dipakai untuk mengisi
     * chart dashboard (7-day trend, status donut, utilitas bulan ini).
     * Insert only — tidak truncate tabel machine_logs.
     */
    public function run(): void
    {
        $machines = Machine::where('is_active', true)->get([
            'id', 'max_rpm', 'max_line_speed', 'max_blower_hz', 'die_head_size',
        ]);
        $userIds = User::where('is_active', true)->pluck('id')->all();
        $customerIds = Customer::where('is_active', true)->pluck('id')->all();

        $offNotes = [
            'Maintenance rutin',
            'Ganti material',
            'Menunggu order',
            'Setting mesin',
            'Trouble screw',
        ];

        $now = Carbon::now();
        $rows = [];
        $totalInserted = 0;

        for ($dayOffset = 29; $dayOffset >= 0; $dayOffset--) {
            $day = Carbon::today()->subDays($dayOffset);

            foreach ($machines as $machine) {
                if (mt_rand(1, 100) > 70) {
                    continue; // 30% chance: no log this day
                }

                $isOn = mt_rand(1, 100) <= 80;
                $hour = mt_rand(7, 15);
                $loggedAt = $day->copy()->setTime($hour, mt_rand(0, 59), mt_rand(0, 59));
                $shift = $hour < 15 ? 1 : 2;

                $rows[] = [
                    'machine_id' => $machine->id,
                    'operator_id' => $userIds[array_rand($userIds)],
                    'product_id' => null,
                    'customer_id' => $isOn ? $customerIds[array_rand($customerIds)] : null,
                    'shift' => $shift,
                    'machine_status' => $isOn,
                    'off_note' => $isOn ? null : $offNotes[array_rand($offNotes)],
                    'rpm' => $isOn ? $this->randomFloat(15, 45, 1) : null,
                    'line_speed' => $isOn ? $this->randomFloat(8, 28, 1) : null,
                    'blower_hz' => $isOn ? $this->randomFloat(20, 50, 1) : null,
                    'stabilizer_size' => $isOn ? $this->randomFloat(200, 600, 0) : null,
                    'output_kg_hr' => $isOn ? $this->randomFloat(8, 22, 2) : null,
                    'yield_value' => $isOn ? $this->randomFloat(0.012, 0.045, 3) : null,
                    'bur_value' => $isOn ? $this->randomFloat(1.8, 3.2, 2) : null,
                    'snapshot_max_rpm' => $machine->max_rpm,
                    'snapshot_max_speed' => $machine->max_line_speed,
                    'snapshot_max_blower' => $machine->max_blower_hz,
                    'snapshot_die_head' => $machine->die_head_size,
                    'logged_at' => $loggedAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) >= 100) {
                    DB::table('machine_logs')->insert($rows);
                    $totalInserted += count($rows);
                    $rows = [];
                }
            }
        }

        if (! empty($rows)) {
            DB::table('machine_logs')->insert($rows);
            $totalInserted += count($rows);
        }

        $this->command->info("✅ MachineLogSeeder: {$totalInserted} machine logs seeded (30 hari terakhir).");
    }

    private function randomFloat(float $min, float $max, int $decimals): float
    {
        $factor = 10 ** $decimals;

        return round(mt_rand((int) round($min * $factor), (int) round($max * $factor)) / $factor, $decimals);
    }
}
