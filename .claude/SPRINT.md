# SPRINT.md — Urutan Pengerjaan
> **Versi 2.0** — Updated 8 July 2026. Semua fase 1–4 selesai.
> Selesaikan satu sprint sebelum lanjut ke berikutnya.

---

## 🗺️ Gambaran Fase

```
Fase 1: Laravel Backend (Sprint 0–6)   ✅ Done
Fase 2: Flutter App    (Sprint 7–10)   ✅ Done
Fase 3: Web Dashboard  (Sprint 11–14)  ✅ Done
Fase 4: IoT            (Sprint 15–16)  ✅ Done
Fase 5: Deploy         (Sprint 17)     ⏳ Next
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

## FASE 5 — Deploy ⏳ Next

### Sprint 17 — Deploy BizNet GIO
Target: VPS BizNet GIO NEO Lite MS 4.2 (2 vCPU, 4GB RAM, 60GB SSD)

#### Phase 1 — Persiapan VPS
- [ ] Beli VPS BizNet GIO + beli domain (DomaiNesia)
- [ ] Point DNS domain → IP VPS
- [ ] SSH security (disable root login, setup SSH key)

#### Phase 2 — Install Stack
- [ ] Nginx + PHP 8.3-FPM + MySQL 8 + Composer + Node.js
- [ ] PHP extensions: mbstring, xml, bcmath, curl, zip, gd, pdo_mysql
- [ ] PHP-FPM `pm.max_children = 20–25`

#### Phase 3 — Deploy Laravel
- [ ] Clone repo dari GitHub
- [ ] `composer install --no-dev`
- [ ] Setup `.env` production
- [ ] `php artisan migrate --force`
- [ ] `php artisan db:seed` (MachineLogSeeder untuk data demo)
- [ ] `npm run build` + `php artisan storage:link`
- [ ] Nginx config + file permissions

#### Phase 4 — Supervisor
- [ ] Queue worker: `php artisan queue:work`
- [ ] Laravel Reverb: `php artisan reverb:start`
- [ ] Supervisor config untuk kedua proses

#### Phase 5 — SSL
- [ ] Certbot + Let's Encrypt untuk HTTPS
- [ ] Auto-renew cert

#### Phase 6 — Connectivity Test
- [ ] Web dashboard accessible dari browser
- [ ] Flutter app connect ke URL production
- [ ] ESP32 POST ke URL production
- [ ] Wall display `/display/{token}` jalan dari TV/browser

---

## 📌 Aturan

1. Satu sprint per sesi — jangan loncat
2. `php artisan test` harus pass sebelum commit Laravel
3. `flutter analyze` harus pass sebelum commit Flutter
4. Commit sebelum pindah chat baru
5. Update DEV_LOG setiap selesai session

---

## 📊 Test Count (8 July 2026)

```
Laravel : 86 tests, 231 assertions, 0 regressions
Flutter : flutter analyze → no issues
```
