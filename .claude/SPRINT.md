# SPRINT.md — Urutan Pengerjaan
> **Versi 2.2** — Updated 20 September 2026. Sprint 18 Target Metrics selesai. Production live di extruvision.my.id.
> Selesaikan satu sprint sebelum lanjut ke berikutnya.

---

## 🗺️ Gambaran Fase

```
Fase 1: Laravel Backend (Sprint 0–6)   ✅ Done
Fase 2: Flutter App    (Sprint 7–10)   ✅ Done
Fase 3: Web Dashboard  (Sprint 11–14)  ✅ Done
Fase 4: IoT            (Sprint 15–16)  ✅ Done
Fase 5: Deploy         (Sprint 17)     ✅ Done
Fase 6: New Metrics    (Sprint 18)     ✅ Done
```

---

## FASE 1 — Laravel Backend ✅ Done

### Sprint 0 ✅ — Project Setup
- Laravel 12 project init
- Folder structure + `.env` config
- MySQL database `extrusion_monitor`

### Sprint 1 ✅ — Migrations, Models & Seeders
- Migrations: users, machines, heater_configs, products, machine_logs,
  heater_values, iot_sensor_readings, device_tokens, display_settings
- Models + Relationships semua tabel
- Seeders: UserSeeder (51 users), MachineSeeder (62 mesin),
  HeaterConfigSeeder, CustomerSeeder, ProductSeeder, DisplaySettingSeeder

### Sprint 2 ✅ — Auth API
- `POST /api/v1/auth/login` — operator_number + password (NO email)
- `POST /api/v1/auth/logout`
- `GET  /api/v1/auth/me`
- `POST /api/v1/auth/verify-password`

### Sprint 3 ✅ — Machine, Heater & Device Token API
- Machine CRUD + toggle active + status endpoint
- HeaterConfig CRUD per mesin
- DeviceToken generate + revoke (SHA256 hash)
- CheckDeviceToken middleware (`X-Device-Token` header)

### Sprint 4 ✅ — Product & User API
- Product CRUD + toggle + filter by customer
- User/Operator CRUD + delete + reset password

### Sprint 5 ✅ — Log API + Display Settings
- `POST /api/v1/logs` — submit log produksi + kalkulasi
- `GET  /api/v1/logs` + filter + pagination
- `GET  /api/v1/logs/yield/{machine_id}`
- Display Settings API + public token generate/revoke

### Sprint 6 ✅ — Export + WebSocket
- Export PDF + Excel via queue jobs (ExportPdfJob, ExportExcelJob)
- `CleanExportFiles` artisan command
- WebSocket event `MachineLogUpdated` via Laravel Reverb
- Private channel `private-machine.{machine_id}`

---

## FASE 2 — Flutter App ✅ Done

### Sprint 7 ✅ — Flutter Setup + Auth + Session Lock
- Flutter project setup + folder structure
- DioClient + AuthInterceptor (Sanctum Bearer)
- Hive boxes: pending_logs, auth_data, app_settings
- AuthRepository + authProvider
- LoginScreen + go_router role-based redirect
- SessionLockService + SessionLockScreen

### Sprint 8 ✅ — Flutter Operator Form + Kalkulasi Real-time
- CalculationUtils (output, yield, BUR, kapasitas — guard div/0)
- MachineRepository, ProductRepository, OperatorRepository
- logFormProvider + calculationProvider
- OperatorHomeScreen lengkap (Machine Setup, Parameters, Heater Zones, Results)

### Sprint 9 ✅ — IoT Auto-fill + Submit + Offline Queue
- IotRepository + iotSensorProvider
- Auto-fill RPM/Speed/Heater dari ESP32 data
- LogRepository + submit log ke backend
- ConnectivityProvider + OfflineQueueService (Hive)
- Offline badge + auto-retry saat online

### Sprint 9+ ✅ — UI Improvements OperatorHomeScreen
- Power toggle modern (green/red, power icon)
- Quick remarks chips untuk off_note (horizontal scroll)
- Searchable dropdown (operator, machine, product)
- Gradient header + side-by-side Cancel/Save buttons

