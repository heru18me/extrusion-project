# SEEDER_DATA.md — Data Awal (Seeders)

> **Versi 1.4** — Updated: Real machine data (54 mesin), real heater config, real employees, customers table.

---

## ⚠️ Catatan Penting

Seeder ini menyediakan **data nyata dari CSV** untuk development dan production awal.
- Mesin & heater → dari file `HEATER_EXT1.csv`
- Operator → dari file `LIST_Employee.csv`
- Customer → diinput manual oleh Admin via aplikasi setelah deploy
- Produk → import via Excel/CSV oleh Admin (1000+ item)

---

## 👤 UserSeeder

```php
// password semua: ext123
// Format: [operator_number, name, role, position, department, date_joined]

// === ENGINEERING (Admin) ===
['1818', 'YEN KAI',       'admin', 'Engineer', 'Engineering', null],
['0404', 'MOHD AMIRUL',   'admin', 'Engineer', 'Engineering', null],
['4088', 'HERU GUNAWAN',  'admin', 'Engineer', 'Engineering', null],

// === EXTRUSION 1 ===
['03948', 'Jeeva',                  'operator', 'Supervisor',           'Extrusion 1', null],
['02362', 'Sanjay',                 'operator', 'Supervisor',           'Extrusion 1', null],
['03169', 'Sah Hira Lal',           'operator', 'Assistant Supervisor', 'Extrusion 1', null],
['03500', 'Ripon',                  'operator', 'Assistant Supervisor', 'Extrusion 1', null],
['03747', 'Moe Aung',               'operator', 'Assistant Supervisor', 'Extrusion 1', null],
['03748', 'Kyaw Naing Win',         'operator', 'Operator',             'Extrusion 1', null],
['03562', 'Yasin mia',              'operator', 'Operator',             'Extrusion 1', null],
['04065', 'Asaduzaman',             'operator', 'Operator',             'Extrusion 1', null],
['03749', 'Hla min aung',           'operator', 'Operator',             'Extrusion 1', null],
['03276', 'Muhd Shaiful',           'operator', 'Operator',             'Extrusion 1', null],
['03534', 'Md Monir',               'operator', 'Operator',             'Extrusion 1', null],
['04123', 'Nay thet lin',           'operator', 'Operator',             'Extrusion 1', null],
['02220', 'Peter',                  'operator', 'Operator',             'Extrusion 1', null],
['04120', 'Niranjan',               'operator', 'Operator',             'Extrusion 1', null],
['04029', 'Hem Narayan',            'operator', 'Operator',             'Extrusion 1', null],
['04036', 'Bhatt Hari Datt',        'operator', 'Operator',             'Extrusion 1', null],
['04048', 'Wai Yan Phyo',           'operator', 'Operator',             'Extrusion 1', null],
['04116', 'Bimal',                  'operator', 'Operator',             'Extrusion 1', null],
['03560', 'Md Alomgir Alom',        'operator', 'Operator',             'Extrusion 1', null],
['03800', 'Saw Dah Flay See',       'operator', 'Operator',             'Extrusion 1', null],
['03547', 'Shahin Shak',            'operator', 'Operator',             'Extrusion 1', null],
['04117', 'Gagan',                  'operator', 'Operator',             'Extrusion 1', null],
['03994', 'Kishun dev',             'operator', 'Operator',             'Extrusion 1', null],
['03992', 'Rai Suren',              'operator', 'Operator',             'Extrusion 1', null],
['03783', 'Than hein soe',          'operator', 'Operator',             'Extrusion 1', null],
['03275', 'Mizanur',                'operator', 'Operator',             'Extrusion 1', null],
['04034', 'Badal Prem Singh',       'operator', 'Operator',             'Extrusion 1', null],
['03407', 'Naing win',              'operator', 'Operator',             'Extrusion 1', null],
['04060', 'Aung zaw thein',         'operator', 'Operator',             'Extrusion 1', null],
['04033', 'Devnarayan',             'operator', 'Operator',             'Extrusion 1', null],
['02940', 'Soe Thu',                'operator', 'Operator',             'Extrusion 1', null],
['04249', 'Mukhiya chandan kumar',  'operator', 'Operator',             'Extrusion 1', null],
['04125', 'Phoe phyo aung',         'operator', 'Operator',             'Extrusion 1', null],

// === EXTRUSION 2 & 3 ===
['03745', 'NAY MYO',        'operator', 'Supervisor',           'Extrusion 2 & 3', null],
['03286', 'BIKASH SAKAR',   'operator', 'Assistant Supervisor', 'Extrusion 2 & 3', null],
['04096', 'SHANKAR SUNAR',  'operator', 'Assistant Supervisor', 'Extrusion 2 & 3', null],
['04051', 'YAR HU KYAW',    'operator', 'Operator',             'Extrusion 2 & 3', null],
['03775', 'CHAN DHA LAL',    'operator', 'Operator',             'Extrusion 2 & 3', null],
['03810', 'JU SHWE HLWAY',  'operator', 'Operator',             'Extrusion 2 & 3', null],
['04127', 'CHAUDHARI NIRAJ','operator', 'Operator',             'Extrusion 2 & 3', null],
['04251', 'PREM SINGH',     'operator', 'Operator',             'Extrusion 2 & 3', null],
['03153', 'RANA SANDIP',    'operator', 'Operator',             'Extrusion 2 & 3', null],
['03548', 'MOHD ABDULLAH',  'operator', 'Operator',             'Extrusion 2 & 3', null],
['03791', 'LIN LIN AUNG',   'operator', 'Operator',             'Extrusion 2 & 3', null],
['03499', 'SHOHAN',         'operator', 'Operator',             'Extrusion 2 & 3', null],
['03528', 'SANTOS MANDAL',  'operator', 'Operator',             'Extrusion 2 & 3', null],
['04032', 'DHAMI PRAKASH',  'operator', 'Operator',             'Extrusion 2 & 3', null],
['03247', 'THARU RAMESH',   'operator', 'Operator',             'Extrusion 2 & 3', null],
```

