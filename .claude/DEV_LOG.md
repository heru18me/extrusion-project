# DEV_LOG.md — Development Journal ExtruVision
> Dokumentasi proses pengembangan untuk referensi pribadi dan bahan skripsi BAB 4.
> Update setiap selesai satu session coding.

---

## 📋 Info Project

| Item | Detail |
|------|--------|
| **Nama Aplikasi** | ExtruVision |
| **Developer** | Heru Gunawan — NIM 1122100070 |
| **Institusi** | Universitas STEKOM |
| **Program Studi** | S1 Teknik Informatika |
| **Tech Stack** | Laravel 12 + Flutter 3.29 + MySQL 8 |
| **Tools** | VS Code + Claude Code + Antigravity |
| **Repository** | github.com/[username]/extrusion-project |

---

## 🗓️ Session Log

---

### Session 1 — Sprint 0-6: Laravel Backend
**Tanggal:** [isi tanggal]
**Tool:** Antigravity
**Status:** ✅ Selesai

#### Tasks Completed:
- Setup project Laravel 12
- Migration semua tabel (users, machines, heater_configs, products, machine_logs, heater_values, iot_sensor_readings, device_tokens, display_settings)
- Models + Relationships
- Seeders (UserSeeder, MachineSeeder, HeaterConfigSeeder, ProductSeeder, DisplaySettingSeeder)
- Auth API (login, logout, me, verify-password)
- Machine API + HeaterConfig API + DeviceToken API
- Product API + User API (+ delete + reset password)
- Log API + Calculation validation
- IoT API (POST readings, GET latest)
- Display Settings API + public token
- Export PDF/Excel (queue jobs)
- WebSocket event MachineLogUpdated

#### Key Decisions:
- Login pakai `operator_number` + `password` (bukan email)
- `operator_number` disimpan sebagai string agar leading zero terjaga
- Route `machines/status` didaftarkan SEBELUM `machines/{id}`
- Password default: `ext123` (min 6 char)
- IoT auth pakai `X-Device-Token` header (bukan Sanctum)

#### Issues & Solutions:
| Issue | Solution |
|-------|----------|
| Route conflict machines/status vs machines/{id} | Register status route first |
| Leading zero hilang di operator_number | Store as string, not integer |
| Email tidak diperlukan di app internal | Remove email column entirely |

---

### Session 2 — Sprint 7-8: Flutter Setup + Auth + Operator Form
**Tanggal:** [isi tanggal]
**Tool:** Antigravity
**Status:** ✅ Selesai

#### Tasks Completed:
- Flutter project setup + folder structure
- DioClient + AuthInterceptor
- Hive boxes: pending_logs, auth_data, app_settings
- AuthRepository + authProvider
- LoginScreen
- go_router dengan role-based redirect
- SessionLockService + SessionLockScreen
- sessionLockProvider
- CalculationUtils (semua formula + guard division-by-zero)
- MachineRepository, ProductRepository, OperatorRepository
- logFormProvider + calculationProvider
- OperatorHomeScreen lengkap

#### Key Decisions:
- Gunakan Riverpod untuk semua state management
- go_router untuk navigasi (bukan Navigator.push)
- Hive untuk local storage (offline queue + auth data)
- Session lock timer di AppLifecycleObserver

#### Formulas Implemented:
```dart
kapasitas = (value / max) * 100        // null if max <= 0
output    = (layer * density * thickness * width * 60 * speed) / 1000000
yield     = output / rpm               // null if rpm <= 0
bur       = (width / effectiveSize) * 0.6368  // null if size <= 0
```

---

### Session 3 — Sprint 9: IoT Auto-fill + Offline Queue
**Tanggal:** [isi tanggal]
**Tool:** Antigravity
**Status:** ✅ Selesai

#### Tasks Completed:
- IotRepository + iotSensorProvider
- Auto-fill RPM, Line Speed, Heater dari ESP32
- LogRepository + submit log
- ConnectivityProvider + OfflineQueueService
- Offline badge + auto-retry
- OperatorUserScreen

