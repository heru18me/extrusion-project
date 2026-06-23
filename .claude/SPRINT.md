# SPRINT.md — Urutan Pengerjaan Vibe Coding
> **Versi 1.2** — Ditambahkan: Sprint IoT, Session Lock, Fullscreen Display, Admin User Management.
> Selesaikan satu sprint sebelum lanjut. Backend → Flutter → Web → IoT.

---

## 🗺️ Gambaran Fase

```
Fase 1: Laravel Backend (Sprint 0–6)
Fase 2: Flutter App    (Sprint 7–10)
Fase 3: Web Dashboard  (Sprint 11–14)
Fase 4: IoT            (Sprint 15–16)
Fase 5: Deploy         (Sprint 17)
```

---

## FASE 1 — Laravel Backend

### Sprint 0 — Project Setup
- [ ] `composer create-project laravel/laravel extrusion-monitor`
- [ ] Install dependensi: sanctum, reverb, maatwebsite/excel, dompdf, spatie/query-builder
- [ ] Setup `.env` (DB, Reverb, Queue=database, CORS)
- [ ] Buat struktur folder sesuai `FOLDER_STRUCTURE.md`
- [ ] Daftarkan middleware: `CheckRole`, `CheckDeviceToken`
- [ ] Setup prefix `/api/v1/` di `routes/api.php`

### Sprint 1 — Migrations, Models & Seeders
- [ ] Migration `users` (tambah operator_number, role, date_joined, is_active)
- [ ] Migration `machines` (termasuk `input_mode` ENUM)
- [ ] Migration `heater_configs`
- [ ] Migration `products`
- [ ] Migration `machine_logs` (termasuk kolom `snapshot_*`)
- [ ] Migration `heater_values`
- [ ] Migration `iot_sensor_readings` (UNIQUE machine_id)
- [ ] Migration `device_tokens`
- [ ] Migration `display_settings` (seed satu baris default id=1)
- [ ] Tambah semua **database indexes**
- [ ] Buat semua Models + Relationships
- [ ] Buat semua Seeders (data dari `SEEDER_DATA.md`)
- [ ] `php artisan migrate:fresh --seed` → verifikasi

### Sprint 2 — Auth API
- [ ] `CheckRole` middleware
- [ ] `AuthController`: login (throttle 5/menit), logout, me
- [ ] `POST /api/v1/auth/verify-password` — untuk session lock Flutter
- [ ] Test semua auth endpoints

### Sprint 3 — Machine, Heater & Device Token API
- [ ] `MachineController` (index, show, store, update, toggle)
- [ ] `HeaterConfigController` (store, update, toggle)
- [ ] Route `machines/status` didaftarkan **SEBELUM** `machines/{id}`
- [ ] `DeviceTokenController` (generate, revoke)
- [ ] `CheckDeviceToken` middleware (validasi `X-Device-Token` header)
- [ ] Test semua endpoints

### Sprint 4 — Product & User API (+ Delete & Password Reset)
- [ ] `ProductController` (index, store, update, toggle)
- [ ] `UserController` (index, show, store, update, toggle)
- [ ] `DELETE /api/v1/users/{id}` — cek apakah user punya log; jika ya tolak 422
- [ ] `PUT /api/v1/users/{id}/password` — reset password oleh admin
- [ ] Helper `working_duration` dari `date_joined`
- [ ] Test semua endpoints

### Sprint 5 — Log API + Kalkulasi Validasi + Display Settings
- [ ] `CalculationService` (revalidate Output, Yield, BUR ±0.1%)
- [ ] `StoreLogRequest` (semua validasi + off_note required_if + duplikat 10 detik)
- [ ] `LogController` (store dengan snapshot, index paginated, yield time-series)
- [ ] `MachineLogUpdated` event + broadcast
- [ ] `DisplaySettingsController` (GET + PUT settings, generate public_token)
- [ ] Web route `GET /display/{token}` → `DisplayController::show()`
- [ ] Test semua endpoints + display token

### Sprint 6 — Export + WebSocket Channel Auth
- [ ] `ExportPdfJob` + `ExportExcelJob` (queue, simpan ke `storage/exports/`)
- [ ] `CleanExportFiles` command (hapus > 24 jam)
- [ ] `routes/channels.php` — auth private channel `machine.{machineId}`
- [ ] Test export + WebSocket auth

---

## FASE 2 — Flutter App

### Sprint 7 — Flutter Setup + Auth + Session Lock
- [ ] `flutter create extrusion_monitor_app`
- [ ] Install semua dependensi (`pubspec.yaml` dari `FOLDER_STRUCTURE.md`)
- [ ] Setup folder structure sesuai `FOLDER_STRUCTURE.md`
- [ ] `DioClient` + `AuthInterceptor` (Bearer token)
- [ ] Hive boxes: `pending_logs`, `auth_data`, `app_settings`
- [ ] `AuthRepository` + `authProvider`
- [ ] `LoginScreen`
- [ ] `go_router` — redirect by role
- [ ] **`SessionLockService`**: timer saat `AppLifecycleState.paused`
- [ ] **`SessionLockScreen`**: input password → `POST /api/v1/auth/verify-password`
- [ ] **`sessionLockProvider`** + durasi konfigurasi di app settings (Hive)
- [ ] Test login → role redirect → session lock