> Total: 3 admin + 48 operator = **51 users**
> date_joined diisi null untuk sekarang — Admin update via aplikasi

---

## 🏭 MachineSeeder — 62 Mesin

```php
// Format: [machine_number, die_head_size, is_active, input_mode]
// max_rpm, max_line_speed, max_blower_hz → default 0, Admin set via aplikasi
// IoT pilot: A3 dan B10

$machines = [
    // === GRUP A — EXT1 ===
    ['A3',    150, true,  'iot'],    // IoT pilot EXT1
    ['A4',    180, true,  'manual'],
    ['A5(a)', 120, true,  'manual'],
    ['A5(b)', 120, true,  'manual'],
    ['A6',    120, false, 'manual'], // dismantled
    ['A7',    125, true,  'manual'],
    ['A8',    180, true,  'manual'],
    ['A9',    180, true,  'manual'],
    ['A10',   100, true,  'manual'],

    // === GRUP A — EXT2 ===
    ['A11',   120, true,  'manual'],
    ['A12',   150, true,  'manual'],
    ['A16',   400, true,  'manual'],
    ['A17',   180, true,  'manual'],
    ['A18',   300, true,  'manual'],
    ['A20',   200, true,  'manual'],
    ['A21',   300, true,  'manual'],
    ['A22',   300, true,  'manual'],

    // === GRUP B ===
    ['B1R',   100, true,  'manual'],
    ['B1L',   100, true,  'manual'],
    ['B2',     60, true,  'manual'],
    ['B3',     80, true,  'manual'],
    ['B4',     80, true,  'manual'],
    ['B5',     80, true,  'manual'],
    ['B6',    100, true,  'manual'],
    ['B7',     80, true,  'manual'],
    ['B8',     80, true,  'manual'],
    ['B9',     60, true,  'manual'],
    ['B10',    60, true,  'iot'],    // IoT pilot EXT1
    ['B11',    60, true,  'manual'],
    ['B12',    55, true,  'manual'],
    ['B13',   100, true,  'manual'],
    ['B14',   100, true,  'manual'],

    // === GRUP C ===
    ['C1',    100, true,  'manual'],
    ['C2',    100, true,  'manual'],
    ['C3',     80, true,  'manual'],
    ['C4',     60, false, 'manual'],   // dismantled
    ['C5',    100, true,  'manual'],
    ['C6',    100, true,  'manual'],
    ['C7',     60, true,  'manual'],
    ['C8',     60, true,  'manual'],
    ['C9',    120, true,  'manual'],
    ['C10',   120, true,  'manual'],
    ['C11',   120, true,  'manual'],
    ['C12',   100, true,  'manual'],
    ['C13',   100, true,  'manual'],
    ['C14',   100, true,  'manual'],

    // === GRUP D ===
    ['D1',     80, true,  'manual'],
    ['D2',     80, true,  'manual'],
    ['D3',     80, true,  'manual'],
    ['D4',     80, true,  'manual'],
    ['D5',     80, true,  'manual'],
    ['D6',     60, true,  'manual'],
    ['D7',     80, true,  'manual'],
    ['D8',     80, true,  'manual'],
    ['D9',     60, true,  'manual'],
    ['D10',    80, true,  'manual'],
    ['D11',    80, true,  'manual'],
    ['D12',    80, true,  'manual'],
    ['D13',    80, true,  'manual'],
    ['D14',    80, true,  'manual'],
    ['D15',    80, true,  'manual'],
    ['D16',    80, true,  'manual'],
];
```

