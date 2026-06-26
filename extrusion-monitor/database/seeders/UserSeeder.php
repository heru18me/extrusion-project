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
     * 51 users: 3 Engineer (admin) + 48 operator.
     * Password semua: ext123
     * operator_number disimpan sebagai STRING — leading zeros terjaga.
     * Format: [operator_number, name, role, position, department]
     */
    public function run(): void
    {
        $password = Hash::make('ext123');

        // [operator_number, name, role, position, department]
        $users = [
            // === ENGINEERING (Admin) ===
            ['1818', 'YEN KAI',      'admin', 'Engineer', 'Engineering'],
            ['0404', 'MOHD AMIRUL',  'admin', 'Engineer', 'Engineering'],
            ['4088', 'HERU GUNAWAN', 'admin', 'Engineer', 'Engineering'],

            // === EXTRUSION 1 ===
            ['03948', 'Jeeva',                 'operator', 'Supervisor',           'Extrusion 1'],
            ['02362', 'Sanjay',                'operator', 'Supervisor',           'Extrusion 1'],
            ['03169', 'Sah Hira Lal',          'operator', 'Assistant Supervisor', 'Extrusion 1'],
            ['03500', 'Ripon',                 'operator', 'Assistant Supervisor', 'Extrusion 1'],
            ['03747', 'Moe Aung',              'operator', 'Assistant Supervisor', 'Extrusion 1'],
            ['03748', 'Kyaw Naing Win',        'operator', 'Operator',             'Extrusion 1'],
            ['03562', 'Yasin mia',             'operator', 'Operator',             'Extrusion 1'],
            ['04065', 'Asaduzaman',            'operator', 'Operator',             'Extrusion 1'],
            ['03749', 'Hla min aung',          'operator', 'Operator',             'Extrusion 1'],
            ['03276', 'Muhd Shaiful',          'operator', 'Operator',             'Extrusion 1'],
            ['03534', 'Md Monir',              'operator', 'Operator',             'Extrusion 1'],
            ['04123', 'Nay thet lin',          'operator', 'Operator',             'Extrusion 1'],
            ['02220', 'Peter',                 'operator', 'Operator',             'Extrusion 1'],
            ['04120', 'Niranjan',              'operator', 'Operator',             'Extrusion 1'],
            ['04029', 'Hem Narayan',           'operator', 'Operator',             'Extrusion 1'],
            ['04036', 'Bhatt Hari Datt',       'operator', 'Operator',             'Extrusion 1'],
            ['04048', 'Wai Yan Phyo',          'operator', 'Operator',             'Extrusion 1'],
            ['04116', 'Bimal',                 'operator', 'Operator',             'Extrusion 1'],
            ['03560', 'Md Alomgir Alom',       'operator', 'Operator',             'Extrusion 1'],
            ['03800', 'Saw Dah Flay See',      'operator', 'Operator',             'Extrusion 1'],
            ['03547', 'Shahin Shak',           'operator', 'Operator',             'Extrusion 1'],
            ['04117', 'Gagan',                 'operator', 'Operator',             'Extrusion 1'],
            ['03994', 'Kishun dev',            'operator', 'Operator',             'Extrusion 1'],
            ['03992', 'Rai Suren',             'operator', 'Operator',             'Extrusion 1'],
            ['03783', 'Than hein soe',         'operator', 'Operator',             'Extrusion 1'],
            ['03275', 'Mizanur',               'operator', 'Operator',             'Extrusion 1'],
            ['04034', 'Badal Prem Singh',      'operator', 'Operator',             'Extrusion 1'],
            ['03407', 'Naing win',             'operator', 'Operator',             'Extrusion 1'],
            ['04060', 'Aung zaw thein',        'operator', 'Operator',             'Extrusion 1'],
            ['04033', 'Devnarayan',            'operator', 'Operator',             'Extrusion 1'],
            ['02940', 'Soe Thu',               'operator', 'Operator',             'Extrusion 1'],
            ['04249', 'Mukhiya chandan kumar', 'operator', 'Operator',             'Extrusion 1'],
            ['04125', 'Phoe phyo aung',        'operator', 'Operator',             'Extrusion 1'],

            // === EXTRUSION 2 & 3 ===
            ['03745', 'NAY MYO',         'operator', 'Supervisor',           'Extrusion 2 & 3'],
            ['03286', 'BIKASH SAKAR',    'operator', 'Assistant Supervisor', 'Extrusion 2 & 3'],
            ['04096', 'SHANKAR SUNAR',   'operator', 'Assistant Supervisor', 'Extrusion 2 & 3'],
            ['04051', 'YAR HU KYAW',     'operator', 'Operator',             'Extrusion 2 & 3'],
            ['03775', 'CHAN DHA LAL',     'operator', 'Operator',             'Extrusion 2 & 3'],
            ['03810', 'JU SHWE HLWAY',   'operator', 'Operator',             'Extrusion 2 & 3'],
            ['04127', 'CHAUDHARI NIRAJ', 'operator', 'Operator',             'Extrusion 2 & 3'],
            ['04251', 'PREM SINGH',      'operator', 'Operator',             'Extrusion 2 & 3'],
            ['03153', 'RANA SANDIP',     'operator', 'Operator',             'Extrusion 2 & 3'],
            ['03548', 'MOHD ABDULLAH',   'operator', 'Operator',             'Extrusion 2 & 3'],
            ['03791', 'LIN LIN AUNG',    'operator', 'Operator',             'Extrusion 2 & 3'],
            ['03499', 'SHOHAN',          'operator', 'Operator',             'Extrusion 2 & 3'],
            ['03528', 'SANTOS MANDAL',   'operator', 'Operator',             'Extrusion 2 & 3'],
            ['04032', 'DHAMI PRAKASH',   'operator', 'Operator',             'Extrusion 2 & 3'],
            ['03247', 'THARU RAMESH',    'operator', 'Operator',             'Extrusion 2 & 3'],
        ];

        foreach ($users as [$operatorNumber, $name, $role, $position, $department]) {
            User::create([
                'operator_number' => (string) $operatorNumber,
                'name'            => $name,
                'role'            => $role,
                'position'        => $position,
                'department'      => $department,
                'password'        => $password,
                'date_joined'     => null,
                'is_active'       => true,
            ]);
        }

        $adminCount    = 3;
        $operatorCount = count($users) - $adminCount;
        $this->command->info("✅ UserSeeder: " . count($users) . " users seeded ({$adminCount} Engineer + {$operatorCount} operator). Password: ext123");
    }
}
