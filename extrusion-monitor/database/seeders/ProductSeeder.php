<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 5 produk contoh untuk development & testing.
     * Admin menambah produk nyata via aplikasi setelah deploy.
     */
    public function run(): void
    {
        $products = [
            [
                'item_name' => 'PE Film 25µm',
                'layer'     => 3,
                'density'   => 0.923,
                'thickness' => 25.0,
                'width'     => 1200.0,
                'is_active' => true,
            ],
            [
                'item_name' => 'PE Film 30µm',
                'layer'     => 3,
                'density'   => 0.923,
                'thickness' => 30.0,
                'width'     => 1400.0,
                'is_active' => true,
            ],
            [
                'item_name' => 'HDPE Bag 50µm',
                'layer'     => 1,
                'density'   => 0.955,
                'thickness' => 50.0,
                'width'     => 600.0,
                'is_active' => true,
            ],
            [
                'item_name' => 'Stretch Film 20µm',
                'layer'     => 5,
                'density'   => 0.918,
                'thickness' => 20.0,
                'width'     => 500.0,
                'is_active' => true,
            ],
            [
                'item_name' => 'Barrier Film 45µm',
                'layer'     => 7,
                'density'   => 0.930,
                'thickness' => 45.0,
                'width'     => 1000.0,
                'is_active' => true,
            ],
        ];

        foreach ($products as $productData) {
            Product::create($productData);
        }

        $this->command->info('✅ ProductSeeder: 5 produk contoh seeded');
    }
}