---

## 🔥 HeaterConfigSeeder

```php
// EXT1 machines — single screw (screw_name = null)
// Format: machine_number => [zone1, zone2, ...]

$heaterMapExt1 = [
    'A3'    => ['C1','C2','AD','D1','D2'],
    'A4'    => ['C1','C2','AD','D1','D2'],
    'A5(a)' => ['C1','C2','C3','AD','D1','D2'],
    'A5(b)' => ['C1','C2','C3','AD','D1','D2'],
    // A6 → skip (dismantled)
    'A7'    => ['C1','C2','C3','C4','C5','AD','J','D1','D2'],
    'A8'    => ['C1','C2','C3','AD','D1','D2'],
    'A9'    => ['C1','C2','C3','C4','AD','D1','D2'],
    'A10'   => ['C1','C2','C3','AD','D1','D2'],

    'B1R'   => ['C1','C2','C3','AD','DHR','DR1','DR2'],
    'B1L'   => ['C1','C2','C3','AD','DHL','DL1','DL2'],
    'B2'    => ['C1','C2','AD','D1','D2'],
    'B3'    => ['C1','C2','AD','D1','D2'],
    'B4'    => ['C1','C2','AD','D1','D2'],
    'B5'    => ['C1','C2','C3','AD','D1','D2'],
    'B6'    => ['C1','C2','C3','AD','D1','D2'],
    'B7'    => ['C1','C2','C3','AD','D1','D2'],
    'B8'    => ['C1','C2','C3','AD','D1','D2'],
    'B9'    => ['C1','C2','AD','D1'],
    'B10'   => ['C1','C2','AD','D1'],
    'B11'   => ['C1','C2','AD','D1','D2'],
    'B12'   => ['C1','C2','AD','D1'],
    'B13'   => ['C1','C2','C3','C4','AD','D1','D2'],
    'B14'   => ['C1','C2','C3','AD','D1','D2'],

    // C4 → skip (dismantled)
    'C1'    => ['C1','C2','C3','C4','AD','D1','D2'],
    'C2'    => ['C1','C2','AD','D1','D2'],
    'C3'    => ['C1','C2','C3','AD','J','D1','D2'],
    'C5'    => ['C1','C2','AD','D1','D2'],
    'C6'    => ['C1','C2','C3','SC','AD','D1','D2'],
    'C7'    => ['C1','C2','C3','AD','D1','D2'],
    'C8'    => ['C1','C2','C3','AD','D1','D2'],
    'C9'    => ['C1','C2','C3','AD','D1','D2'],
    'C10'   => ['C1','C2','C3','AD','D1','D2'],
    'C11'   => ['C1','C2','C3','AD','D1','D2'],
    'C12'   => ['C1','C2','C3','AD','D1','D2'],
    'C13'   => ['C1','C2','C3','AD','D1','D2'],
    'C14'   => ['C1','C2','C3','AD','D1','D2'],

    'D1'    => ['C1','C2','C3','AD','D1','D2'],
    'D2'    => ['C1','C2','C3','AD','D1','D2'],
    'D3'    => ['C1','C2','C3','AD','D1','D2'],
    'D4'    => ['C1','C2','C3','AD','D1','D2'],
    'D5'    => ['C1','C2','C3','AD','D1','D2'],
    'D6'    => ['C1','C2','C3','AD','D1','D2'],
    'D7'    => ['C1','C2','C3','AD','D1','D2'],
    'D8'    => ['C1','C2','C3','AD','D1','D2'],
    'D9'    => ['C1','C2','C3','AD','D1','D2'],
    'D10'   => ['C1','C2','C3','AD','D1','D2'],
    'D11'   => ['C1','C2','C3','AD','D1','D2'],
    'D12'   => ['C1','C2','C3','AD','D1','D2'],
    'D13'   => ['C1','C2','C3','AD','D1','D2'],
    'D14'   => ['C1','C2','C3','AD','D1','D2'],
    'D15'   => ['C1','C2','C3','AD','D1','D2'],
    'D16'   => ['C1','C2','C3','AD','D1','D2'],

    // A20 — single screw EXT2 (screw_name = null)
    'A20'   => ['C1','C2','C3','C4','C5','AD','J','D1','D2','D3','D4'],
];

// EXT2 machines — multi-screw
// Format: machine_number => [ screw_name => [zones] ]

$heaterMapExt2 = [
    'A11' => [
        'A-OUT'   => ['C1','C2','C3','AD','J'],
        'B-MID'   => ['C1','C2','C3','AD','J','CF','D1','D2','D3'],
        'C-INNER' => ['C1','C2','C3','AD','J'],
    ],
    'A12' => [
        'A-OUT'   => ['C1','C2','C3','AD','J'],
        'B-MID'   => ['C1','C2','C3','AD','J','CF','D1','D2','D3'],
        'C-INNER' => ['C1','C2','C3','AD','J'],
    ],
    'A16' => [
        'A-OUT'   => ['C1','C2','C3','C4','C5','AD','J'],
        'B-MID'   => ['C1','C2','C3','C4','C5','AD','J','D1','D2','D3','D4','D5'],
        'C-INNER' => ['C1','C2','C3','C4','C5','AD','J'],
    ],
    'A17' => [
        'A-OUT'   => ['C1','C2','C3','C4','C5','AD','J'],
        'B-MID'   => ['C1','C2','C3','C4','C5','AD','J','D1','D2','D3','D4','D5'],
        'C-INNER' => ['C1','C2','C3','C4','C5','AD','J'],
    ],
    'A18' => [
        'A-OUT'   => ['C1','C2','C3','C4','C5','AD','J'],
        'B-MID'   => ['C1','C2','C3','C4','C5','AD','J','D1','D2','D3','D4','D5'],
        'C-INNER' => ['C1','C2','C3','C4','C5','AD','J'],
    ],
    'A21' => [
        'A-OUT'   => ['C1','C2','C3','C4','C5','AD','J'],
        'B-MID'   => ['C1','C2','C3','C4','C5','AD','J','D1','D2','D3','D4','D5'],
        'C-INNER' => ['C1','C2','C3','C4','C5','AD','J'],
    ],
    'A22' => [
        'A-OUT'   => ['C1','C2','C3','C4','C5','AD','J'],
        'B-MID'   => ['C1','C2','C3','C4','C5','AD','J','D1','D2','D3','D4','D5'],
        'C-INNER' => ['C1','C2','C3','C4','C5','AD','J'],
    ],
];

// Seeder logic:
// EXT1 → foreach $heaterMapExt1 as $machineNumber => $zones
//         HeaterConfig::create([screw_name => null, zone_name => $zone, ...])
//
// EXT2 → foreach $heaterMapExt2 as $machineNumber => $screws
//         foreach $screws as $screwName => $zones
//           HeaterConfig::create([screw_name => $screwName, zone_name => $zone, ...])
```