#### Key Decisions:
- IoT mode: RPM/Speed/Heater fields disabled (auto-filled)
- Offline queue di Hive → flush otomatis saat online
- applyIotData() dipanggil via ref.listen di OperatorHomeScreen

---

### Session 4 — UI Improvements: Login System Overhaul
**Tanggal:** 22 June 2026
**Tool:** Antigravity + VS Code
**Status:** ✅ Selesai

#### Tasks Completed:
- Rename app: Extrusion Monitor → ExtruVision
- Login: email → operator_number
- Remove email dari seluruh codebase
- Fix header: hapus "Operator ID:" label
- Bottom nav: Home dihapus, tambah About + Sign Out
- AboutScreen dengan konten skripsi lengkap
- Assets placeholder (developer_photo, logo_stekom)
- Splash screen duration 3 detik
- Footer "Developed by Heru Gunawan" di Splash + Login
- Sign Out + Exit → kembali ke splash screen

#### Files Changed:
| File | Change |
|------|--------|
| `users migration` | Remove email, operator_number NOT NULL |
| `User.php` | Remove email dari fillable |
| `LoginRequest.php` | email → operator_number, min:6 |
| `AuthController.php` | where email → where operator_number |
| `UserSeeder.php` | Real names/numbers, password ext123 |
| `user_model.dart` | Remove email, operatorNumber as String |
| `auth_repository.dart` | Payload: operator_number |
| `login_screen.dart` | Email field → Operator number field |
| `splash_screen.dart` | Duration 3s, footer added |
| `operator_home_screen.dart` | Header fix, bottom nav update |
| `about_screen.dart` | New file — thesis info |
| `app_router.dart` | Add /about route |

#### Key Lessons:
- `operator_number.toString()` wajib di fromJson untuk preserve leading zeros
- Gunakan `controller.text` langsung — jangan `int.parse()`
- Sign out harus ke `/` (splash), bukan `/login`
- Hidden files (`.claude/`) tidak terlihat di Finder Mac — tekan `Cmd+Shift+.`

---

### Session 5 — UI Improvements: OperatorHomeScreen
**Tanggal:** 23 June 2026
**Tool:** Claude Code VS Code
**Status:** ✅ Selesai

#### Tasks Completed:
- Fix IoT badge miring/diagonal di Machine Parameters
- Fix overflow 72 pixels di Machine Parameters header
- Modern power toggle dengan power icon
- Quick remarks chips (horizontal scroll) untuk off_note
- Commit ke GitHub

#### Bugs Fixed:
| Bug | Root Cause | Solution |
|-----|-----------|----------|
| IoT badge miring | Inner Row defaulting to MainAxisSize.max | Add `mainAxisSize: MainAxisSize.min` |
| Machine Parameters overflow 72px | Long title + badge tidak muat 1 baris | Change Row to Column layout |
| Toggle terlalu kecil | Default Flutter Switch size | Transform.scale → SizedBox + FittedBox |

#### UI Improvements:
- **Power Toggle**: SizedBox(width:100, height:40) + FittedBox
  - Green track/thumb saat ON
  - Red track/thumb saat OFF
  - Power icon di dalam thumb
  - Dark outline border
- **Quick Remarks Chips**: 6 preset downtime reasons
  - Horizontal scroll (SingleChildScrollView)
  - Append ke off_note dengan ", " separator
  - Visible only when machine OFF

#### Key Lessons:
- `Transform.scale` → scale semua arah (tidak bisa kontrol width/height terpisah)
- `SizedBox + FittedBox(fit: BoxFit.fill)` → kontrol width dan height terpisah
- `MainAxisSize.min` penting untuk Row yang ada di dalam Row lain
- Claude Code context window terbatas — mulai session baru setiap task besar

---

### Session 6 — Sprint 10: Flutter Admin Screens (Complete)
**Tanggal:** 1–2 July 2026
**Tool:** VS Code + Claude Code
**Status:** ✅ Selesai

#### Tasks Completed:

