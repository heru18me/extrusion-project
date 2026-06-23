# CONTEXT.md — Monitoring Mesin Ekstrusi Plastik

> Attach file ini setiap memulai sesi baru.
> **Versi:** 1.2 — Ditambahkan: IoT Hybrid, Session Lock, Fullscreen Grid, Admin User Management.

---

## 📋 Ringkasan Project

**Nama Project Laravel:** `extrusion-monitor`
**Nama Project Flutter:** `extrusion_monitor_app`
**Tech Stack:** Laravel 12 + Flutter 3.29 + MySQL 8 + Laravel Reverb + Tailwind CSS + Alpine.js
**Deploy Target:** VPS BizNet GIO NEO Lite (MS 4.2: 2 vCPU, 4GB RAM, 60GB SSD)

---

## 🎯 Tujuan Aplikasi

Monitoring performa mesin ekstrusi plastik — operator input data produksi via Flutter, ESP32 kirim data sensor otomatis, admin monitor via Web Dashboard real-time, monitor dinding menampilkan status semua mesin.

---

## 🏭 14 Mesin Ekstrusi

```
A1, A2, A3, A4, A5, A6, A7, B1r, B1l, B2, B3, B4, B5, B6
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
```

---

## 🗄️ Struktur Database

### Tabel: `users`

| Kolom           | Type                     | Keterangan                                                                                                            |
| --------------- | ------------------------ | --------------------------------------------------------------------------------------------------------------------- |
| id              | PK                       |                                                                                                                       |
| name            | string                   |                                                                                                                       |
| operator_number | string, unique           | wajib, tidak nullable — dipakai untuk login, simpan sebagai string agar leading zero terjaga (contoh: 001, 849, 1386) |
| role            | enum: 'admin','operator' |                                                                                                                       |
| password        | string                   | bcrypt, min 6 char — default: ext123                                                                                  |
| date_joined     | date, nullable           |                                                                                                                       |
| is_active       | boolean                  | default true                                                                                                          |

### Tabel: `machines`

| Kolom          | Type                     | Keterangan                                 |
| -------------- | ------------------------ | ------------------------------------------ |
| id             | PK                       |                                            |
| machine_number | string, unique           | A1–B6                                      |
| max_rpm        | float                    | default 0 — harus > 0 sebelum dipakai      |
| max_line_speed | float                    | default 0 — harus > 0 sebelum dipakai      |
| max_blower_hz  | float                    | default 0 — harus > 0 sebelum dipakai      |
| die_head_size  | float                    | default 0 (mm) — harus > 0 sebelum dipakai |
| is_active      | boolean                  | default true                               |
| **input_mode** | **enum: 'manual','iot'** | **default 'manual'; ubah via Setting**     |

### Tabel: `heater_configs`

| Kolom          | Type        | Keterangan                                    |
| -------------- | ----------- | --------------------------------------------- |
| id             | PK          |                                               |
| machine_id     | FK→machines | cascade nonaktif saat mesin dinonaktifkan     |
| zone_name      | string      | C1, C2, C3, C4, C5, AD, J, D1, D2, D3, D4, D5 |
| order_position | int         |                                               |
| is_active      | boolean     | default true                                  |

> Varian zona per mesin: **5, 6, 7, atau 9 zona aktif**.

### Tabel: `products`

| Kolom     | Type    | Keterangan   |
| --------- | ------- | ------------ |
| id        | PK      |              |
| item_name | string  |              |
| layer     | int     |              |
| density   | float   |              |
| thickness | float   |              |
| width     | float   |              |
| is_active | boolean | default true |

### Tabel: `machine_logs`

| Kolom               | Type                                     | Keterangan                         |
| ------------------- | ---------------------------------------- | ---------------------------------- |
| id                  | PK                                       |                                    |
| machine_id          | FK→machines, onDelete:restrict           |                                    |
| operator_id         | FK→users, onDelete:restrict              |                                    |
| product_id          | FK→products, onDelete:restrict, nullable | null jika OFF                      |
| shift               | tinyint                                  | 1=Pagi, 2=Malam                    |
| machine_status      | boolean                                  | ON/OFF                             |
| off_note            | text, nullable                           | wajib jika OFF — divalidasi di API |
| rpm                 | float, nullable                          |                                    |
| line_speed          | float, nullable                          |                                    |
| blower_hz           | float, nullable                          |                                    |
| stabilizer_size     | float, nullable                          |                                    |
| output_kg_hr        | float, nullable                          |                                    |
| yield_value         | float, nullable                          | null jika RPM=0                    |
| bur_value           | float, nullable                          | null jika effective_size=0         |
| snapshot_max_rpm    | float                                    | nilai max saat log dibuat          |
| snapshot_max_speed  | float                                    | nilai max saat log dibuat          |
| snapshot_max_blower | float                                    | nilai max saat log dibuat          |
| snapshot_die_head   | float                                    | nilai die_head saat log dibuat     |
| logged_at           | timestamp                                |                                    |

