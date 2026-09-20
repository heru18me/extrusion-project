# CONTEXT.md — Monitoring Mesin Ekstrusi Plastik

> Attach file ini setiap memulai sesi baru.
> **Versi:** 1.6 — Updated 20 September 2026: Sprint 18 selesai. Target Output/Yield/BUR metrics live di production.

---

## 📋 Ringkasan Project

**Nama Project Laravel:** `extrusion-monitor`
**Nama Project Flutter:** `extrusion_monitor_app`
**Tech Stack:** Laravel 12 + Flutter 3.29 + MySQL 8 + Laravel Reverb + Tailwind CSS + Alpine.js
**Deploy:** VPS BizNet GIO NEO Lite (MS 4.2: 2 vCPU, 4GB RAM, 60GB SSD) ✅ LIVE

---

## 🌐 Production Info

| Item | Detail |
|------|--------|
| **URL** | `https://extruvision.my.id` |
| **API Base** | `https://extruvision.my.id/api/v1` |
| **VPS IP** | `139.190.97.144` |
| **VPS User** | `gunawan` |
| **SSH Key** | `~/.ssh/extruvision-key.pem` |
| **SSH Command** | `ssh -i ~/.ssh/extruvision-key.pem gunawan@139.190.97.144` |
| **App Path** | `/var/www/extrusion-project/extrusion-monitor` |
| **DB** | `extrusion_monitor` / `extrusion_user` / `Extrusion@2024!` |
| **Admin Login** | operator_number: `4088` / password: `ext123` |
| **SSL** | Let's Encrypt — expires Dec 15 2026, auto-renew ✅ |

### Update VPS (setelah push ke GitHub):
```bash
ssh -i ~/.ssh/extruvision-key.pem gunawan@139.190.97.144
cd /var/www/extrusion-project/extrusion-monitor
git pull origin main
php artisan migrate --force
npm run build
php artisan optimize
sudo supervisorctl restart extrusion-queue:* extrusion-reverb
```

> **Note:** `supervisorctl` perlu `sudo` di VPS BizNet GIO.
> **Note:** Jika `git pull` error `dubious ownership`, jalankan:
> `git config --global --add safe.directory /var/www/extrusion-project`

---

## 🎯 Tujuan Aplikasi

Monitoring performa mesin ekstrusi plastik — operator input data produksi via Flutter, ESP32 kirim data sensor otomatis, admin monitor via Web Dashboard real-time, monitor dinding menampilkan status semua mesin.

---

## 🏭 Mesin Ekstrusi — 62 Mesin (60 Aktif + 2 Dismantled)

> **IoT Pilot:** A3 (EXT1) dan B10 (EXT1) → `input_mode = 'iot'`

### Grup A — EXT1 (8 aktif, 1 dismantled)
```
A3, A4, A5(a), A5(b), A7, A8, A9, A10
A6 → dismantled (is_active = false)
```

### Grup A — EXT2 (8 aktif)
```
A11, A12, A16, A17, A18, A20, A21, A22
```
> A11, A12, A16, A17, A18, A21, A22 → multi-screw (A-OUT, B-MID, C-INNER)
> A20 → single screw (MONO), screw_name = null

### Grup B (15 aktif)
```
B1R, B1L, B2, B3, B4, B5, B6, B7, B8, B9, B10, B11, B12, B13, B14
```

### Grup C (13 aktif, 1 dismantled)
```
C1, C2, C3, C5, C6, C7, C8, C9, C10, C11, C12, C13, C14
C4 → dismantled (is_active = false)
```

### Grup D (16 aktif)
```
D1, D2, D3, D4, D5, D6, D7, D8, D9, D10, D11, D12, D13, D14, D15, D16
```

---

## 📐 Rumus Kalkulasi

```dart
// Guard: max = 0 → return null
double? hitungKapasitas(double value, double max) {
  if (max <= 0) return null;
  return (value / max) * 100;
}

double hitungOutput(int layer, double density, double thickness,
                    double width, double lineSpeed) {
  return (layer * density * thickness * width * 60 * lineSpeed) / 1000000;
}

// Guard: rpm = 0 → return null
double? hitungYield(double output, double rpm) {
  if (rpm <= 0) return null;
  return output / rpm;
}

// Guard: effectiveSize = 0 → return null
double? hitungBUR(double width, double? stabilizerSize, double dieHeadSize) {
  final effectiveSize = (stabilizerSize != null && stabilizerSize > 0)
      ? stabilizerSize : dieHeadSize;
  if (effectiveSize <= 0) return null;
  return (width / effectiveSize) * 0.6368;
}

// Sprint 18 — Target Metrics (client-side only, NOT stored in DB)
double? hitungOutputPerShift(double? outputKgHr) {
  // 1 shift = 12 jam
  return outputKgHr != null ? outputKgHr * 12 : null;
}

// Evaluasi target (semua: aktual >= target → OK)
// Target output/shift → dari machines.target_output_per_shift (admin set)
// Target yield        → dari machines.target_yield (admin set)
// Target BUR min      → dari products.target_bur_min (admin set)
// Auto-suggest target_bur_min: HDPE → 3.3, LDPE → 1.5 (frontend only)
```