**Admin Screens (10 screens):**
- ✅ AdminHomeScreen — SliverAppBar gradient, machine grid 62 mesin, summary strip, live polling 5s, IoT badge A3/B10
- ✅ EngineeringScreen — yield chart fl_chart, machine selector grouped A/B/C/D, stats row Avg/Max/Min
- ✅ HistoryScreen — filter panel (date/machine/customer/shift), paginated log cards, export PDF/Excel
- ✅ ParameterScreen — full operator form mirror, customer→product filter, multi-screw heater grouping
- ✅ SettingScreen — machine CRUD, add/edit bottom sheet, toggle active, navigate to heater/IoT
- ✅ SettingHeaterScreen — heater zones grouped by screw (A-OUT/B-MID/C-INNER), add/edit/toggle
- ✅ SettingIotScreen — input mode switcher manual/iot, device token generate/revoke, clipboard copy
- ✅ ProductScreen — customer filter chips, 9-field form, import Excel fallback
- ✅ CustomerScreen — CRUD customers, live product count, deactivate confirm
- ✅ AdminUserScreen — 51 users, filter by position, avatar initials, reset password

**Supporting Files Created/Updated:**
- log_provider.dart — YieldPoint, yieldChartProvider, logHistoryProvider (applyFilter, loadMore, export)
- customer_model.dart, customer_repository.dart, customer_provider.dart
- heater_config_repository.dart — CRUD heater zones
- product_model.dart, product_repository.dart — + customerId, customerName, revision, etc.
- operator_repository.dart, operator_provider.dart — + allUsersProvider, full CRUD
- machine_provider.dart, machine_repository.dart — + allMachinesProvider, allHeatersProvider
- api_endpoints.dart — semua endpoint baru
- app_router.dart — semua 9 admin routes terdaftar
- admin_drawer.dart — hamburger menu + dark mode toggle

**UI Improvements:**
- Drawer navigation (hamburger menu) menggantikan bottom nav bar
- Custom dark power toggle (dark bg, green glow, OFF/ON labels, sliding thumb)
- Splash + Login screen redesign — gradient biru gelap, logo besar
- About screen redesign — full gradient, logo STEKOM + developer info
- Login: ID number label, hide logo saat keyboard, card stick to bottom
- position/jabatan di operator home screen header

#### Bugs Fixed:
| Bug | Root Cause | Solution |
|-----|-----------|----------|
| App crash on startup | `ref.listen()` di `initState()` | Pindah ke `build()` method |
| App crash (emulator) | GPU rendering issue emulator lama | Ganti ke emulator sdk gphone64 arm64 |
| Splash logo tidak muncul | Logo background hitam + app crash | Ganti logo PNG transparent 800x800 |
| History connection error | `MachineLogModel.fromJson()` null cast | Fix `(json[key] ?? 0.0 as num)` → `((json[key] ?? 0.0) as num)` |
| History parse error | `machine_id` + `operator_id` null di API | Cast ke `int?` dengan fallback 0 |
| Users Engineer kosong | `/api/v1/operators` hanya return role='operator' | Remove role filter di UserController |
| position kosong di header | `AuthController.formatUser()` tidak include position | Tambah position + department ke formatUser() |
| Login overflow 58px | Flexible tidak shrink cukup saat keyboard | Hide logo saat keyboard visible, mainAxisAlignment.end |
| Login card floating | Column tidak push card ke bottom | mainAxisAlignment: MainAxisAlignment.end |
| About back button crash | `GoError: nothing to pop` | Ganti `context.go` → `context.push` dari drawer |

#### Key Learnings:
- `ref.listen()` hanya boleh di dalam `build()` — tidak boleh di `initState()`
- `ref.listenManual()` untuk penggunaan di luar build context (constructor)
- Emulator GPU issue bisa menyebabkan silent crash tanpa Dart exception
- `(json[key] ?? 0.0 as num)` salah — harus `((json[key] ?? 0.0) as num)`
- `context.push()` untuk sub-screens (ada history), `context.go()` untuk main nav
- Laravel `formatUser()` harus include semua field yang dibutuhkan Flutter
- `/api/v1/operators` endpoint harus return semua roles untuk admin screen