### Tabel: `heater_values`

| Kolom               | Type              | Keterangan |
| ------------------- | ----------------- | ---------- |
| id                  | PK                |            |
| log_id              | FK→machine_logs   |            |
| heater_config_id    | FK→heater_configs |            |
| temperature_celsius | float             |            |

### Tabel: `iot_sensor_readings` _(baru)_

| Kolom       | Type                | Keterangan                       |
| ----------- | ------------------- | -------------------------------- |
| id          | PK                  |                                  |
| machine_id  | FK→machines, UNIQUE | satu baris per mesin (upsert)    |
| rpm         | float, nullable     | dari sensor ESP32                |
| line_speed  | float, nullable     | dari sensor ESP32                |
| blower_hz   | float, nullable     | dari sensor ESP32 (jika ada)     |
| heater_data | JSON, nullable      | `[{"zone":"C1","temp":180},...]` |
| recorded_at | timestamp           | waktu terakhir ESP32 kirim       |

> ESP32 melakukan UPSERT: `INSERT ... ON DUPLICATE KEY UPDATE`

### Tabel: `device_tokens` _(baru — autentikasi ESP32)_

| Kolom        | Type                | Keterangan                                         |
| ------------ | ------------------- | -------------------------------------------------- |
| id           | PK                  |                                                    |
| machine_id   | FK→machines         | satu token per mesin                               |
| name         | string              | label, misal "ESP32 A1"                            |
| token        | string              | hashed SHA256; dikirim via `X-Device-Token` header |
| is_active    | boolean             | default true                                       |
| last_used_at | timestamp, nullable |                                                    |
| created_at   | timestamp           |                                                    |

### Tabel: `display_settings` _(baru — satu baris, id=1)_

| Kolom            | Type             | Keterangan                             |
| ---------------- | ---------------- | -------------------------------------- |
| id               | PK               | selalu 1                               |
| columns          | tinyint          | kolom grid fullscreen (1–4), default 2 |
| interval_seconds | int              | detik antar slide (5–60), default 10   |
| auto_slide       | boolean          | default true                           |
| is_public        | boolean          | aktifkan display token, default false  |
| public_token     | string, nullable | token untuk `/display/{token}`         |

---

## 🗂️ Database Indexes

```php
$table->index(['machine_id', 'logged_at']);
$table->index(['operator_id', 'logged_at']);
$table->index('machine_status');
$table->index('shift');
// heater_values
$table->index('log_id');
$table->index('heater_config_id');
// heater_configs
$table->index(['machine_id', 'is_active']);
```

---

## 🔌 API Endpoints

> Semua endpoint `/api/v1/` dilindungi `auth:sanctum` kecuali yang disebutkan khusus.
> Route `machines/status` **harus** didaftarkan sebelum `machines/{id}`.

### Auth

```
POST /api/v1/auth/login              [throttle:5/menit] → token + user (login pakai operator_number + password, tanpa email)
POST /api/v1/auth/logout             [auth] → revoke token
GET  /api/v1/auth/me                 [auth] → current user
POST /api/v1/auth/verify-password    [auth] → verifikasi password (session lock)
```

### Machines

```
GET    /api/v1/machines              [operator|admin] → list aktif + is_configured + input_mode
GET    /api/v1/machines/status       [operator|admin] → status ON/OFF semua mesin ← SEBELUM {id}
GET    /api/v1/machines/{id}         [operator|admin] → detail mesin
GET    /api/v1/machines/{id}/heaters [operator|admin] → zona heater aktif
POST   /api/v1/machines              [admin] → tambah mesin
PUT    /api/v1/machines/{id}         [admin] → edit konfigurasi
PATCH  /api/v1/machines/{id}/toggle  [admin] → aktif/nonaktifkan
```

