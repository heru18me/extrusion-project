<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Machine;
use App\Models\MachineLog;
use App\Models\Product;
use App\Models\User;
use App\Services\CalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LogPrecisionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $operator;
    private Machine $machine;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'            => 'Admin User',
            'operator_number' => '9001',
            'password'        => bcrypt('password123'),
            'role'            => 'admin',
            'position'        => 'Engineer',
            'department'      => 'Engineering',
            'is_active'       => true,
        ]);

        $this->operator = User::create([
            'name'            => 'Operator User',
            'operator_number' => '9002',
            'password'        => bcrypt('password123'),
            'role'            => 'operator',
            'position'        => 'Operator',
            'department'      => 'Extrusion 1',
            'is_active'       => true,
        ]);

        $this->machine = Machine::create([
            'machine_number' => 'A1',
            'max_rpm' => 100.0,
            'max_line_speed' => 50.0,
            'max_blower_hz' => 60.0,
            'die_head_size' => 150.0,
            'is_active' => true,
            'input_mode' => 'manual',
        ]);

        $customer = Customer::create(['name' => 'Test Customer', 'is_active' => true]);

        // Product: density=0.923, thickness=25, width=1200
        $this->product = Product::create([
            'customer_id' => $customer->id,
            'item_name'   => 'PE Film 25µm',
            'revision'    => 'A',
            'layer'       => 3,
            'density'     => 0.923,
            'thickness'   => 25.0,
            'width'       => 1200.0,
            'is_active'   => true,
        ]);
    }

    /**
     * Test CalculationService rounds values correctly.
     */
    public function test_calculation_service_rounds_values_correctly(): void
    {
        $service = new CalculationService();

        // 1. Output = (3 * 0.923 * 25 * 1200 * 60 * 32.5432) / 1,000,000 = 162.20181744
        // Rounded to 2 decimals → 162.20 (represented as float 162.2)
        $output = $service->calculateOutput(
            layer: 3,
            density: 0.923,
            thickness: 25.0,
            width: 1200.0,
            lineSpeed: 32.5432
        );
        $this->assertEquals(162.20, $output);

        // 2. Yield = 162.2 / 75.4567 = 2.149577...
        // Rounded to 3 decimals → 2.150 (represented as float 2.15)
        $yield = $service->calculateYield(162.20, 75.4567);
        $this->assertEquals(2.150, $yield);

        // 3. BUR = (1200.0 / 150.0) * 0.6368 = 5.0944
        // Rounded to 3 decimals → 5.094
        $bur = $service->calculateBUR(1200.0, null, 150.0);
        $this->assertEquals(5.094, $bur);
    }

    /**
     * Test storing a log rounds database values.
     */
    public function test_store_log_rounds_database_values(): void
    {
        Event::fake();

        Sanctum::actingAs($this->operator);

        // High precision values submitted
        $payload = [
            'machine_id' => $this->machine->id,
            'operator_id' => $this->operator->id,
            'product_id' => $this->product->id,
            'shift' => 1,
            'machine_status' => true,
            'rpm' => 75.4567,
            'line_speed' => 32.5432,
            'blower_hz' => 45.1234,
            'stabilizer_size' => null,
            'output_kg_hr' => 162.20181744, // Expected rounded: 162.2
            'yield_value' => 2.149577,       // Expected rounded: 2.15
            'bur_value' => 5.0944,           // Expected rounded: 5.094
            'logged_at' => now()->toIso8601String(),
        ];

        $response = $this->postJson('/api/v1/logs', $payload);

        $response->assertStatus(201);

        // Verify stored in DB with correct rounding
        $this->assertDatabaseHas('machine_logs', [
            'machine_id' => $this->machine->id,
            'output_kg_hr' => 162.2,
            'yield_value' => 2.15,
            'bur_value' => 5.094,
        ]);
    }

    /**
     * Test returned API responses apply precision rounding.
     */
    public function test_returned_api_responses_round_values(): void
    {
        // Setup direct DB insert with high precision values to ensure DB floating issues are handled in response
        $log = MachineLog::create([
            'machine_id' => $this->machine->id,
            'operator_id' => $this->operator->id,
            'product_id' => $this->product->id,
            'shift' => 1,
            'machine_status' => true,
            'rpm' => 75.4567,
            'line_speed' => 32.5432,
            'blower_hz' => 45.1234,
            'stabilizer_size' => null,
            'output_kg_hr' => 162.3920952,
            'yield_value' => 2.152123,
            'bur_value' => 5.0944,
            'snapshot_max_rpm' => 100.0,
            'snapshot_max_speed' => 50.0,
            'snapshot_max_blower' => 60.0,
            'snapshot_die_head' => 150.0,
            'logged_at' => now(),
        ]);

        // Test GET /api/v1/logs (admin index)
        Sanctum::actingAs($this->admin);
        $response = $this->getJson('/api/v1/logs');
        $response->assertStatus(200);

        $data = $response->json('data.0');
        $this->assertEquals(162.39, $data['output_kg_hr']);
        $this->assertEquals(2.152, $data['yield_value']);
        $this->assertEquals(5.094, $data['bur_value']);
        
        // rpm_pct = 75.4567 / 100 * 100 = 75.4567% -> rounded: 75.46%
        // speed_pct = 32.5432 / 50 * 100 = 65.0864% -> rounded: 65.09%
        // blower_pct = 45.1234 / 60 * 100 = 75.20566% -> rounded: 75.21%
        $this->assertEquals(75.46, $data['rpm_pct']);
        $this->assertEquals(65.09, $data['speed_pct']);
        $this->assertEquals(75.21, $data['blower_pct']);

        // Test GET /api/v1/logs/yield/{machine_id}
        Sanctum::actingAs($this->operator);
        $responseYield = $this->getJson("/api/v1/logs/yield/{$this->machine->id}");
        $responseYield->assertStatus(200);

        $yieldData = $responseYield->json('data.0');
        $this->assertEquals(2.152, $yieldData['yield_value']);
    }
}