#### Files Changed (Flutter):
| File | Change |
|------|--------|
| `app.dart` | Move ref.listen to build() |
| `app_router.dart` | Add 9 admin routes |
| `admin_home_screen.dart` | New — main admin dashboard |
| `engineering_screen.dart` | New — yield chart |
| `history_screen.dart` | New — log history |
| `parameter_screen.dart` | New — admin form |
| `setting_screen.dart` | New — machine CRUD |
| `setting_heater_screen.dart` | New — heater zones |
| `setting_iot_screen.dart` | New — IoT config |
| `product_screen.dart` | New — product management |
| `customer_screen.dart` | New — customer management |
| `admin_user_screen.dart` | New — user management |
| `admin_drawer.dart` | New — shared drawer |
| `splash_screen.dart` | Redesign gradient + logo |
| `login_screen.dart` | Redesign + overflow fix |
| `about_screen.dart` | Redesign gradient dark |
| `machine_log_model.dart` | Fix null cast + new fields |
| `user_model.dart` | Add position + department |
| `heater_config_model.dart` | Add screwName + isMultiScrew |
| `product_model.dart` | Add customer fields |
| `log_provider.dart` | Add history provider |
| `customer_provider.dart` | New |
| `operator_provider.dart` | Add allUsersProvider |
| `machine_provider.dart` | Add allMachinesProvider, allHeatersProvider |

#### Files Changed (Laravel):
| File | Change |
|------|--------|
| `AuthController.php` | Add position + department to formatUser() |
| `UserController.php` | Remove role filter from operators endpoint |

---

### Session 7 — Sprint 11-12: Web Dashboard + Wall Display
**Tanggal:** [isi tanggal hari ini]
**Tool:** VS Code + Claude Code + Claude.ai
**Status:** ✅ Selesai

#### Tasks Completed:
- Sprint 11: Web auth session-based, sidebar + dark mode, dashboard grid 62 mesin, Alpine polling 5 detik
- Sprint 12: Public display endpoint, fullscreen wall display, display settings page, auto-slide + ticker banner

#### Key Learnings:
- Tailwind v4 dark mode WAJIB: @custom-variant dark (&:where(.dark, .dark *))
- Collection::where() loose comparison — null == false, gunakan strict ===
- Alpine.data() di script tag untuk komponen kompleks — bukan inline x-data
- MachineStatusService di-extract agar API dan Web tidak duplikat query

#### Tests:
- 31 tests passing, 114 assertions, 0 regressions

---

### Session 8 — Sprint 13: Web History + Export
**Tanggal:** 4 July 2026
**Tool:** VS Code + Claude Code + Claude.ai
**Status:** ✅ Selesai

#### Tasks Completed:
- History page dengan filter panel (machine, customer, shift, date range)
- Default 7 hari terakhir, server-side pagination 50 records
- scopeFiltered() di MachineLog model — reusable filter query
- Export PDF + Excel direct download, validasi max 31 hari
- 12 new tests (HistoryTest + HistoryExportTest)

#### Tests:
- 43 tests passing, 143 assertions, 0 regressions

---

### Session 9 — Sprint 14: Web Dashboard CRUD Pages
**Tanggal:** 5 July 2026
**Tool:** VS Code + Claude Code + Claude.ai
**Status:** ✅ Selesai

#### Tasks Completed:
- T1: Web Customer page — list, add, edit, toggle active
- T2: Web Product page — list, filter by customer, add, edit, toggle active
- T3: Web Setting: Machine list — add, edit, toggle active, link to heater/IoT
- T4: Web Setting: Heater zones — grouped display for multi-screw, flat for single-screw
- T5: Web Setting: IoT device token — generate (one-time plain token), revoke
- T6: Web User page — add, edit, toggle, reset password, delete, self-delete guard
- T7: Feature tests — 33 new tests across 4 test files