---

## 🗄️ Struktur Database

### Tabel: `users`

| Kolom           | Type                     | Keterangan |
| --------------- | ------------------------ | ---------- |
| id              | PK                       | |
| name            | string                   | |
| operator_number | string, unique           | login identifier, simpan sebagai string (leading zero terjaga) |
| role            | enum: 'admin','operator' | admin = Engineer, operator = semua jabatan lain |
| position        | string, NOT NULL         | "Engineer", "Supervisor", "Assistant Supervisor", "Operator Mix Material", "Operator" |
| department      | string, nullable         | "Engineering", "Extrusion 1", "Extrusion 2 & 3" |
| password        | string                   | bcrypt, min 6 char — default: ext123 |
| date_joined     | date, nullable           | |
| is_active       | boolean                  | default true |

> `position` dan `department` ditampilkan di app setelah login.
> Admin (Engineer) login dengan operator_number juga — tidak ada email.

### Tabel: `customers`

| Kolom     | Type    | Keterangan |
| --------- | ------- | ---------- |
| id        | PK      | |
| name      | string  | "JAPACK'S INC.", "STC COMPANY LIMITED", dll |
| is_active | boolean | default true |

### Tabel: `machines`

| Kolom                   | Type                     | Keterangan |
| ----------------------- | ------------------------ | ---------- |
| id                      | PK                       | |
| machine_number          | string, unique           | A3–A22, B1R–B14, C1–C14, D1–D16 |
| max_rpm                 | float                    | default 0 |
| max_line_speed          | float                    | default 0 |
| max_blower_hz           | float                    | default 0 |
| die_head_size           | float                    | dari data heater CSV (mm) |
| is_active               | boolean                  | false untuk A6, C4 (dismantled) |
| input_mode              | enum: 'manual','iot'     | default 'manual' |
| target_output_per_shift | float, nullable          | target output kg/shift — 1 shift = 12 jam (Sprint 18) |
| target_yield            | float, nullable          | target yield value (Sprint 18) |

### Tabel: `heater_configs`

| Kolom          | Type        | Keterangan |
| -------------- | ----------- | ---------- |
| id             | PK          | |
| machine_id     | FK→machines | |
| screw_name     | string, nullable | "A-OUT", "B-MID", "C-INNER" — null untuk mesin 1 screw |
| zone_name      | string      | lihat daftar zona di bawah |
| order_position | int         | urutan dalam screw (bukan global) |
| is_active      | boolean     | default true |

> **screw_name logic di Flutter:**
> - Jika semua `screw_name == null` → tampil flat list (mesin 1 screw)
> - Jika ada `screw_name` → group by screw, tampil dengan header per group
> - `D3-OFF` di A11/A12 tetap `is_active = true` — operator isi 0 jika tidak dipakai

**Daftar lengkap zona heater yang tersedia:**
```
Standard  : C1, C2, C3, C4, C5, SC, AD, J, CF, D1, D2, D3, D4, D5
B1R only  : DHR, DR1, DR2
B1L only  : DHL, DL1, DL2
```

