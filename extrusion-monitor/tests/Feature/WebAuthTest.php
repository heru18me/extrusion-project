<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $operator;
    private User $inactiveAdmin;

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

        $this->operator = User::create([
            'name'            => 'Jeeva',
            'operator_number' => '03948',
            'password'        => bcrypt('ext123'),
            'role'            => 'operator',
            'position'        => 'Supervisor',
            'department'      => 'Extrusion 1',
            'is_active'       => true,
        ]);

        $this->inactiveAdmin = User::create([
            'name'            => 'Inactive Admin',
            'operator_number' => '9999',
            'password'        => bcrypt('ext123'),
            'role'            => 'admin',
            'position'        => 'Engineer',
            'department'      => 'Engineering',
            'is_active'       => false,
        ]);
    }

    public function test_admin_can_login_and_reach_dashboard(): void
    {
        $response = $this->post('/login', [
            'operator_number' => '4088',
            'password'        => 'ext123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $dashboard = $this->actingAs($this->admin)->get('/dashboard');
        $dashboard->assertStatus(200);
    }

    public function test_operator_role_is_rejected_with_error(): void
    {
        $response = $this->post('/login', [
            'operator_number' => '03948',
            'password'        => 'ext123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('operator_number');
        $this->assertGuest();

        $errors = session('errors');
        $this->assertStringContainsString(
            "don't have permission",
            $errors->first('operator_number')
        );
    }

    public function test_inactive_admin_is_rejected(): void
    {
        $response = $this->post('/login', [
            'operator_number' => '9999',
            'password'        => 'ext123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('operator_number');
        $this->assertGuest();
    }

    public function test_wrong_password_shows_error(): void
    {
        $response = $this->post('/login', [
            'operator_number' => '4088',
            'password'        => 'wrongpassword',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('operator_number');
        $this->assertGuest();

        $errors = session('errors');
        $this->assertStringContainsString(
            'Invalid operator number or password',
            $errors->first('operator_number')
        );
    }

    public function test_guest_visiting_dashboard_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_logout_redirects_to_login(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