#### Key Learnings:
- Route name collision: API routes (api.php) already use plural names (customers.store,
  users.destroy, etc). Web mutating routes must use singular prefixes (customer.*,
  product.*, setting.*, user.*) to avoid collision. Only GET index routes use plural
  (customers, products, settings, users) for sidebar routeIs() detection.
- Tailwind v4 build requirement: classes not present at build time are excluded from
  compiled CSS. npm run build must run after each new page before browser testing —
  stale CSS (not code bugs) caused modal rendering issue in T5.
- Alpine.js inline x-data limitation: complex components must use Alpine.data() in
  a script tag — not inline x-data.
- No model factories for Machine, Customer, Product, HeaterConfig, DeviceToken —
  tests use direct Model::create() instead.
- IoT token security pattern: generate plain token with Str::random(40), store SHA256
  hash, flash plain text to session once — never stored in DB.

#### Tests:
- 76 tests passing, 203 assertions, 0 regressions
- New test files: CustomerWebTest, ProductWebTest, SettingWebTest, UserWebTest

---

### Session 10 — Sprint 15: IoT Integration (A3 + B10)
**Tanggal:** 7–8 July 2026
**Tool:** VS Code + Claude Code
**Status:** ✅ Selesai

#### Tasks Completed:
- T1: IotController — `store()` (ESP32 upsert satu baris per mesin) + `latest()` (Flutter/Web auto-fill), StoreIotReadingRequest validation
- T2: IotTest — 10 feature test scenarios (valid/invalid token, upsert behavior, wrong machine 403, role access, no data 404, unauthenticated 401)
- T3/T4: Simulasi ESP32 via `php artisan tinker` + cURL (hardware fisik belum tersedia)

#### ESP32 Simulation (cURL Reference):
> ESP32 hardware belum tersedia — endpoint IoT diverifikasi via simulasi cURL memakai device token
> asli yang di-generate lewat `php artisan tinker` untuk mesin A3 dan B10, bukan mock/stub.

```bash
# 1. Generate device token via tinker (plain token hanya tampil sekali, disimpan sebagai SHA256 hash)
php artisan tinker --execute="
\$machine = App\Models\Machine::where('machine_number', 'A3')->firstOrFail();
\$plain = Illuminate\Support\Str::random(40);
App\Models\DeviceToken::create([
    'machine_id' => \$machine->id,
    'name' => 'ESP32 A3 Test',
    'token' => App\Models\DeviceToken::hashToken(\$plain),
    'is_active' => true,
    'created_at' => now(),
]);
echo \$plain;
"

# 2a. POST valid reading (ESP32 → server) — expect 200
curl -X POST http://127.0.0.1:8000/api/v1/iot/readings/{machine_id} \
  -H "X-Device-Token: {plain_token}" \
  -H "Content-Type: application/json" \
  -d '{"rpm":45.5,"line_speed":12.3,"blower_hz":30.0,"heater_data":[{"zone":"C1","temp":180}],"recorded_at":"2026-07-08T10:00:00"}'
# → 200 {"message":"Sensor data saved successfully."}

# 2b. GET latest reading (Flutter/Web, sebagai admin) — expect 200 + data
curl -X GET http://127.0.0.1:8000/api/v1/iot/readings/latest/{machine_id} \
  -H "Authorization: Bearer {sanctum_token}" \
  -H "Accept: application/json"
# → 200 {"data":{"machine_id":1,"machine_number":"A3","rpm":45.5,...}}

# 2c. POST dengan token salah/invalid — expect 401
curl -X POST http://127.0.0.1:8000/api/v1/iot/readings/{machine_id} \
  -H "X-Device-Token: WRONG_TOKEN_12345" \
  -H "Content-Type: application/json" \
  -d '{"rpm":45.5,"line_speed":12.3,"recorded_at":"2026-07-08T10:00:00"}'
# → 401 {"message":"Device token is invalid or inactive."}

# 2d. POST tanpa recorded_at — expect 422
# WAJIB sertakan "Accept: application/json", tanpa header ini Laravel akan
# redirect 302 karena request dianggap datang dari form web biasa.
curl -X POST http://127.0.0.1:8000/api/v1/iot/readings/{machine_id} \
  -H "X-Device-Token: {plain_token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"rpm":45.5,"line_speed":12.3}'
# → 422 {"message":"The recorded at field is required.","errors":{"recorded_at":[...]}}

# 3. Revoke test token setelah verifikasi selesai (hapus dari DB, bukan soft-disable)
php artisan tinker --execute="
App\Models\DeviceToken::where('machine_id', 1)->where('name', 'ESP32 A3 Test')->delete();
"
```

