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

### Session 6 — UI Improvements: Searchable Dropdown
**Tanggal:** [isi tanggal]
**Tool:** Claude Code VS Code
**Status:** 🔄 In Progress

#### Tasks Planned:
- [ ] Add package `dropdown_search: ^6.0.1`
- [ ] Searchable dropdown untuk Operator
- [ ] Searchable dropdown untuk Machine
- [ ] Searchable dropdown untuk Product
- [ ] Test search by name dan number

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
| **10** | **Flutter Admin Screens** | **🔄 In Progress** |
| 10+ | Backend scope changes (customers, screw_name, position) | 🔄 Pending |
| 11-14 | Web Dashboard | ⏳ Pending |
| 15-16 | IoT Integration (A3 + B10) | ⏳ Pending |
| 17 | Deploy BizNet GIO | ⏳ Pending |

### Sprint 10 Detail:
| Screen | Status |
|--------|--------|
| AdminHomeScreen | ✅ Done |
| EngineeringScreen | ✅ Done |
| HistoryScreen | ⏳ Pending |
| ParameterScreen | ⏳ Pending |
| SettingScreen | ⏳ Pending |
| SettingHeaterScreen | ⏳ Pending |
| SettingIotScreen | ⏳ Pending |
| ProductScreen | ⏳ Pending |
| CustomerScreen | ⏳ Pending |
| AdminUserScreen | ⏳ Pending |

---

## 🎓 Untuk Skripsi BAB 4

### Implementasi yang Sudah Selesai:
1. **Autentikasi** — operator_number + password, session lock
2. **Form Input Operator** — semua parameter mesin + kalkulasi real-time
3. **IoT Integration** — ESP32 auto-fill via iotSensorProvider
4. **Offline Queue** — Hive local storage + auto-retry
5. **About Page** — info developer + universitas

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

---

> Update file ini setiap selesai session coding.
> File ini adalah dokumentasi teknis untuk BAB 4 Skripsi.