---

## 🏢 CustomerSeeder — Contoh awal

```php
// Hanya contoh — data customer nyata diinput Admin via aplikasi
[
    ['name' => "JAPACK'S INC.",      'is_active' => true],
    ['name' => 'STC COMPANY LIMITED','is_active' => true],
    ['name' => 'JMP HOLDING (AUS)',  'is_active' => true],
    ['name' => 'SMYJ PTY LTD (JMP)', 'is_active' => true],
]
```

---

## 📦 ProductSeeder

```php
// Produk nyata akan di-import via Excel (1000+ item)
// Seeder hanya berisi 2 contoh untuk development/testing

[
    [
        'customer_id'     => 1, // JAPACK'S INC.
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
        'customer_id'     => 1, // JAPACK'S INC.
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
]
```

---

## 🖥️ DisplaySettingSeeder

```php
DisplaySetting::create([
    'id'               => 1,
    'columns'          => 2,
    'interval_seconds' => 10,
    'auto_slide'       => true,
    'is_public'        => false,
    'public_token'     => null,
]);
```

---

## 🗂️ DatabaseSeeder.php

```php
public function run(): void
{
    $this->call([
        UserSeeder::class,
        CustomerSeeder::class,
        MachineSeeder::class,
        HeaterConfigSeeder::class,
        ProductSeeder::class,
        DisplaySettingSeeder::class,
    ]);
}
```