#### ESP32 Simulation — Machine B10 (Task 4/4):
> Simulasi kedua dijalankan untuk mesin B10 (machine_id 28) memakai device token asli baru
> untuk membuktikan endpoint IoT bekerja generik untuk mesin manapun, bukan hanya A3.

```bash
# 1. Generate device token B10 via tinker (hapus token lama dulu jika ada)
php artisan tinker --execute="
\$machine = App\Models\Machine::where('machine_number', 'B10')->firstOrFail();
App\Models\DeviceToken::where('machine_id', \$machine->id)->delete();
\$plain = Illuminate\Support\Str::random(40);
App\Models\DeviceToken::create([
    'machine_id' => \$machine->id,
    'name' => 'ESP32 B10 Test',
    'token' => App\Models\DeviceToken::hashToken(\$plain),
    'is_active' => true,
    'created_at' => now(),
]);
echo \$plain;
"
# → Machine ID: 28

# 2a. POST valid reading — expect 200
curl -X POST http://127.0.0.1:8000/api/v1/iot/readings/28 \
  -H "X-Device-Token: {plain_token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"rpm":38.2,"line_speed":15.7,"blower_hz":28.5,"heater_data":[{"zone":"C1","temp":175}],"recorded_at":"2026-07-08T11:00:00"}'
# → 200 {"message":"Sensor data saved successfully."}

# 2b. GET latest reading (admin Sanctum token) — expect 200 + data
curl -X GET http://127.0.0.1:8000/api/v1/iot/readings/latest/28 \
  -H "Authorization: Bearer {sanctum_token}" \
  -H "Accept: application/json"
# → 200 {"data":{"machine_id":28,"machine_number":"B10","rpm":38.2,"line_speed":15.7,"blower_hz":28.5,"heater_data":[{"temp":175,"zone":"C1"}],"recorded_at":"2026-07-08T11:00:00.000000Z"}}

# 2c. POST dengan token salah — expect 401
curl -X POST http://127.0.0.1:8000/api/v1/iot/readings/28 \
  -H "X-Device-Token: WRONG_TOKEN_98765" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"rpm":38.2,"line_speed":15.7,"recorded_at":"2026-07-08T11:00:00"}'
# → 401 {"message":"Device token is invalid or inactive."}

# 2d. POST tanpa recorded_at — expect 422
curl -X POST http://127.0.0.1:8000/api/v1/iot/readings/28 \
  -H "X-Device-Token: {plain_token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"rpm":38.2,"line_speed":15.7}'
# → 422 {"message":"The recorded at field is required.","errors":{"recorded_at":[...]}}

# 3. Cleanup — revoke B10 device token, hapus sensor reading, revoke admin Sanctum token
php artisan tinker --execute="
App\Models\DeviceToken::where('machine_id', 28)->where('name', 'ESP32 B10 Test')->delete();
App\Models\IotSensorReading::where('machine_id', 28)->delete();
App\Models\User::where('role', 'admin')->first()->tokens()->where('name', 'B10 Sim Test')->delete();
"
```

> **Catatan:** Semua endpoint IoT (`POST /iot/readings/{id}` dan `GET /iot/readings/latest/{id}`)
> sudah diverifikasi bekerja dengan benar untuk dua mesin berbeda (A3 dan B10) lewat simulasi
> cURL di atas. Device token, sensor reading, dan admin Sanctum token hasil test dihapus
> kembali dari database setelah verifikasi agar tidak mencemari data.