### Sprint 10 ✅ — Flutter Admin Screens (10 screens)
- AdminHomeScreen — machine grid 62 mesin, summary strip, polling 5s
- EngineeringScreen — yield chart (fl_chart), stats Avg/Max/Min
- HistoryScreen — filter panel, paginated log cards, export PDF/Excel
- ParameterScreen — mirror operator form untuk admin
- SettingScreen — machine CRUD + toggle active
- SettingHeaterScreen — zona heater grouped by screw_name
- SettingIotScreen — input mode switcher, device token generate/revoke
- ProductScreen — CRUD + customer filter chips
- CustomerScreen — CRUD customers
- AdminUserScreen — 51 users, filter by position, reset password
- AdminDrawer + dark mode toggle
- Splash + Login redesign (gradient biru gelap, logo)
- AboutScreen — info developer + universitas + skripsi

---

## FASE 3 — Web Dashboard ✅ Done

### Sprint 11 ✅ — Web Auth + Dashboard Grid
- Tailwind v4 + Alpine.js setup via Vite
- Session-based auth (`operator_number`, admin only)
- EnsureWebAdmin middleware
- Sidebar navigation + dark mode toggle (class strategy)
- Dashboard grid 60 mesin grouped A/B/C/D
- MachineStatusService (shared antara API dan Web)
- Alpine polling 5 detik via `/dashboard/status` JSON endpoint

### Sprint 12 ✅ — Wall Display + Display Settings
- Public status endpoint `GET /api/v1/display/status?token=...`
- Fullscreen wall display `/display/{token}` (standalone dark page)
- Alpine polling 5 detik, live clock, summary strip
- Auto-slide A→B→C→D dengan configurable interval
- Group tab bar untuk manual navigation
- Scrolling ticker banner dengan CSS marquee
- Display settings page: columns, interval, auto-slide, public URL

### Sprint 13 ✅ — Web History + Export
- HistoryController + `scopeFiltered()` di MachineLog model
- Filter panel: date range (default 7 hari), machine, customer, shift
- Server-side pagination 50 records + `withQueryString()`
- Export PDF + Excel direct download, validasi max 31 hari
- Status badges ONLINE/OFFLINE, numeric formatting

### Sprint 14 ✅ — Web Setting + Product + Customer + User
- CustomerController — CRUD + toggle, add/edit modal Alpine.data()
- ProductController — CRUD + toggle + filter by customer
- SettingController — machine CRUD, heater zones, IoT device token
- UserController — CRUD + toggle + reset password + delete
- Feature tests: CustomerWebTest, ProductWebTest, SettingWebTest, UserWebTest

### Sprint Bonus ✅ — About Page Web
- About page `/about` dengan info developer, tech stack, universitas
- Sidebar menu item "About" dengan information-circle icon

---

## FASE 4 — IoT Integration ✅ Done

### Sprint 15 ✅ — Backend IoT Endpoint (Implement + Verify)
- Implement `IotController@store` — upsert `iot_sensor_readings`
- Implement `IotController@latest` — return sensor data terbaru
- `StoreIotReadingRequest` dengan validation rules lengkap
- IotTest — 10 test scenarios (valid/invalid token, upsert, 403, 404, 422)
- Simulate ESP32 via cURL untuk A3 + B10 — semua verified ✅
- Documented cURL reference commands di DEV_LOG

### Sprint 16 ✅ — Flutter IoT Verify
- Flutter `iotSensorProvider` sudah ada sejak Sprint 9
- Auto-fill RPM/Speed/Heater dari endpoint `latest` sudah berjalan
- IoT endpoint verified end-to-end via cURL simulation
- ESP32 hardware tersedia — siap untuk live test setelah deploy

---

## FASE 5 — Deploy ✅ Done

### Sprint 17 ✅ — Deploy BizNet GIO (17 September 2026)
VPS: BizNet GIO NEO Lite MS 4.2 (2 vCPU, 4GB RAM, 60GB SSD, West Java DC)
Domain: `extruvision.my.id` — Rp 55,500/tahun (BizNet GIO Domain)

#### Phase 1 — Persiapan VPS ✅
- [x] Beli VPS BizNet GIO + domain `extruvision.my.id`
- [x] Point DNS A @ + A www → 139.190.97.144
- [x] SSH key setup (`extruvision-key.pem`, user: `gunawan`)

#### Phase 2 — Install Stack ✅
- [x] PHP 8.3.33 + semua extensions
- [x] MySQL 8.0.46 — DB: `extrusion_monitor`, user: `extrusion_user`
- [x] Nginx 1.18.0 + WebSocket proxy `/app` → `127.0.0.1:6001`
- [x] Node.js 20.20.2 + Composer 2.10.3