### Sprint 8 — Flutter Operator Form + Kalkulasi Real-time
- [ ] `CalculationUtils` (semua guard)
- [ ] `MachineRepository`, `ProductRepository`, `OperatorRepository`
- [ ] Provider: `machineListProvider`, `activeHeatersProvider`, `productListProvider`, `operatorListProvider`
- [ ] `logFormProvider` (state form lengkap)
- [ ] `calculationProvider` (derived, real-time)
- [ ] `OperatorHomeScreen` — semua field + kapasitas% + BUR real-time
- [ ] Blokir form jika mesin belum dikonfigurasi (max = 0)
- [ ] **Mode IoT**: deteksi `input_mode == 'iot'` → disable RPM/Speed/Heater fields

### Sprint 9 — Flutter IoT Auto-fill + Submit + Offline Queue
- [ ] `IotRepository` (`GET /api/v1/iot/readings/latest/{id}`)
- [ ] **`iotSensorProvider(machineId)`** — fetch data ESP32 saat mesin IoT dipilih
- [ ] Auto-fill RPM, Line Speed, Heater dari ESP32 data (disabled di UI)
- [ ] `LogRepository` (POST log + GET logs)
- [ ] Tombol Simpan: disable → re-enable setelah response
- [ ] `ConnectivityProvider` + `OfflineQueueService`
- [ ] Offline badge + auto-retry
- [ ] `OperatorUserScreen`

### Sprint 10 — Flutter Admin Screens
- [ ] `AdminHomeScreen` — grid status 14 mesin, polling 5 detik
- [ ] `EngineeringScreen` — grafik yield per mesin
- [ ] `HistoryScreen` — list paginated
- [ ] `ParameterScreen` — mirror operator form (mode manual + IoT override)
- [ ] `SettingScreen` — CRUD mesin + `input_mode` toggle
- [ ] **`SettingIotScreen`** — generate/revoke device token per mesin
- [ ] `ProductScreen` + `AdminUserScreen` (+ delete + reset password)

---

## FASE 3 — Web Dashboard

### Sprint 11 — Web Setup + Auth + Dashboard + Display Config
- [ ] Blade layouts: `app.blade.php`, `auth.blade.php`
- [ ] Tailwind CSS + Alpine.js + dark/light mode
- [ ] Web login (admin only, session)
- [ ] `DashboardController` → cards 14 mesin real-time
- [ ] Laravel Echo + Reverb setup
- [ ] Fallback polling 5 detik (Alpine.js)
- [ ] **`DisplayController`**: route `/display/{token}` (public, fullscreen only)
- [ ] **`DisplaySettingsController`** web: form kolom (1–4), interval (5–60 detik), toggle public, generate token

### Sprint 12 — Web Preview Fullscreen Grid + Auto-slide
- [ ] Preview page: ApexCharts chart per mesin
- [ ] **Grid layout**: Tailwind `grid-cols-{n}` sesuai `display_settings.columns`
- [ ] **Auto-slide**: Alpine.js `setInterval` — paginasi mesin setiap `interval_seconds` detik
- [ ] Tombol Fullscreen: `document.documentElement.requestFullscreen()`
- [ ] Halaman `/display/{token}`: layout khusus tanpa sidebar/header, auto-fullscreen

### Sprint 13 — Web History + Export
- [ ] `HistoryController` → paginated, filter tanggal wajib, export
- [ ] Validasi date range maks 31 hari
- [ ] Dispatch `ExportPdfJob` + `ExportExcelJob` via queue
- [ ] Download link setelah job selesai

### Sprint 14 — Web Setting, Product, User, Parameter
- [ ] Setting: CRUD mesin + `input_mode` + device token management
- [ ] Display configuration page
- [ ] Product: CRUD
- [ ] User: CRUD + **delete** (cek log) + **reset password**
- [ ] Parameter: mirror operator input

---

## FASE 4 — IoT Integration

### Sprint 15 — Backend IoT Endpoint
- [ ] Migration `iot_sensor_readings` + `device_tokens` (sudah di Sprint 1, verifikasi)
- [ ] `IotController`:
  - `store()` — validasi device token + upsert `iot_sensor_readings`
  - `latest()` — return baris terbaru untuk machine_id
- [ ] `CheckDeviceToken` middleware: hash `X-Device-Token`, cocokkan DB, update `last_used_at`
- [ ] Test: simulate ESP32 POST dengan Postman + `X-Device-Token`

### Sprint 16 — Flutter IoT + ESP32 Firmware Guidance
- [ ] Verifikasi `iotSensorProvider` berjalan benar di Flutter
- [ ] Test full flow: ESP32 POST → `iot_sensor_readings` → Flutter GET → auto-fill form → POST log
- [ ] Test fallback: ganti `input_mode` A1 manual → semua field muncul → input normal
- [ ] Dokumentasi firmware ESP32 (format JSON, endpoint, header, interval kirim)

---

## FASE 5 — Deploy

### Sprint 17 — Deploy BizNet GIO
- [ ] Nginx + PHP-FPM config
- [ ] Supervisor: reverb + queue worker
- [ ] SSL via Certbot
- [ ] Cron backup MySQL harian
- [ ] Schedule `CleanExportFiles` hourly
- [ ] `php artisan migrate --force && php artisan db:seed --force`
- [ ] Setup monitor dinding: buka `/display/{token}`, Chrome kiosk mode
- [ ] Smoke test: login, submit log Flutter, IoT POST, cek dashboard, cek display monitor

---

## 📌 Aturan Vibe Coding

1. Satu sprint per sesi — jangan loncat.
2. Test setiap endpoint sebelum lanjut.
3. Selalu attach `CONTEXT.md` di awal sesi baru.
4. Refer ke `NAMING.md` untuk nama file/class baru.
5. Refer ke `API_CONTRACT.md` untuk format request/response.
6. Refer ke `FLUTTER_STATE.md` saat membuat provider baru.