#### Key Learnings:
- Response 422 (validation error) hanya dikembalikan sebagai JSON jika request menyertakan
  header `Accept: application/json` — tanpa header ini Laravel redirect 302 (default web behavior)
- `CheckDeviceToken` middleware mencocokkan `machine_id` di URL dengan `machine_id` milik token —
  mismatch → 403, token tidak ditemukan/nonaktif → 401
- `DeviceToken::hashToken()` (SHA256) dipakai baik saat generate maupun saat verifikasi di middleware

#### Tests:
- 86 tests passing, 231 assertions, 0 regressions

---

## 📦 Packages Used

### Flutter
| Package | Version | Fungsi |
|---------|---------|--------|
| flutter_riverpod | latest | State management |
| go_router | latest | Navigation |
| dio | latest | HTTP client |
| hive_flutter | latest | Local storage |
| fl_chart | latest | Charts |
| connectivity_plus | latest | Network status |
| dropdown_search | ^6.0.1 | Searchable dropdown |

### Laravel
| Package | Fungsi |
|---------|--------|
| laravel/sanctum | API authentication |
| laravel/reverb | WebSocket |
| maatwebsite/excel | Export Excel |
| barryvdh/laravel-dompdf | Export PDF |

---

## 🐛 Bug Log

| # | Bug | Screen | Status | Solution |
|---|-----|--------|--------|----------|
| 1 | NoSuchMethodError: email | My Profile | ✅ Fixed | Remove user.email reference |
| 2 | App stuck di splash | Splash | ✅ Fixed | --host=0.0.0.0 untuk Laravel |
| 3 | IoT badge miring | OperatorHome | ✅ Fixed | mainAxisSize: MainAxisSize.min |
| 4 | Machine Parameters overflow | OperatorHome | ✅ Fixed | Column layout untuk header |
| 5 | Toggle tidak bisa resize horizontal | OperatorHome | ✅ Fixed | SizedBox + FittedBox |

---

## 💡 Tips & Tricks

### Flutter
```dart
// Preserve leading zeros dari JSON
operatorNumber = json['operator_number'].toString();

// Detect light/dark mode
final isDark = Theme.of(context).brightness == Brightness.dark;

// Append text ke controller
final current = controller.text.trim();
final newText = current.isEmpty ? text : '$current, $text';
controller.text = newText;

// Row dengan badge — prevent overflow
Row(
  mainAxisSize: MainAxisSize.min, // ← wajib jika Row di dalam Row
  children: [...],
)
```

### Laravel
```php
// Login dengan operator_number
User::where('operator_number', $request->operator_number)
    ->first();

// Cek user punya log sebelum delete
if ($user->machineLogs()->exists()) {
    return response()->json(['message' => '...'], 422);
}
```

### Alpine.js
```javascript
// ❌ SALAH — inline x-data untuk komponen kompleks
<div x-data="{ 
    escapeHtml(s) { return s.replace(/&/g, '&amp;') }
}">

// ✅ BENAR — gunakan Alpine.data() di <script> tag
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('myComponent', () => ({
        escapeHtml(s) { return s.replace(/&/g, '&amp;') }
    }));
});
</script>
<div x-data="myComponent">

// Inline x-data HANYA aman untuk ekspresi sederhana:
<div x-data="{ open: false }">
```
> Karakter &, <, >, backtick di dalam x-data attribute di-parse browser
> sebagai HTML sebelum Alpine jalan — menyebabkan JS bocor ke halaman.
> Selalu pakai Alpine.data() untuk komponen dengan methods kompleks.


### VS Code + Claude Code
- `@filename` → reference file langsung di chat
- `Cmd + Shift + .` → toggle hidden files di Finder
- Context window 36% tersisa → mulai session baru
- Commit sebelum mulai session baru

---

## 📊 Sprint Progress

