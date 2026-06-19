<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 6 users: 1 admin + 5 operator. Password semua: Password123
     */
    public function run(): void
    {
        $users = [
            [
                'name'            => 'Super Admin',
                'email'           => 'admin@extrusion.com',
                'password'        => Hash::make('Password123'),
                'operator_number' => null,
                'role'            => 'admin',
                'date_joined'     => '2022-01-01',
                'is_active'       => true,
            ],
            [
                'name'            => 'Ahmad Fauzi',
                'email'           => 'ahmad@extrusion.com',
                'password'        => Hash::make('Password123'),
                'operator_number' => 'OP001',
                'role'            => 'operator',
                'date_joined'     => '2023-01-15',
                'is_active'       => true,
            ],
            [
                'name'            => 'Budi Santoso',
                'email'           => 'budi@extrusion.com',
                'password'        => Hash::make('Password123'),
                'operator_number' => 'OP002',
                'role'            => 'operator',
                'date_joined'     => '2023-03-10',
                'is_active'       => true,
            ],
            [
                'name'            => 'Candra Wijaya',
                'email'           => 'candra@extrusion.com',
                'password'        => Hash::make('Password123'),
                'operator_number' => 'OP003',
                'role'            => 'operator',
                'date_joined'     => '2023-06-01',
                'is_active'       => true,
            ],
            [
                'name'            => 'Deni Kurniawan',
                'email'           => 'deni@extrusion.com',
                'password'        => Hash::make('Password123'),
                'operator_number' => 'OP004',
                'role'            => 'operator',
                'date_joined'     => '2024-01-20',
                'is_active'       => true,
            ],
            [
                'name'            => 'Eko Prasetyo',
                'email'           => 'eko@extrusion.com',
                'password'        => Hash::make('Password123'),
                'operator_number' => 'OP005',
                'role'            => 'operator',
                'date_joined'     => '2024-07-05',
                'is_active'       => true,
            ],
        ];

        foreach ($users as $userData) {
            User::create($userData);
        }

        $this->command->info('✅ UserSeeder: 6 users seeded (1 admin + 5 operator)');
    }
}
