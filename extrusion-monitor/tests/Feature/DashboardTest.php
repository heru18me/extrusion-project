<?php

namespace Tests\Feature;

use App\Models\Machine;
use App\Models\MachineLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'            => 'Heru Gunawan',
            'operator_number' => '4088',
            'password'        => bcrypt('ext123'),
            'role'            => 'admin',
            'position'        => 'Engineer',
            'department'      => 'Engineering',
            'is_active'       => true,
        ]);
    }

    public function test_admin_sees_dashboard_with_machine_data(): void
    {
        $machineA3 = Machine::create([
            'machine_number' => 'A3',
            'max_rpm'        => 100,
            'max_line_speed' => 50,
            'max_blower_hz'  => 60,
            'die_head_size'  => 150,
            'is_active'      => true,
            'input_mode'     => 'iot',
        ]);

        // No log at all → should render as NO DATA
        Machine::create([
            'machine_number' => 'B1R',
            'max_rpm'        => 0,
            'max_line_speed' => 0,
            'max_blower_hz'  => 0,
            'die_head_size'  => 100,
            'is_active'      => true,
            'input_mode'     => 'manual',
        ]);

        // Dismantled machine — must never appear
        Machine::create([
            'machine_number' => 'A6',
            'max_rpm'        => 0,
            'max_line_speed' => 0,
            'max_blower_hz'  => 0,
            'die_head_size'  => 120,
            'is_active'      => false,
            'input_mode'     => 'manual',
        ]);

        $operator = User::create([
            'name'            => 'Jeeva',
            'operator_number' => '03948',
            'password'        => bcrypt('ext123'),
            'role'            => 'operator',
            'position'        => 'Supervisor',
            'department'      => 'Extrusion 1',
            'is_active'       => true,
        ]);

        MachineLog::create([
            'machine_id'          => $machineA3->id,
            'operator_id'         => $operator->id,
            'shift'               => 1,
            'machine_status'      => true,
            'snapshot_max_rpm'    => 100,
            'snapshot_max_speed'  => 50,
            'snapshot_max_blower' => 60,
            'snapshot_die_head'   => 150,
            'logged_at'           => now(),
        ]);

        $response = $this->actingAs($this->admin)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('A3');
        $response->assertSee('B1R');
        $response->assertDontSee('A6');
        $response->assertSee('ONLINE');
        $response->assertSee('NO DATA');

        $response->assertViewHas('summary', function (array $summary) {
            return $summary['online'] === 1
                && $summary['offline'] === 0
                && $summary['no_data'] === 1
                && $summary['total'] === 2;
        });
    }
}