| Sprint | Description | Status |
|--------|-------------|--------|
| 0 | Laravel Setup | ✅ Done |
| 1 | Migrations, Models, Seeders | ✅ Done |
| 2 | Auth API | ✅ Done |
| 3 | Machine, Heater, Device Token API | ✅ Done |
| 4 | Product & User API | ✅ Done |
| 5 | Log API + Calculation + Display | ✅ Done |
| 6 | Export + WebSocket | ✅ Done |
| 7 | Flutter Setup + Auth + Session Lock | ✅ Done |
| 8 | Operator Form + Calculations | ✅ Done |
| 9 | IoT Auto-fill + Offline Queue | ✅ Done |
| 9+ | UI Improvements OperatorHomeScreen | ✅ Done |
| **10** | **Flutter Admin Screens** | **✅ Done** |
| 10+ | Backend scope changes (customers, screw_name, position) | 🔄 Pending |
| **11** | **Web Dashboard + Auth + Dashboard Grid** | **✅ Done** |
| **12** | **Wall Display + Display Settings** | **✅ Done** |
| **13** | **Web History + Export** | **✅ Done** |
| 14 | Web Dashboard (Setting, Product, Customer, User) | ✅ Done |
| **15-16** | **IoT Integration (A3 + B10)** | **✅ Done** |
| 17 | Deploy BizNet GIO | ⏳ Pending |

### Sprint 10 Detail:
| Screen | Status |
|--------|--------|
| AdminHomeScreen | ✅ Done |
| EngineeringScreen | ✅ Done |
| HistoryScreen | ✅ Done |
| ParameterScreen | ✅ Done |
| SettingScreen | ✅ Done |
| SettingHeaterScreen | ✅ Done |
| SettingIotScreen | ✅ Done |
| ProductScreen | ✅ Done |
| CustomerScreen | ✅ Done |
| AdminUserScreen | ✅ Done |

---

## 🎓 Untuk Skripsi BAB 4

### Implementasi yang Sudah Selesai:
1. **Autentikasi** — operator_number + password, session lock
2. **Form Input Operator** — semua parameter mesin + kalkulasi real-time
3. **IoT Integration** — ESP32 auto-fill via iotSensorProvider
4. **Offline Queue** — Hive local storage + auto-retry
5. **About Page** — info developer + universitas
6. **Web Dashboard** — history + filter + export PDF/Excel
7. **Wall Display** — fullscreen, auto-slide, ticker banner, public token
8. **Web Dashboard CRUD** — setting mesin, heater zones, IoT token, product, customer, user management

### Screenshot yang Perlu Diambil untuk BAB 4:
- [ ] Splash screen
- [ ] Login screen
- [ ] OperatorHomeScreen (Machine Setup + Customer/Product selector)
- [ ] OperatorHomeScreen (Machine Parameters — IoT mode, A3 or B10)
- [ ] OperatorHomeScreen (Heater Zones — multi-screw grouping)
- [ ] OperatorHomeScreen (Calculated Results)
- [ ] Machine OFF dengan quick remarks chips
- [ ] Session Lock screen
- [ ] My Profile screen (with position + department)
- [ ] About screen
- [ ] AdminHomeScreen — machine grid all groups (A/B/C/D)
- [ ] EngineeringScreen — yield chart with machine selector
- [ ] HistoryScreen (nanti)
- [ ] SettingScreen (nanti)
- [ ] CustomerScreen (nanti)
- [x] Web Dashboard — login page
- [x] Web Dashboard — machine grid semua group
- [x] Web Dashboard — dark mode
- [x] Web Dashboard — history page dengan data
- [x] Web Dashboard — export PDF/Excel
- [x] Wall Display — fullscreen dengan auto-slide
- [x] Wall Display — ticker banner
- [x] Display Settings — URL management
- [ ] Web Setting — machine list + add/edit modal
- [ ] Web Setting — heater zones (multi-screw grouped)
- [ ] Web Setting — IoT token page + one-time token box
- [ ] Web Products — list + filter by customer
- [ ] Web Customers — list + add/edit modal
- [ ] Web Users — list + role/status badges

---

> Update file ini setiap selesai session coding.
> File ini adalah dokumentasi teknis untuk BAB 4 Skripsi.
