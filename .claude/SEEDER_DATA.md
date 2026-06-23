# SEEDER_DATA.md — Data Awal (Seeders)

> **Versi 1.3** — Zona heater diperbarui ke daftar lengkap 12 zona. Data mesin adalah contoh awal — admin menambah & mengkonfigurasi mesin nyata via aplikasi setelah deploy.

---

## ⚠️ Catatan Penting

Seeder ini hanya menyediakan **data contoh untuk development dan testing**.
Data mesin, zona heater, dan produk sesungguhnya dikelola oleh Admin melalui aplikasi — bukan hardcode.

- Mesin baru → Admin tambah via Setting page
- Zona heater per mesin → Admin set via Setting → Heater per mesin
- Nama zona dipilih dari daftar: `C1 C2 C3 C4 C5 AD J D1 D2 D3 D4 D5`

---

## 👤 UserSeeder — 6 users

```php
// password semua: ext123
[
  ['name'=>'Heru Gunawan',   'operator_number'=>'0000', 'role'=>'admin',    'date_joined'=>'2022-01-01'],
  ['name'=>'Nafsiah',        'operator_number'=>'849',  'role'=>'operator', 'date_joined'=>'2023-01-15'],
  ['name'=>'Budi Santoso',   'operator_number'=>'1001', 'role'=>'operator', 'date_joined'=>'2023-03-10'],
  ['name'=>'Candra Wijaya',  'operator_number'=>'1102', 'role'=>'operator', 'date_joined'=>'2023-06-01'],
  ['name'=>'Deni Kurniawan', 'operator_number'=>'1386', 'role'=>'operator', 'date_joined'=>'2024-01-20'],
  ['name'=>'Ahmad',          'operator_number'=>'1431', 'role'=>'operator', 'date_joined'=>'2024-07-05'],
]
```

> Tidak ada kolom email — login menggunakan operator_number + password.
> operator_number disimpan sebagai string agar leading zero terjaga (contoh: 001, 053).
> operator_number admin (0000) hanya contoh — ganti sesuai kebutuhan setelah deploy.
> Data operator asli diinput oleh admin setelah aplikasi siap.

---

## 🏭 MachineSeeder — 3 mesin contoh

> Hanya 3 mesin sebagai contoh development. Admin menambah 14 mesin nyata via aplikasi.
> `input_mode: 'iot'` hanya untuk A1 sebagai pilot project IoT.

```php
[
  [
    'machine_number' => 'A1',
    'max_rpm'        => 100.0,
    'max_line_speed' => 50.0,
    'max_blower_hz'  => 60.0,
    'die_head_size'  => 150.0,
    'input_mode'     => 'iot',    // pilot IoT — ESP32 terpasang
    'is_active'      => true,
  ],
  [
    'machine_number' => 'A2',
    'max_rpm'        => 100.0,
    'max_line_speed' => 50.0,
    'max_blower_hz'  => 60.0,
    'die_head_size'  => 150.0,
    'input_mode'     => 'manual',
    'is_active'      => true,
  ],
  [
    'machine_number' => 'B2',
    'max_rpm'        => 90.0,
    'max_line_speed' => 45.0,
    'max_blower_hz'  => 58.0,
    'die_head_size'  => 140.0,
    'input_mode'     => 'manual',
    'is_active'      => true,
  ],
]
```

---

## 🔥 HeaterConfigSeeder — contoh konfigurasi 3 mesin

> Zona dipilih dari daftar lengkap: `C1 C2 C3 C4 C5 AD J D1 D2 D3 D4 D5`
> Admin mengkonfigurasi zona mesin nyata via aplikasi — bebas pilih kombinasi apapun.

```php
$zoneMap = [
  // A1: 9 zona (contoh mesin besar dengan IoT)
  'A1' => ['C1','C2','C3','C4','C5','AD','J','D1','D2'],

  // A2: 7 zona (contoh mesin menengah)
  'A2' => ['C1','C2','C3','C4','C5','AD','J'],

  // B2: 5 zona (contoh mesin kecil)
  'B2' => ['C1','C2','AD','D1','D2'],
];

foreach ($zoneMap as $machineNumber => $zones) {
  $machine = Machine::where('machine_number', $machineNumber)->first();
  foreach ($zones as $index => $zone) {
    HeaterConfig::create([
      'machine_id'     => $machine->id,
      'zone_name'      => $zone,
      'order_position' => $index + 1,
      'is_active'      => true,
    ]);
  }
}
```

**Daftar lengkap nama zona yang tersedia (dipilih admin, bukan semua harus dipakai):**

```
C1  C2  C3  C4  C5  AD  J  D1  D2  D3  D4  D5
```

---

## 📦 ProductSeeder — 5 produk contoh

```php
[
  ['item_name'=>'PE Film 25µm',      'layer'=>3, 'density'=>0.923, 'thickness'=>25.0, 'width'=>1200.0],
  ['item_name'=>'PE Film 30µm',      'layer'=>3, 'density'=>0.923, 'thickness'=>30.0, 'width'=>1400.0],
  ['item_name'=>'HDPE Bag 50µm',     'layer'=>1, 'density'=>0.955, 'thickness'=>50.0, 'width'=>600.0],
  ['item_name'=>'Stretch Film 20µm', 'layer'=>5, 'density'=>0.918, 'thickness'=>20.0, 'width'=>500.0],
  ['item_name'=>'Barrier Film 45µm', 'layer'=>7, 'density'=>0.930, 'thickness'=>45.0, 'width'=>1000.0],
]
```

---

## 🖥️ DisplaySettingSeeder — satu baris default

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

User::count();            // 6
Machine::count();         // 3
HeaterConfig::count();    // 21 (9 + 7 + 5)
Product::count();         // 5
DisplaySetting::count();  // 1

// Cek zona mesin B2 (5 zona)
Machine::where('machine_number','B2')->first()
  ->heaterConfigs()->pluck('zone_name');
// ['C1', 'C2', 'AD', 'D1', 'D2']

// Cek mesin IoT
Machine::where('input_mode','iot')->pluck('machine_number');
// ['A1']
```

---

## 📋 Alur Admin Setelah Deploy (data nyata)

```
1. Login sebagai admin
2. Setting → Tambah mesin (A1, A2, A3, ... B6, dst)
3. Per mesin → set max RPM, max Speed, max Blower, die head, input_mode
4. Per mesin → Tambah zona heater
         → pilih nama zona dari: C1 C2 C3 C4 C5 AD J D1 D2 D3 D4 D5
         → tentukan urutan tampil
5. Product → tambah produk nyata
6. User → tambah operator
7. Siap digunakan operator
```