**Zona per mesin — EXT1:**
```
A3  (IoT) : C1, C2, AD, D1, D2
A4        : C1, C2, AD, D1, D2
A5(a)     : C1, C2, C3, AD, D1, D2
A5(b)     : C1, C2, C3, AD, D1, D2
A6        : dismantled — no heater config
A7        : C1, C2, C3, C4, C5, AD, J, D1, D2
A8        : C1, C2, C3, AD, D1, D2
A9        : C1, C2, C3, C4, AD, D1, D2
A10       : C1, C2, C3, AD, D1, D2
B1R       : C1, C2, C3, AD, DHR, DR1, DR2
B1L       : C1, C2, C3, AD, DHL, DL1, DL2
B2        : C1, C2, AD, D1, D2
B3        : C1, C2, AD, D1, D2
B4        : C1, C2, AD, D1, D2
B5        : C1, C2, C3, AD, D1, D2
B6        : C1, C2, C3, AD, D1, D2
B7        : C1, C2, C3, AD, D1, D2
B8        : C1, C2, C3, AD, D1, D2
B9        : C1, C2, AD, D1
B10 (IoT) : C1, C2, AD, D1
B11       : C1, C2, AD, D1, D2
B12       : C1, C2, AD, D1
B13       : C1, C2, C3, C4, AD, D1, D2
B14       : C1, C2, C3, AD, D1, D2
C1        : C1, C2, C3, C4, AD, D1, D2
C2        : C1, C2, AD, D1, D2
C3        : C1, C2, C3, AD, J, D1, D2
C4        : dismantled — no heater config
C5        : C1, C2, AD, D1, D2
C6        : C1, C2, C3, SC, AD, D1, D2
C7        : C1, C2, C3, AD, D1, D2
C8        : C1, C2, C3, AD, D1, D2
C9        : C1, C2, C3, AD, D1, D2
C10       : C1, C2, C3, AD, D1, D2
C11       : C1, C2, C3, AD, D1, D2
C12       : C1, C2, C3, AD, D1, D2
C13       : C1, C2, C3, AD, D1, D2
C14       : C1, C2, C3, AD, D1, D2
D1–D16    : C1, C2, C3, AD, D1, D2
```

**Zona per mesin — EXT2 (multi-screw):**
```
A11 (120mm):
  A-OUT   : C1, C2, C3, AD, J
  B-MID   : C1, C2, C3, AD, J, CF, D1, D2, D3
  C-INNER : C1, C2, C3, AD, J

A12 (150mm):
  A-OUT   : C1, C2, C3, AD, J
  B-MID   : C1, C2, C3, AD, J, CF, D1, D2, D3
  C-INNER : C1, C2, C3, AD, J

A16 (400mm):
  A-OUT   : C1, C2, C3, C4, C5, AD, J
  B-MID   : C1, C2, C3, C4, C5, AD, J, D1, D2, D3, D4, D5
  C-INNER : C1, C2, C3, C4, C5, AD, J

A17 (180mm):
  A-OUT   : C1, C2, C3, C4, C5, AD, J
  B-MID   : C1, C2, C3, C4, C5, AD, J, D1, D2, D3, D4, D5
  C-INNER : C1, C2, C3, C4, C5, AD, J

A18 (300mm):
  A-OUT   : C1, C2, C3, C4, C5, AD, J
  B-MID   : C1, C2, C3, C4, C5, AD, J, D1, D2, D3, D4, D5
  C-INNER : C1, C2, C3, C4, C5, AD, J

A20 (200mm) — single screw, screw_name = null:
  zones   : C1, C2, C3, C4, C5, AD, J, D1, D2, D3, D4

A21 (300mm):
  A-OUT   : C1, C2, C3, C4, C5, AD, J
  B-MID   : C1, C2, C3, C4, C5, AD, J, D1, D2, D3, D4, D5
  C-INNER : C1, C2, C3, C4, C5, AD, J

A22 (300mm):
  A-OUT   : C1, C2, C3, C4, C5, AD, J
  B-MID   : C1, C2, C3, C4, C5, AD, J, D1, D2, D3, D4, D5
  C-INNER : C1, C2, C3, C4, C5, AD, J
```

### Tabel: `products`

| Kolom           | Type              | Keterangan |
| --------------- | ----------------- | ---------- |
| id              | PK                | |
| customer_id     | FK→customers      | NOT NULL — 1 produk = 1 customer |
| item_name       | string            | nama item unik per customer |
| revision        | string(10)        | "A","B","1","2","G", dll — bebas format |
| layer           | int               | |
| density         | float             | g/cm³ |
| thickness       | float             | µm |
| width           | float             | mm |
| length_per_roll | float, nullable   | M/roll — referensi saja, bukan kalkulasi |
| plastic_type    | string            | default 'PE' |
| target_bur_min  | float, nullable   | minimum BUR target — HDPE→3.3, LDPE→1.5 (Sprint 18) |
| is_active       | boolean           | default true |

> **History revision:** saat revision berubah → insert row baru, set row lama `is_active = false`.
> Tidak perlu tabel history terpisah.

> **Pilih produk di form operator:** filter by customer dulu → muncul list produk milik customer tersebut.

### Tabel: `machine_logs`

