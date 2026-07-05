<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductWebTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->customer = Customer::create(['name' => 'Test Co', 'is_active' => true]);
    }

    private function createProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'customer_id'     => $this->customer->id,
            'item_name'       => 'Test Item',
            'revision'        => 'A',
            'layer'           => 3,
            'density'         => 0.92,
            'thickness'       => 50.0,
            'width'           => 300.0,
            'length_per_roll' => 1000.0,
            'plastic_type'    => 'PE',
            'is_active'       => true,
        ], $overrides));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/products');

        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_products_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/products');

        $response->assertStatus(200);
    }

    public function test_admin_can_filter_products_by_customer(): void
    {
        $otherCustomer = Customer::create(['name' => 'Other Co', 'is_active' => true]);
        $this->createProduct(['item_name' => 'Item A']);
        $this->createProduct(['customer_id' => $otherCustomer->id, 'item_name' => 'Item B']);

        $response = $this->actingAs($this->admin)->get('/products?customer_id=' . $this->customer->id);

        $response->assertStatus(200);
        $response->assertViewHas('products', function ($products) {
            return $products->total() === 1
                && $products->first()->customer_id === $this->customer->id;
        });
    }

    public function test_admin_can_add_a_product(): void
    {
        $response = $this->actingAs($this->admin)->post('/products', [
            'customer_id'     => $this->customer->id,
            'item_name'       => 'New Item',
            'revision'        => 'A',
            'layer'           => 3,
            'density'         => 0.92,
            'thickness'       => 50.0,
            'width'           => 300.0,
            'length_per_roll' => 1000.0,
            'plastic_type'    => 'PE',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('products', ['item_name' => 'New Item']);
    }

    public function test_admin_can_update_a_product(): void
    {
        $product = $this->createProduct();

        $response = $this->actingAs($this->admin)->put("/products/{$product->id}", [
            'customer_id'     => $this->customer->id,
            'item_name'       => 'Updated Item',
            'revision'        => 'B',
            'layer'           => 3,
            'density'         => 0.92,
            'thickness'       => 50.0,
            'width'           => 300.0,
            'length_per_roll' => 1000.0,
            'plastic_type'    => 'PE',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'item_name' => 'Updated Item', 'revision' => 'B']);
    }

    public function test_admin_can_toggle_product_active_status(): void
    {
        $product = $this->createProduct(['is_active' => true]);

        $response = $this->actingAs($this->admin)->patch("/products/{$product->id}/toggle");

        $response->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);
    }
}
