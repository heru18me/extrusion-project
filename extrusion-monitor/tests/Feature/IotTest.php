<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\IotSensorReading;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IotTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $operator;
    private Machine $machine;
    private Machine $otherMachine;
    private string $plainToken;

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

        $this->machine = Machine::create([
            'machine_number' => 'A3',
            'max_rpm'        => 100.0,
            'max_line_speed' => 50.0,
            'max_blower_hz'  => 60.0,
            'die_head_size'  => 150.0,
            'is_active'      => true,
            'input_mode'     => 'iot',
        ]);

        $this->otherMachine = Machine::create([
            'machine_number' => 'B10',
            'max_rpm'        => 100.0,
            'max_line_speed' => 50.0,
            'max_blower_hz'  => 60.0,
            'die_head_size'  => 150.0,
            'is_active'      => true,
            'input_mode'     => 'iot',
        ]);

        $this->plainToken = 'dt_' . str_repeat('a', 32);

        DeviceToken::create([
            'machine_id'   => $this->machine->id,
            'name'         => 'ESP32 A3',
            'token'        => DeviceToken::hashToken($this->plainToken),
            'is_active'    => true,
            'created_at'   => now(),
        ]);
    }

    private function readingPayload(): array
    {
        return [
            'rpm'         => 75.5,
            'line_speed'  => 32.0,
            'blower_hz'   => 45.0,
            'heater_data' => [
                ['zone' => 'C1', 'temp' => 180.0],
                ['zone' => 'C2', 'temp' => 185.0],
            ],
            'recorded_at' => '2025-01-15T08:29:55Z',
        ];
    }

    // ── POST /api/v1/iot/readings/{machine_id} ──────────────────────────────

    public function test_valid_token_and_data_stores_reading(): void
    {
        $response = $this->postJson(
            "/api/v1/iot/readings/{$this->machine->id}",
            $this->readingPayload(),
            ['X-Device-Token' => $this->plainToken]
        );

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Sensor data saved successfully.']);

        $this->assertDatabaseHas('iot_sensor_readings', [
            'machine_id' => $this->machine->id,
            'rpm'        => 75.5,
            'line_speed' => 32.0,
            'blower_hz'  => 45.0,
        ]);

        $this->assertSame(1, IotSensorReading::where('machine_id', $this->machine->id)->count());
    }

    public function test_second_post_upserts_same_row(): void
    {
        $this->postJson(
            "/api/v1/iot/readings/{$this->machine->id}",
            $this->readingPayload(),
            ['X-Device-Token' => $this->plainToken]
        )->assertStatus(200);

        $updatedPayload = array_merge($this->readingPayload(), [
            'rpm'         => 90.0,
            'recorded_at' => '2025-01-15T09:00:00Z',
        ]);

        $response = $this->postJson(
            "/api/v1/iot/readings/{$this->machine->id}",
            $updatedPayload,
            ['X-Device-Token' => $this->plainToken]
        );

        $response->assertStatus(200);

        $this->assertSame(1, IotSensorReading::where('machine_id', $this->machine->id)->count());
        $this->assertDatabaseHas('iot_sensor_readings', [
            'machine_id' => $this->machine->id,
            'rpm'        => 90.0,
        ]);
    }

    public function test_invalid_token_returns_401(): void
    {
        $response = $this->postJson(
            "/api/v1/iot/readings/{$this->machine->id}",
            $this->readingPayload(),
            ['X-Device-Token' => 'dt_totally_wrong_token']
        );

        $response->assertStatus(401);
    }

    public function test_missing_token_returns_401(): void
    {
        $response = $this->postJson(
            "/api/v1/iot/readings/{$this->machine->id}",
            $this->readingPayload()
        );

        $response->assertStatus(401);
    }

    public function test_token_for_wrong_machine_returns_403(): void
    {
        $response = $this->postJson(
            "/api/v1/iot/readings/{$this->otherMachine->id}",
            $this->readingPayload(),
            ['X-Device-Token' => $this->plainToken]
        );

        $response->assertStatus(403);
    }

    public function test_missing_recorded_at_returns_422(): void
    {
        $payload = $this->readingPayload();
        unset($payload['recorded_at']);

        $response = $this->postJson(
            "/api/v1/iot/readings/{$this->machine->id}",
            $payload,
            ['X-Device-Token' => $this->plainToken]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['recorded_at']);
    }

    // ── GET /api/v1/iot/readings/latest/{machine_id} ────────────────────────

    public function test_admin_can_get_latest_reading(): void
    {
        IotSensorReading::create([
            'machine_id'  => $this->machine->id,
            'rpm'         => 75.5,
            'line_speed'  => 32.0,
            'blower_hz'   => 45.0,
            'heater_data' => [
                ['zone' => 'C1', 'temp' => 180.0],
                ['zone' => 'C2', 'temp' => 185.0],
            ],
            'recorded_at' => '2025-01-15T08:29:55Z',
        ]);

        Sanctum::actingAs($this->admin);

        $response = $this->getJson("/api/v1/iot/readings/latest/{$this->machine->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'machine_id',
                'machine_number',
                'rpm',
                'line_speed',
                'blower_hz',
                'heater_data',
                'recorded_at',
            ],
        ]);
        $response->assertJson([
            'data' => [
                'machine_id'     => $this->machine->id,
                'machine_number' => 'A3',
                'rpm'            => 75.5,
                'line_speed'     => 32.0,
                'blower_hz'      => 45.0,
            ],
        ]);
    }

    public function test_operator_can_get_latest_reading(): void
    {
        IotSensorReading::create([
            'machine_id'  => $this->machine->id,
            'rpm'         => 75.5,
            'line_speed'  => 32.0,
            'blower_hz'   => 45.0,
            'heater_data' => [
                ['zone' => 'C1', 'temp' => 180.0],
            ],
            'recorded_at' => '2025-01-15T08:29:55Z',
        ]);

        Sanctum::actingAs($this->operator);

        $response = $this->getJson("/api/v1/iot/readings/latest/{$this->machine->id}");

        $response->assertStatus(200);
    }

    public function test_machine_with_no_reading_returns_404(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson("/api/v1/iot/readings/latest/{$this->otherMachine->id}");

        $response->assertStatus(404);
        $response->assertJson(['message' => 'No sensor data available for this machine.']);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson("/api/v1/iot/readings/latest/{$this->machine->id}");

        $response->assertStatus(401);
    }
}