| Kolom               | Type                                     | Keterangan |
| ------------------- | ---------------------------------------- | ---------- |
| id                  | PK                                       | |
| machine_id          | FK→machines, onDelete:restrict           | |
| operator_id         | FK→users, onDelete:restrict              | |
| product_id          | FK→products, onDelete:restrict, nullable | null jika OFF |
| customer_id         | FK→customers, nullable                   | snapshot saat log dibuat |
| shift               | tinyint                                  | 1=Pagi, 2=Malam |
| machine_status      | boolean                                  | ON/OFF |
| off_note            | text, nullable                           | wajib jika OFF |
| rpm                 | float, nullable                          | |
| line_speed          | float, nullable                          | |
| blower_hz           | float, nullable                          | |
| stabilizer_size     | float, nullable                          | |
| output_kg_hr        | float, nullable                          | |
| yield_value         | float, nullable                          | |
| bur_value           | float, nullable                          | |
| snapshot_max_rpm    | float                                    | |
| snapshot_max_speed  | float                                    | |
| snapshot_max_blower | float                                    | |
| snapshot_die_head   | float                                    | |
| logged_at           | timestamp                                | |

### Tabel: `heater_values`

| Kolom               | Type              | Keterangan |
| ------------------- | ----------------- | ---------- |
| id                  | PK                | |
| log_id              | FK→machine_logs   | |
| heater_config_id    | FK→heater_configs | |
| temperature_celsius | float             | |

### Tabel: `iot_sensor_readings`

| Kolom       | Type                | Keterangan |
| ----------- | ------------------- | ---------- |
| id          | PK                  | |
| machine_id  | FK→machines, UNIQUE | satu baris per mesin (upsert) |
| rpm         | float, nullable     | |
| line_speed  | float, nullable     | |
| blower_hz   | float, nullable     | |
| heater_data | JSON, nullable      | `[{"zone":"C1","temp":180},...]` |
| recorded_at | timestamp           | |

### Tabel: `device_tokens`

| Kolom        | Type                | Keterangan |
| ------------ | ------------------- | ---------- |
| id           | PK                  | |
| machine_id   | FK→machines         | |
| name         | string              | label, misal "ESP32 A3" |
| token        | string              | hashed SHA256 |
| is_active    | boolean             | default true |
| last_used_at | timestamp, nullable | |
| created_at   | timestamp           | |

### Tabel: `display_settings`

| Kolom            | Type             | Keterangan |
| ---------------- | ---------------- | ---------- |
| id               | PK               | selalu 1 |
| columns          | tinyint          | default 2 |
| interval_seconds | int              | default 10 |
| auto_slide       | boolean          | default true |
| is_public        | boolean          | default false |
| public_token     | string, nullable | |

---

## 🗂️ Database Indexes

```php
$table->index(['machine_id', 'logged_at']);
$table->index(['operator_id', 'logged_at']);
$table->index(['customer_id', 'logged_at']);
$table->index('machine_status');
$table->index('shift');
// heater_values
$table->index('log_id');
$table->index('heater_config_id');
// heater_configs
$table->index(['machine_id', 'is_active']);
// products
$table->index(['customer_id', 'is_active']);
```

---

## 🔌 API Endpoints

> Semua endpoint `/api/v1/` dilindungi `auth:sanctum` kecuali yang disebutkan khusus.

### Auth
```
POST /api/v1/auth/login
POST /api/v1/auth/logout
GET  /api/v1/auth/me
POST /api/v1/auth/verify-password
```

### Customers
```
GET  /api/v1/customers              [operator|admin] → list aktif
POST /api/v1/customers              [admin]
PUT  /api/v1/customers/{id}         [admin]
PATCH /api/v1/customers/{id}/toggle [admin]
```

### Machines
```
GET    /api/v1/machines                          → includes target_output_per_shift, target_yield
GET    /api/v1/machines/status                   ← SEBELUM {id}
GET    /api/v1/machines/{id}
GET    /api/v1/machines/{id}/heaters
POST   /api/v1/machines
PUT    /api/v1/machines/{id}
PATCH  /api/v1/machines/{id}/toggle
POST   /api/v1/machines/{id}/device-token
DELETE /api/v1/machines/{id}/device-token
```

### IoT Sensor
```
POST /api/v1/iot/readings/{machine_id}         [X-Device-Token]
GET  /api/v1/iot/readings/latest/{machine_id}  [operator|admin]
```

