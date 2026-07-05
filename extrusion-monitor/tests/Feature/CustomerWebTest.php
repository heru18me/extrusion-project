<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerWebTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/customers');

        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_customers_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/customers');

        $response->assertStatus(200);
    }

    public function test_admin_can_add_a_customer(): void
    {
        $response = $this->actingAs($this->admin)->post('/customers', [
            'name' => 'Test Co',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('customers', ['name' => 'Test Co']);
    }

    public function test_validation_fails_when_name_is_empty(): void
    {
        $response = $this->actingAs($this->admin)->post('/customers', [
            'name' => '',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_admin_can_update_a_customer(): void
    {
        $customer = Customer::create(['name' => 'Old Name', 'is_active' => true]);

        $response = $this->actingAs($this->admin)->put("/customers/{$customer->id}", [
            'name' => 'New Name',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => 'New Name']);
    }

    public function test_admin_can_toggle_customer_active_status(): void
    {
        $customer = Customer::create(['name' => 'Test Co', 'is_active' => true]);

        $response = $this->actingAs($this->admin)->patch("/customers/{$customer->id}/toggle");

        $response->assertRedirect();
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'is_active' => false]);
    }

    public function test_operator_cannot_access_customers_page(): void
    {
        $response = $this->actingAs($this->operator)->get('/customers');

        $response->assertStatus(403);
    }
}