#### Phase 3 — Deploy Laravel ✅
- [x] Clone repo: `/var/www/extrusion-project/extrusion-monitor`
- [x] `php artisan migrate --force` → 19 migrations
- [x] `php artisan db:seed --force` → 51 users, 62 machines, 1241 logs
- [x] `npm run build` + `php artisan optimize`

#### Phase 4–6 — Supervisor + SSL + Connectivity ✅
- [x] Supervisor: extrusion-queue (numprocs=2) + extrusion-reverb — RUNNING
- [x] Let's Encrypt SSL — expires Dec 15 2026, auto-renew
- [x] Flutter APK verified → 42 ONLINE / 18 OFFLINE / 60 Total mesin ✅

---

## FASE 6 — New Metrics ✅ Done

### Sprint 18 ✅ — Target Output, Yield & BUR (20 September 2026)

#### Perubahan Database:
- `machines`: +`target_output_per_shift` (float, nullable) — target kg/shift
- `machines`: +`target_yield` (float, nullable) — target yield value
- `products`: +`target_bur_min` (float, nullable) — minimum BUR target

#### Logika:
- Output per Shift = `output_kg_hr × 12` (client-side, NOT stored in DB)
- Semua target: aktual ≥ target → **OK** (hijau), aktual < target → **Low** (merah)
- Badge style: pill (OK/Low) di web, AppColors badge di Flutter
- `target_bur_min` auto-suggest frontend: HDPE → 3.3, LDPE → 1.5

#### Tasks Selesai:
- [x] Migration: `add_target_output_target_yield_to_machines_table`
- [x] Migration: `add_target_bur_min_to_products_table`
- [x] Machine model + MachineController + StoreMachineRequest + UpdateMachineRequest + formatMachine()
- [x] Product model + ProductController + StoreProductRequest + UpdateProductRequest + formatProduct()
- [x] Machine model: `latestLog()` HasOne relationship (latestOfMany)
- [x] MachineStatusService: eager load `latestLog.product`, 7 new fields
  - target_output_per_shift, target_yield (dari machines)
  - output_kg_hr, output_per_shift (= output_kg_hr × 12), yield_value, bur_value (dari latestLog)
  - target_bur_min (dari latestLog.product)
- [x] Web Dashboard `dashboard/index.blade.php`: Target Produksi section, badge pill OK/Low
- [x] Web Setting `setting/index.blade.php`: target_output_per_shift + target_yield form fields
- [x] Web Product `product/index.blade.php`: target_bur_min field + hint HDPE/LDPE
- [x] SettingController + Web ProductController: validation + save logic
- [x] Flutter MachineModel: `targetOutputPerShift`, `targetYield` (nullable double)
- [x] Flutter ProductModel: `targetBurMin` (nullable double)
- [x] Flutter CalculationResult: `outputPerShift` (= outputKgHr × 12, client-side)
- [x] Flutter OperatorHomeScreen: "Target Produksi" section — OK/Low badge per metric
- [x] Flutter SettingScreen: form target per mesin + `_buildOptionalNumericField` helper
- [x] Flutter ProductScreen: target_bur_min form + HDPE/LDPE auto-suggest logic

#### Deployment Sprint 18:
- Laravel commit: `feat(laravel): Sprint 18 — target output/yield/BUR metrics`
- Flutter commit: `feat(flutter): Sprint 18 — target metrics display`
- VPS: migrate + npm build + optimize + supervisorctl restart ✅

---

## 📌 Aturan

1. Satu sprint per sesi — jangan loncat
2. `php artisan test` harus pass sebelum commit Laravel
3. `flutter analyze` harus pass sebelum commit Flutter
4. Commit sebelum pindah chat baru
5. Update DEV_LOG setiap selesai session
6. `supervisorctl` di VPS perlu `sudo`
7. Jika `git pull` error dubious ownership: `git config --global --add safe.directory /var/www/extrusion-project`

---

## 📊 Test Count (20 September 2026)

```
Laravel : 86 tests, 231 assertions, 0 regressions
Flutter : flutter analyze → no issues
Deploy  : Production live @ extruvision.my.id ✅
Sprint 18: Target Output/Yield/BUR metrics — DONE ✅
```
