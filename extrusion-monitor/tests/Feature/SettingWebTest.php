<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\HeaterConfig;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingWebTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Machine $machine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->machine = Machine::create([
            'machine_number' => 'X1',
            'max_rpm'        => 100,
            'max_line_speed' => 50,
            'max_blower_hz'  => 60,
            'die_head_size'  => 200,
            'input_mode'     => 'manual',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/settings');

        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_settings_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/settings');

        $response->assertStatus(200);
    }

    public function test_admin_can_add_a_machine(): void
    {
        $response = $this->actingAs($this->admin)->post('/settings', [
            'machine_number' => 'X2',
            'max_rpm'        => 120,
            'max_line_speed' => 60,
            'max_blower_hz'  => 70,
            'die_head_size'  => 220,
            'input_mode'     => 'manual',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('machines', ['machine_number' => 'X2']);
    }

    public function test_admin_can_update_a_machine(): void
    {
        $response = $this->actingAs($this->admin)->put("/settings/{$this->machine->id}", [
            'machine_number' => 'X1',
            'max_rpm'        => 150,
            'max_line_speed' => 55,
            'max_blower_hz'  => 65,
            'die_head_size'  => 210,
            'input_mode'     => 'iot',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('machines', ['id' => $this->machine->id, 'max_rpm' => 150, 'input_mode' => 'iot']);
    }

    public function test_admin_can_toggle_machine_active_status(): void
    {
        $response = $this->actingAs($this->admin)->patch("/settings/{$this->machine->id}/toggle");

        $response->assertRedirect();
        $this->assertDatabaseHas('machines', ['id' => $this->machine->id, 'is_active' => false]);
    }

    public function test_admin_can_view_heater_zones_page_for_a_machine(): void
    {
        $response = $this->actingAs($this->admin)->get("/settings/{$this->machine->id}/heater");

        $response->assertStatus(200);
    }

    public function test_admin_can_add_a_heater_zone(): void
    {
        $response = $this->actingAs($this->admin)->post("/settings/{$this->machine->id}/heater", [
            'zone_name'      => 'C1',
            'order_position' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('heater_configs', [
            'machine_id' => $this->machine->id,
            'zone_name'  => 'C1',
        ]);
    }

    public function test_admin_can_toggle_heater_zone_status(): void
    {
        $heaterConfig = HeaterConfig::create([
            'machine_id'     => $this->machine->id,
            'screw_name'     => null,
            'zone_name'      => 'C1',
            'order_position' => 1,
            'is_active'      => true,
        ]);

        $response = $this->actingAs($this->admin)->patch("/settings/{$heaterConfig->id}/heater/toggle");

        $response->assertRedirect();
        $this->assertDatabaseHas('heater_configs', ['id' => $heaterConfig->id, 'is_active' => false]);
    }

    public function test_admin_can_view_iot_token_page_for_a_machine(): void
    {
        $response = $this->actingAs($this->admin)->get("/settings/{$this->machine->id}/iot");

        $response->assertStatus(200);
    }

    public function test_admin_can_generate_an_iot_token(): void
    {
        $response = $this->actingAs($this->admin)->post("/settings/{$this->machine->id}/iot", [
            'name' => 'ESP32 X1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('plain_token');
        $this->assertDatabaseHas('device_tokens', [
            'machine_id' => $this->machine->id,
            'name'       => 'ESP32 X1',
            'is_active'  => true,
        ]);
    }

    public function test_admin_can_revoke_an_iot_token(): void
    {
        $deviceToken = DeviceToken::create([
            'machine_id' => $this->machine->id,
            'name'       => 'ESP32 X1',
            'token'      => DeviceToken::hashToken('plaintoken'),
            'is_active'  => true,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->patch("/settings/{$deviceToken->id}/iot/revoke");

        $response->assertRedirect();
        $this->assertDatabaseHas('device_tokens', ['id' => $deviceToken->id, 'is_active' => false]);
    }
}