### Device Tokens (IoT)

```
POST   /api/v1/machines/{id}/device-token   [admin] → generate token ESP32
DELETE /api/v1/machines/{id}/device-token   [admin] → revoke token
```

### IoT Sensor

```
POST /api/v1/iot/readings/{machine_id}         [X-Device-Token] → ESP32 kirim data sensor (upsert)
GET  /api/v1/iot/readings/latest/{machine_id}  [operator|admin] → Flutter ambil data terbaru ESP32
```

### Products

```
GET    /api/v1/products         [operator|admin]
POST   /api/v1/products         [admin]
PUT    /api/v1/products/{id}    [admin]
PATCH  /api/v1/products/{id}/toggle [admin]
```

### Users / Operators

```
GET    /api/v1/operators              [operator|admin] → list operator aktif
GET    /api/v1/operators/{id}         [operator|admin] → detail + working_duration
POST   /api/v1/users                  [admin] → tambah user
PUT    /api/v1/users/{id}             [admin] → edit user
PATCH  /api/v1/users/{id}/toggle      [admin] → aktif/nonaktifkan
DELETE /api/v1/users/{id}             [admin] → hapus (hanya jika belum punya log)
PUT    /api/v1/users/{id}/password    [admin] → reset password user
```

### Logs

```
POST /api/v1/logs                          [operator|admin] → simpan log + heater_values
GET  /api/v1/logs                          [admin] → history paginated
GET  /api/v1/logs/yield/{machine_id}       [operator|admin] → time-series yield
GET  /api/v1/logs/export/pdf               [admin, web session] → dispatch ExportPdfJob
GET  /api/v1/logs/export/excel             [admin, web session] → dispatch ExportExcelJob
```

### Display Settings

```
GET /api/v1/display/settings          [admin] → ambil konfigurasi display
PUT /api/v1/display/settings          [admin] → update kolom, interval, token publik
```

### Web Route (bukan API)

```
GET /display/{token}    [public, token check] → Preview fullscreen tanpa login
```

---

## ✅ Validation Rules

### `StoreLogRequest`

```php
'machine_id'       => 'required|exists:machines,id',
'operator_id'      => 'required|exists:users,id',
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
'heater_values.*.heater_config_id' => 'required|exists:heater_configs,id',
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

### Delete User

```php
// Di UserController::destroy()
if ($user->machineLogs()->exists()) {
    return response()->json([
        'message' => 'User tidak dapat dihapus karena memiliki log. Nonaktifkan saja.'
    ], 422);
}
$user->delete();
```

---

## 🔐 Security Rules

### Rate Limiting

```php
Route::middleware('throttle:5,1')->post('/v1/auth/login', ...);
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(...);
```

### Role Middleware (`role:admin` / `role:admin,operator`)

```php
// Admin only: CRUD mesin, produk, user, setting, device token, display settings
// Admin + Operator: POST logs, GET mesin, GET produk, GET operators, GET IoT latest
```

### Device Token Middleware (`CheckDeviceToken`)

```php
// Cek header X-Device-Token, hash SHA256, cocokkan di device_tokens
// Validasi machine_id di URL sesuai dengan machine_id di token
// Update last_used_at
```

### Display Token

```php
// routes/web.php
Route::get('/display/{token}', [DisplayController::class, 'show']);
// Controller: cek display_settings.public_token + is_public = true
// Render view tanpa layout admin (fullscreen only)
```

### Password Policy

```php
Password::min(6)
```

// Password default semua user baru: ext123
// Admin wajib ganti password default sebelum aplikasi dipakai produksi
// Operator tidak dapat mengubah password sendiri
// Reset password operator dilakukan oleh Admin via Admin User Page

### CORS

```php
'allowed_origins' => [env('WEB_DASHBOARD_URL')],
```

---

## 🔴 WebSocket (Laravel Reverb)

```
Event:    MachineLogUpdated
Channel:  private-machine.{machine_id}
Trigger:  setiap POST /api/v1/logs (dari Flutter maupun web Parameter)
Fallback: polling 5 detik (Alpine.js setInterval)
```

### Flutter WebSocket Auth

```dart
final echo = Echo(
  broadcaster: 'reverb',
  authEndpoint: '/api/v1/broadcasting/auth',
  auth: {'headers': {'Authorization': 'Bearer $token'}},
);
echo.private('machine.$machineId').listen('MachineLogUpdated', (data) { ... });
```

---

## 🤖 IoT — ESP32

### Alur Lengkap

```
ESP32 baca sensor (setiap N detik)
  → POST /api/v1/iot/readings/{machine_id}
    Header: X-Device-Token: {plain_token}
    Body: { rpm, line_speed, heater_data: [...], recorded_at }
  → Upsert ke iot_sensor_readings

