<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserWebTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/users');

        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_users_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/users');

        $response->assertStatus(200);
    }

    public function test_admin_can_add_a_user(): void
    {
        $response = $this->actingAs($this->admin)->post('/users', [
            'name'                  => 'New Operator',
            'operator_number'       => '1234',
            'role'                  => 'operator',
            'position'              => 'Operator',
            'department'            => 'Extrusion 1',
            'password'              => 'ext123',
            'password_confirmation' => 'ext123',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['operator_number' => '1234', 'name' => 'New Operator']);
    }

    public function test_validation_fails_when_operator_number_already_exists(): void
    {
        User::factory()->create(['operator_number' => '5555']);

        $response = $this->actingAs($this->admin)->post('/users', [
            'name'                  => 'Duplicate',
            'operator_number'       => '5555',
            'role'                  => 'operator',
            'position'              => 'Operator',
            'department'            => 'Extrusion 1',
            'password'              => 'ext123',
            'password_confirmation' => 'ext123',
        ]);

        $response->assertSessionHasErrors('operator_number');
    }

    public function test_admin_can_update_a_user(): void
    {
        $user = User::factory()->create(['role' => 'operator', 'is_active' => true]);

        $response = $this->actingAs($this->admin)->put("/users/{$user->id}", [
            'name'            => 'Updated Name',
            'operator_number' => $user->operator_number,
            'role'            => 'operator',
            'position'        => 'Supervisor',
            'department'      => 'Extrusion 2 & 3',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated Name', 'position' => 'Supervisor']);
    }

    public function test_admin_can_toggle_user_active_status(): void
    {
        $user = User::factory()->create(['role' => 'operator', 'is_active' => true]);

        $response = $this->actingAs($this->admin)->patch("/users/{$user->id}/toggle");

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);
    }

    public function test_admin_can_reset_a_user_password(): void
    {
        $user = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $oldPassword = $user->password;

        $response = $this->actingAs($this->admin)->post("/users/{$user->id}/reset-password", [
            'password'              => 'newpass1',
            'password_confirmation' => 'newpass1',
        ]);

        $response->assertRedirect();
        $user->refresh();
        $this->assertNotSame($oldPassword, $user->password);
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $response = $this->actingAs($this->admin)->delete("/users/{$this->admin->id}");

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_can_delete_another_user(): void
    {
        $user = User::factory()->create(['role' => 'operator', 'is_active' => true]);

        $response = $this->actingAs($this->admin)->delete("/users/{$user->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
