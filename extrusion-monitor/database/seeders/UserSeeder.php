<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * 6 users: 1 admin + 5 operator.
     * Password semua: ext123
     * operator_number disimpan sebagai STRING — leading zeros terjaga.
     */
    public function run(): void
    {
        $users = [
            [
                'name'            => 'Heru Gunawan',
                'operator_number' => '0000', // string — leading zeros preserved
                'password'        => Hash::make('ext123'),
                'role'            => 'admin',
                'date_joined'     => '2022-01-01',
                'is_active'       => true,
            ],
            [
                'name'            => 'Nafsiah',
                'operator_number' => '849',
                'password'        => Hash::make('ext123'),
                'role'            => 'operator',
                'date_joined'     => '2023-01-15',
                'is_active'       => true,
            ],
            [
                'name'            => 'Budi Santoso',
                'operator_number' => '1001',
                'password'        => Hash::make('ext123'),
                'role'            => 'operator',
                'date_joined'     => '2023-03-10',
                'is_active'       => true,
            ],
            [
                'name'            => 'Candra Wijaya',
                'operator_number' => '1102',
                'password'        => Hash::make('ext123'),
                'role'            => 'operator',
                'date_joined'     => '2023-06-01',
                'is_active'       => true,
            ],
            [
                'name'            => 'Deni Kurniawan',
                'operator_number' => '1386',
                'password'        => Hash::make('ext123'),
                'role'            => 'operator',
                'date_joined'     => '2024-01-20',
                'is_active'       => true,
            ],
            [
                'name'            => 'Ahmad',
                'operator_number' => '1431',
                'password'        => Hash::make('ext123'),
                'role'            => 'operator',
                'date_joined'     => '2024-07-05',
                'is_active'       => true,
            ],
        ];

        foreach ($users as $userData) {
            User::create($userData);
        }

        $this->command->info('✅ UserSeeder: 6 users seeded (1 admin + 5 operator). Password: ext123');
    }
}