Flutter (mode iot, mesin A1):
  → GET /api/v1/iot/readings/latest/1
  → Tampilkan RPM, Line Speed, Heater (disabled/auto-filled)
  → Operator isi: produk, shift, stabilizer, dll
  → Tekan Simpan → POST /api/v1/logs (data gabungan)
```

### Fallback Manual

```
Admin Setting → Mesin A1 → input_mode: iot → manual
→ Flutter tampilkan semua field input
→ Operator input manual seperti biasa
→ Kembalikan ke iot saat ESP32 selesai diperbaiki
```

### Catatan Firmware ESP32

- Token disimpan di EEPROM atau hardcode di firmware
- Rumus kalkulasi di ESP32 harus identik dengan `CalculationService.php`
- Buffer lokal EEPROM untuk menyimpan beberapa reading saat Wi-Fi putus

---

## 📱 Flutter — Session Lock

```dart
// Di app.dart atau AppLifecycleObserver
class SessionLockService {
  Timer? _lockTimer;
  final int lockAfterMinutes; // dari Hive settings, default 5

  void onPaused() {
    _lockTimer = Timer(Duration(minutes: lockAfterMinutes), () {
      ref.read(sessionLockProvider.notifier).lock();
    });
  }

  void onResumed() {
    _lockTimer?.cancel();
    // Jika sudah terkunci, router redirect ke SessionLockScreen
  }
}
// POST /api/v1/auth/verify-password untuk unlock
```

---

## 🖥️ Fullscreen Display (Monitor Dinding)

```
Admin Setting → Display Configuration:
  - Columns: [1] [2] [3] [4]    ← pilih jumlah kolom grid
  - Slide interval: [10] detik  ← configurable 5–60 detik
  - Auto-slide: [ON/OFF]
  - Public access: [ON/OFF]
  - Token: [Generate] → copy URL /display/{token}

Monitor dinding buka: https://yourdomain.com/display/{token}
  → Fullscreen otomatis (JS requestFullscreen())
  → Grid chart semua mesin (sesuai kolom setting)
  → Auto-slide setiap N detik jika mesin > satu halaman
  → Data update via WebSocket (atau polling 5 detik fallback)
  → Tidak ada sidebar, tidak ada header, tidak ada interaksi
```

---

## 📱 Flutter Screens

### Operator

- LoginScreen, SessionLockScreen, OperatorHomeScreen, OperatorUserScreen

### Admin

- AdminHomeScreen, EngineeringScreen, HistoryScreen, ParameterScreen
- SettingScreen, SettingHeaterScreen, SettingIotScreen (device token per mesin)
- ProductScreen, AdminUserScreen

---

## 🌐 Web Dashboard

- Login, Dashboard, Preview (+ fullscreen grid + display token config)
- History (filter + export), Setting (+ display config), Parameter
- Product, User (+ delete + reset password)

---

## 🎨 UI/UX

- Light & Dark mode (semua screen)
- **Responsive**: Flutter `LayoutBuilder` + `MediaQuery`; Web Tailwind breakpoints
- 3 varian tombol: Small (h=36), Medium (h=44), Large (h=56)
- Primary color: #1565C0
- Font: Roboto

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

## 🚀 Deploy (BizNet GIO)

```
Nginx + PHP-FPM 8.2+, MySQL 8
Supervisor: reverb worker + queue worker
SSL via Certbot
Port: 80, 443, 6001 (Reverb)
```

### Backup

```bash
0 2 * * * mysqldump extrusion_monitor | gzip > /var/backups/db/$(date +\%Y\%m\%d).sql.gz
0 3 * * * find /var/backups/db/ -mtime +7 -delete
```

---

> **Gunakan file ini sebagai konteks awal setiap memulai sesi baru dengan Antigravity.**
