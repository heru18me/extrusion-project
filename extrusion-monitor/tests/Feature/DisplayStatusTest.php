<?php

namespace Tests\Feature;

use App\Models\DisplaySetting;
use App\Models\Machine;
use App\Models\MachineLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisplayStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_token_returns_status_data(): void
    {
        $settings = DisplaySetting::singleton();
        $token = $settings->generatePublicToken();

        $machine = Machine::create([
            'machine_number' => 'A3',
            'max_rpm'        => 100,
            'max_line_speed' => 50,
            'max_blower_hz'  => 60,
            'die_head_size'  => 150,
            'is_active'      => true,
            'input_mode'     => 'iot',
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
            'machine_id'          => $machine->id,
            'operator_id'         => $operator->id,
            'shift'               => 1,
            'machine_status'      => true,
            'snapshot_max_rpm'    => 100,
            'snapshot_max_speed'  => 50,
            'snapshot_max_blower' => 60,
            'snapshot_die_head'   => 150,
            'logged_at'           => now(),
        ]);

        $response = $this->getJson("/api/v1/display/status?token={$token}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'groups' => [
                    'A' => [
                        [
                            'machine_id',
                            'machine_number',
                            'machine_status',
                            'input_mode',
                            'last_logged_at',
                            'last_updated_human',
                            'operator_name',
                            'off_note',
                        ],
                    ],
                ],
                'summary' => ['online', 'offline', 'no_data', 'total'],
            ],
        ]);
        $response->assertJsonPath('data.summary.online', 1);
        $response->assertJsonPath('data.summary.total', 1);
    }

    public function test_invalid_token_returns_401(): void
    {
        DisplaySetting::singleton()->generatePublicToken();

        $response = $this->getJson('/api/v1/display/status?token=not-a-real-token');

        $response->assertStatus(401);
        $response->assertJson(['message' => 'Invalid or expired display token.']);
    }

    public function test_is_public_false_returns_401(): void
    {
        $settings = DisplaySetting::singleton();
        $token = $settings->generatePublicToken();
        $settings->update(['is_public' => false]);

        $response = $this->getJson("/api/v1/display/status?token={$token}");

        $response->assertStatus(401);
        $response->assertJson(['message' => 'Invalid or expired display token.']);
    }

    public function test_missing_token_returns_401(): void
    {
        DisplaySetting::singleton()->generatePublicToken();

        $response = $this->getJson('/api/v1/display/status');

        $response->assertStatus(401);
        $response->assertJson(['message' => 'Invalid or expired display token.']);
    }
}