### Products
```
GET    /api/v1/products                        [operator|admin] → includes target_bur_min
GET    /api/v1/products?customer_id={id}       [operator|admin] → filter by customer
POST   /api/v1/products                        [admin]
PUT    /api/v1/products/{id}                   [admin]
PATCH  /api/v1/products/{id}/toggle            [admin]
```

### Users / Operators
```
GET    /api/v1/operators
GET    /api/v1/operators/{id}
POST   /api/v1/users
PUT    /api/v1/users/{id}
PATCH  /api/v1/users/{id}/toggle
DELETE /api/v1/users/{id}
PUT    /api/v1/users/{id}/password
```

### Logs
```
POST /api/v1/logs
GET  /api/v1/logs
GET  /api/v1/logs/yield/{machine_id}
GET  /api/v1/logs/export/pdf
GET  /api/v1/logs/export/excel
```

### Display Settings
```
GET /api/v1/display/settings
PUT /api/v1/display/settings
```

### Web Route
```
GET /display/{token}    [public]
```

---

## ✅ Validation Rules

### `StoreMachineRequest` / `UpdateMachineRequest`
```php
// Sprint 18 — tambahan
'target_output_per_shift' => 'nullable|numeric|min:0',
'target_yield'            => 'nullable|numeric|min:0',
```

### `StoreProductRequest` / `UpdateProductRequest`
```php
// Sprint 18 — tambahan
'target_bur_min' => 'nullable|numeric|min:0',
```

### `StoreLogRequest`
```php
'machine_id'       => 'required|exists:machines,id',
'operator_id'      => 'required|exists:users,id',
'customer_id'      => 'nullable|exists:customers,id',
'product_id'       => 'nullable|exists:products,id',
'shift'            => 'required|in:1,2',
'machine_status'   => 'required|boolean',
'off_note'         => 'required_if:machine_status,false|nullable|string',
'rpm'              => 'nullable|numeric|min:0',
'line_speed'       => 'nullable|numeric|min:0',
'blower_hz'        => 'nullable|numeric|min:0',
'stabilizer_size'  => 'nullable|numeric|min:0',
'output_kg_hr'     => 'nullable|numeric|min:0',
'yield_value'      => 'nullable|numeric|min:0',
'bur_value'        => 'nullable|numeric|min:0',
'heater_values'    => 'nullable|array',
'heater_values.*.heater_config_id'    => 'required|exists:heater_configs,id',
'heater_values.*.temperature_celsius' => 'required|numeric',
'logged_at'        => 'required|date',
```

### `StoreIotReadingRequest`
```php
'rpm'          => 'nullable|numeric|min:0',
'line_speed'   => 'nullable|numeric|min:0',
'blower_hz'    => 'nullable|numeric|min:0',
'heater_data'  => 'nullable|array',
'heater_data.*.zone' => 'required|string',
'heater_data.*.temp' => 'required|numeric',
'recorded_at'  => 'required|date',
```

---

## 🔐 Security Rules

### Rate Limiting
```php
Route::middleware('throttle:5,1')->post('/v1/auth/login', ...);
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(...);
```

### Role Middleware
```php
// Admin only   : CRUD machines, products, users, customers, settings, device token
// Admin+Operator: POST logs, GET machines, GET products, GET customers, GET operators, GET IoT
```

### Password Policy
```php
Password::min(6)
// Default semua user baru: ext123
```

---

## 🔴 WebSocket (Laravel Reverb)
```
Event:    MachineLogUpdated
Channel:  private-machine.{machine_id}
Trigger:  setiap POST /api/v1/logs
Fallback: polling 5 detik
```

---

## 📱 Flutter — Session Lock
```dart
// Timer saat AppLifecycleState.paused (default 5 menit)
// POST /api/v1/auth/verify-password untuk unlock
```

---

## 🖥️ Fullscreen Display
```
/display/{token} → fullscreen grid, auto-slide, no login required
```

---

## 🎨 UI/UX
- Light & Dark mode
- Primary color: #1565C0
- Font: Roboto
- 3 button sizes: Small (h=36), Medium (h=44), Large (h=56)
- Target metrics badge: OK (hijau) / Low (merah) — pill style

---

## 📦 Dependensi

### Laravel
```
laravel/sanctum, laravel/reverb, maatwebsite/excel
barryvdh/laravel-dompdf, spatie/laravel-query-builder
```

### Flutter
```
dio, flutter_riverpod, hive/hive_flutter
fl_chart, go_router, connectivity_plus
```

---

> **Gunakan file ini sebagai konteks awal setiap memulai sesi baru.**
