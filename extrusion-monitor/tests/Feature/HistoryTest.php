<?php

namespace Tests\Feature;

use App\Models\Machine;
use App\Models\MachineLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Machine $machineA;
    private Machine $machineB;
    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'            => 'Admin User',
            'operator_number' => '0001',
            'password'        => bcrypt('ext123'),
            'role'            => 'admin',
            'position'        => 'Engineer',
            'department'      => 'Engineering',
            'is_active'       => true,
        ]);

        $this->operator = User::create([
            'name'            => 'Operator User',
            'operator_number' => '0002',
            'password'        => bcrypt('ext123'),
            'role'            => 'operator',
            'position'        => 'Operator',
            'department'      => 'Extrusion 1',
            'is_active'       => true,
        ]);

        $this->machineA = Machine::create([
            'machine_number' => 'A1',
            'max_rpm'        => 100.0,
            'max_line_speed' => 50.0,
            'max_blower_hz'  => 60.0,
            'die_head_size'  => 150.0,
            'is_active'      => true,
            'input_mode'     => 'manual',
        ]);

        $this->machineB = Machine::create([
            'machine_number' => 'B1',
            'max_rpm'        => 100.0,
            'max_line_speed' => 50.0,
            'max_blower_hz'  => 60.0,
            'die_head_size'  => 150.0,
            'is_active'      => true,
            'input_mode'     => 'manual',
        ]);
    }

    private function createLog(array $overrides = []): MachineLog
    {
        return MachineLog::create(array_merge([
            'machine_id'          => $this->machineA->id,
            'operator_id'         => $this->operator->id,
            'shift'               => 1,
            'machine_status'      => true,
            'rpm'                 => 50.0,
            'line_speed'          => 25.0,
            'blower_hz'           => 30.0,
            'snapshot_max_rpm'    => 100,
            'snapshot_max_speed'  => 50,
            'snapshot_max_blower' => 60,
            'snapshot_die_head'   => 150,
            'logged_at'           => now(),
        ], $overrides));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/history');

        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_history_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/history');

        $response->assertStatus(200);
    }

    public function test_history_page_shows_default_seven_day_date_range(): void
    {
        $response = $this->actingAs($this->admin)->get('/history');

        $response->assertStatus(200);
        $response->assertViewHas('filters', function (array $filters) {
            return $filters['date_from'] === now()->subDays(6)->toDateString()
                && $filters['date_to'] === now()->toDateString();
        });
    }

    public function test_filter_by_machine_id_returns_only_logs_for_that_machine(): void
    {
        $this->createLog(['machine_id' => $this->machineA->id]);
        $this->createLog(['machine_id' => $this->machineB->id]);

        $response = $this->actingAs($this->admin)->get('/history?machine_id=' . $this->machineA->id);

        $response->assertStatus(200);
        $response->assertViewHas('logs', function ($logs) {
            return $logs->total() === 1
                && $logs->first()->machine_id === $this->machineA->id;
        });
    }

    public function test_filter_by_shift_returns_only_logs_for_that_shift(): void
    {
        $this->createLog(['shift' => 1]);
        $this->createLog(['shift' => 2]);

        $response = $this->actingAs($this->admin)->get('/history?shift=2');

        $response->assertStatus(200);
        $response->assertViewHas('logs', function ($logs) {
            return $logs->total() === 1
                && $logs->first()->shift === 2;
        });
    }

    public function test_filter_by_date_range_returns_only_logs_within_range(): void
    {
        $this->createLog(['logged_at' => now()->subDays(10)]);
        $inRange = $this->createLog(['logged_at' => now()->subDays(2)]);

        $response = $this->actingAs($this->admin)->get(
            '/history?date_from=' . now()->subDays(5)->toDateString() . '&date_to=' . now()->toDateString()
        );

        $response->assertStatus(200);
        $response->assertViewHas('logs', function ($logs) use ($inRange) {
            return $logs->total() === 1
                && $logs->first()->id === $inRange->id;
        });
    }

    public function test_empty_state_shown_when_no_records_match_filters(): void
    {
        $this->createLog(['machine_id' => $this->machineA->id]);

        $response = $this->actingAs($this->admin)->get('/history?machine_id=' . $this->machineB->id);

        $response->assertStatus(200);
        $response->assertSee('No records found for the selected period');
    }
}
