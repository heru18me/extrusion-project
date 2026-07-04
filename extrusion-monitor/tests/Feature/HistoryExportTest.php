<?php

namespace Tests\Feature;

use App\Models\Machine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Machine $machine;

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

        $this->machine = Machine::create([
            'machine_number' => 'A1',
            'max_rpm'        => 100.0,
            'max_line_speed' => 50.0,
            'max_blower_hz'  => 60.0,
            'die_head_size'  => 150.0,
            'is_active'      => true,
            'input_mode'     => 'manual',
        ]);
    }

    public function test_admin_can_export_pdf_with_valid_date_range(): void
    {
        $response = $this->actingAs($this->admin)->get('/history/export/pdf?date_from=2025-01-01&date_to=2025-01-31');

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_export_excel_with_valid_date_range(): void
    {
        $response = $this->actingAs($this->admin)->get('/history/export/excel?date_from=2025-01-01&date_to=2025-01-31');

        $response->assertStatus(200);
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
    }

    public function test_export_with_range_over_31_days_redirects_with_error(): void
    {
        // 2025-01-01 to 2025-02-02 is a 32-day span (exceeds 31 days)
        $response = $this->actingAs($this->admin)->get('/history/export/pdf?date_from=2025-01-01&date_to=2025-02-02');

        $response->assertRedirect();
        $response->assertSessionHasErrors('export');
    }

    public function test_export_without_dates_redirects_with_error(): void
    {
        $response = $this->actingAs($this->admin)->get('/history/export/pdf');

        $response->assertRedirect();
        $response->assertSessionHasErrors('export');
    }

    public function test_guest_cannot_access_export_routes(): void
    {
        $pdfResponse = $this->get('/history/export/pdf?date_from=2025-01-01&date_to=2025-01-31');
        $pdfResponse->assertRedirect('/login');

        $excelResponse = $this->get('/history/export/excel?date_from=2025-01-01&date_to=2025-01-31');
        $excelResponse->assertRedirect('/login');
    }
}
