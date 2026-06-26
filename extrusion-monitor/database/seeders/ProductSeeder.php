<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 2 produk contoh untuk development & testing.
     * Produk nyata (1000+ item) akan di-import via Excel oleh Admin setelah deploy.
     */
    public function run(): void
    {
        // customer_id = 1 → JAPACK'S INC. (dari CustomerSeeder)
        $jackpacks = Customer::where('name', "JAPACK'S INC.")->value('id');

        $products = [
            [
                'customer_id'     => $jackpacks,
                'item_name'       => 'CCB45',
                'revision'        => 'A',
                'layer'           => 2,
                'density'         => 0.90,
                'thickness'       => 28.0,
                'width'           => 650.0,
                'length_per_roll' => 7030.0,
                'plastic_type'    => 'PE',
                'is_active'       => true,
            ],
            [
                'customer_id'     => $jackpacks,
                'item_name'       => 'CCB70',
                'revision'        => 'A',
                'layer'           => 2,
                'density'         => 0.90,
                'thickness'       => 37.0,
                'width'           => 800.0,
                'length_per_roll' => 4130.0,
                'plastic_type'    => 'PE',
                'is_active'       => true,
            ],
        ];

        foreach ($products as $data) {
            Product::create($data);
        }

        $this->command->info('✅ ProductSeeder: 2 produk contoh seeded (CCB45, CCB70 — JAPACK\'S INC.).');
    }
}