---

## ✅ Verifikasi Setelah Seeding

```bash
php artisan tinker

User::count();           // 51
User::where('role','admin')->count();    // 3
Machine::count();        // 62
Machine::where('is_active', false)->count(); // 2 (A6, C4)
Machine::where('input_mode', 'iot')->count(); // 2 (A3, B10)
Customer::count();       // 4
Product::count();        // 2
DisplaySetting::count(); // 1

// Cek mesin dismantled
Machine::where('is_active', false)->pluck('machine_number');
// ['A6', 'C4']

// Cek IoT pilot machines
Machine::where('input_mode','iot')->pluck('machine_number');
// ['A3', 'B10']

// Cek multi-screw machine A11
Machine::where('machine_number','A11')->first()
    ->heaterConfigs()->pluck('screw_name')->unique();
// ['A-OUT', 'B-MID', 'C-INNER']

// Cek zona B-MID A11 (ada CF)
Machine::where('machine_number','A11')->first()
    ->heaterConfigs()->where('screw_name','B-MID')->pluck('zone_name');
// ['C1','C2','C3','AD','J','CF','D1','D2','D3']

// Cek single screw A20 (screw_name null)
Machine::where('machine_number','A20')->first()
    ->heaterConfigs()->whereNull('screw_name')->count();
// 11

// Cek zona SC — hanya C6
Machine::where('machine_number','C6')->first()
    ->heaterConfigs()->pluck('zone_name');
// ['C1','C2','C3','SC','AD','D1','D2']

// Cek zona B1R (DHR/DR1/DR2)
Machine::where('machine_number','B1R')->first()
    ->heaterConfigs()->pluck('zone_name');
// ['C1','C2','C3','AD','DHR','DR1','DR2']

// Cek engineer
User::where('role','admin')->pluck('name','operator_number');
// ['1818'=>'YEN KAI', '0404'=>'MOHD AMIRUL', '4088'=>'HERU GUNAWAN']
```

---

## 📋 Alur Admin Setelah Deploy

```
1. Login sebagai Engineer (4088 / ext123)
2. Ganti password default
3. Customer → tambah customer nyata (atau gunakan seeder)
4. Setting → set max RPM, Speed, Blower per mesin
5. Product → import Excel (1000+ item)
6. User → update date_joined per operator
7. Siap digunakan
```

---

## 📥 Import Produk via Excel

```
Format kolom Excel yang diperlukan:
- customer_name  → lookup/match ke tabel customers
- item_name
- revision
- layer
- density        (g/cm³)
- thickness      (µm)
- width          (mm)
- length_per_roll (M/roll)
- plastic_type   (default: PE)
```

> Fitur import Excel tersedia di Admin → Products → Import
> Package: `maatwebsite/excel` (sudah ter-install)
