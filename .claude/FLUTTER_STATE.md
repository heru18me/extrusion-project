# FLUTTER_STATE.md — Peta Riverpod Providers
> **Versi 1.2** — Ditambahkan: iotSensorProvider, sessionLockProvider, displaySettingsProvider.

---

## 🗺️ Ringkasan Semua Provider

| Provider | Tipe | File | Deskripsi |
|----------|------|------|-----------|
| `authProvider` | `StateNotifier<AuthState>` | `auth_provider.dart` | State login/logout |
| `currentUserProvider` | `Provider<UserModel?>` | `auth_provider.dart` | User yang sedang login |
| `sessionLockProvider` | `StateNotifier<SessionLockState>` | `auth_provider.dart` | State terkunci/terbuka |
| `machineListProvider` | `AsyncNotifier<List<MachineModel>>` | `machine_provider.dart` | List mesin aktif |
| `machineStatusListProvider` | `AsyncNotifier<List<MachineStatusModel>>` | `machine_provider.dart` | Status ON/OFF semua mesin |
| `activeHeatersProvider(id)` | `AsyncNotifier<List<HeaterConfigModel>>` | `machine_provider.dart` | Zona heater aktif per mesin |
| `iotSensorProvider(id)` | `AsyncNotifier<IotSensorModel?>` | `iot_provider.dart` | Data sensor ESP32 terbaru |
| `productListProvider` | `AsyncNotifier<List<ProductModel>>` | `product_provider.dart` | List produk aktif |
| `operatorListProvider` | `AsyncNotifier<List<UserModel>>` | `operator_provider.dart` | List operator aktif |
| `operatorDetailProvider(id)` | `AsyncNotifier<UserModel>` | `operator_provider.dart` | Detail + working duration |
| `logFormProvider` | `StateNotifier<LogFormState>` | `log_form_provider.dart` | State form input operator |
| `calculationProvider` | `Provider<CalculationResult>` | `calculation_provider.dart` | Hasil kalkulasi real-time |
| `logHistoryProvider` | `AsyncNotifier<LogHistoryState>` | `log_provider.dart` | History log + pagination |
| `yieldChartProvider(id)` | `AsyncNotifier<List<YieldPoint>>` | `log_provider.dart` | Data grafik yield |
| `connectivityProvider` | `StreamProvider<bool>` | `connectivity_provider.dart` | Status jaringan |
| `offlineQueueCountProvider` | `Provider<int>` | `connectivity_provider.dart` | Jumlah log pending |
| `themeProvider` | `StateNotifier<ThemeMode>` | `theme_provider.dart` | Light/Dark mode |

---

## 🔐 authProvider + sessionLockProvider

**File:** `providers/auth_provider.dart`

```dart
// Auth State
class AuthState {
  final bool isLoading;
  final UserModel? user;
  final String? token;
  final String? errorMessage;
}

class AuthNotifier extends StateNotifier<AuthState>
// Actions
Future<void> login(String email, String password)
Future<void> logout()
Future<void> checkToken()

final authProvider = StateNotifierProvider<AuthNotifier, AuthState>
final currentUserProvider = Provider<UserModel?>((ref) => ref.watch(authProvider).user);

// Session Lock State
class SessionLockState {
  final bool isLocked;
  final bool isVerifying;
  final String? errorMessage;
}

class SessionLockNotifier extends StateNotifier<SessionLockState>
// Actions
void lock()                                     // dipanggil oleh timer saat app di background
Future<bool> unlock(String password)            // POST /api/v1/auth/verify-password
void startTimer()                               // dipanggil saat AppLifecycleState.paused
void cancelTimer()                              // dipanggil saat AppLifecycleState.resumed

final sessionLockProvider = StateNotifierProvider<SessionLockNotifier, SessionLockState>

// Durasi lock (dari Hive settings, default 5 menit)
final lockDurationProvider = Provider<int>((ref) {
  return Hive.box('app_settings').get('lock_minutes', defaultValue: 5);
});
```

**Digunakan di:** `LoginScreen`, `SessionLockScreen`, `SplashScreen`, `app.dart` (lifecycle observer)

---

## 🏭 machine_provider.dart

### `machineListProvider`
```dart
// List mesin aktif — termasuk input_mode dan is_configured
final machineListProvider = AsyncNotifierProvider<MachineListNotifier, List<MachineModel>>

// Model tambahan
class MachineModel {
  final int id;
  final String machineNumber;
  final double maxRpm, maxLineSpeed, maxBlowerHz, dieHeadSize;
  final String inputMode;       // 'manual' atau 'iot'
  final bool isConfigured;      // true jika semua max > 0
  final bool isActive;
}
```

### `machineStatusListProvider`
```dart
// Auto-refresh setiap 5 detik via Timer.periodic
final machineStatusListProvider = AsyncNotifierProvider<MachineStatusNotifier, List<MachineStatusModel>>

class MachineStatusModel {
  final int machineId;
  final String machineNumber;
  final bool? machineStatus;    // null jika belum pernah ada log
  final String inputMode;
  final DateTime? lastLoggedAt;
  final String? operatorName;
  final String? offNote;
}
```

### `activeHeatersProvider(machineId)`
```dart
final activeHeatersProvider = AsyncNotifierProviderFamily<ActiveHeatersNotifier, List<HeaterConfigModel>, int>
```

---

## 🤖 iot_provider.dart *(baru)*

**File:** `providers/iot_provider.dart`

```dart
class IotSensorModel {
  final int machineId;
  final String machineNumber;
  final double? rpm;
  final double? lineSpeed;
  final double? blowerHz;
  final List<IotHeaterReading> heaterData;  // [{zone: "C1", temp: 180.0}, ...]
  final DateTime recordedAt;
}

class IotHeaterReading {
  final String zone;
  final double temp;
}

// Provider family — fetch data ESP32 terbaru untuk mesin tertentu
// Dipanggil otomatis saat operator pilih mesin dengan input_mode = 'iot'
final iotSensorProvider = AsyncNotifierProviderFamily<IotSensorNotifier, IotSensorModel?, int>

class IotSensorNotifier extends FamilyAsyncNotifier<IotSensorModel?, int> {
  // GET /api/v1/iot/readings/latest/{machineId}
  // Return null jika 404 (belum ada data ESP32)
  Future<void> refresh()  // panggil manual atau auto-refresh tiap 30 detik
}
```

**Digunakan di:** `OperatorHomeScreen` dan `ParameterScreen`
- Saat `input_mode == 'iot'`: watch `iotSensorProvider(machineId)` → auto-fill field RPM, Speed, Heater
- Field-field ini ditampilkan sebagai `TextFormField(enabled: false)` dengan nilai dari provider

---

## 📝 log_form_provider.dart

```dart
class LogFormState {
  final MachineModel? selectedMachine;
  final UserModel? selectedOperator;
  final int? selectedShift;
  final bool machineStatus;
  final String offNote;
  final ProductModel? selectedProduct;
  final double? rpm;
  final double? lineSpeed;
  final double? blowerHz;
  final double? stabilizerSize;
  final Map<int, double> heaterValues;      // {heater_config_id: temperature}
  final bool isSubmitting;
  final String? submitError;
  final bool isIotMode;                      // true jika mesin.inputMode == 'iot'
}

class LogFormNotifier extends StateNotifier<LogFormState>
// Actions
void setMachine(MachineModel machine)        // juga set isIotMode
void setOperator(UserModel operator)
void setShift(int shift)
void setMachineStatus(bool status)
void setOffNote(String note)
void setProduct(ProductModel product)
void setRpm(double? value)                   // ignored jika isIotMode = true
void setLineSpeed(double? value)             // ignored jika isIotMode = true
void setBlowerHz(double? value)
void setStabilizerSize(double? value)
void setHeaterValue(int configId, double temp)
void applyIotData(IotSensorModel iot)        // auto-fill dari ESP32 data
Future<bool> submit()
void reset()

final logFormProvider = StateNotifierProvider<LogFormNotifier, LogFormState>
```

---

## 🔢 calculation_provider.dart

```dart
class CalculationResult {
  final double? rpmPct;
  final double? speedPct;
  final double? blowerPct;
  final double? outputKgHr;
  final double? yieldValue;
  final double? burValue;
  final bool hasError;
  final String? errorMessage;
}

// Derived — re-hitung otomatis setiap logFormProvider berubah
final calculationProvider = Provider<CalculationResult>((ref) {
  final form = ref.watch(logFormProvider);
  final machine = form.selectedMachine;
  return CalculationUtils.calculate(form, machine);
});
```

---

## 📜 log_provider.dart

```dart
// History paginated
class LogHistoryState {
  final List<MachineLogModel> logs;
  final int currentPage;
  final int totalPages;
  final bool isLoadingMore;
}
final logHistoryProvider = AsyncNotifierProvider<LogHistoryNotifier, LogHistoryState>

// Grafik yield
class YieldPoint {
  final DateTime loggedAt;
  final double yieldValue;
}
final yieldChartProvider = AsyncNotifierProviderFamily<YieldChartNotifier, List<YieldPoint>, int>
```

---

## 🌐 connectivity_provider.dart

```dart
// Stream status jaringan
final connectivityProvider = StreamProvider<bool>

// Jumlah log pending di Hive queue
final offlineQueueCountProvider = Provider<int>((ref) => Hive.box('pending_logs').length)

// Auto-flush saat online (pasang di app.dart):
// ref.listen(connectivityProvider, (_, next) {
//   if (next.value == true) OfflineQueueService().flushAll(...);
// });
```

---

## 🎨 theme_provider.dart

```dart
final themeProvider = StateNotifierProvider<ThemeNotifier, ThemeMode>
// Disimpan di Hive box 'app_settings', key 'theme'
// Actions: toggle(), setMode(ThemeMode)
```

---

## 🔗 Dependency Graph

```
authProvider
    └── currentUserProvider
    └── sessionLockProvider (timer saat app paused)

machineListProvider
    └── activeHeatersProvider(id)
    └── iotSensorProvider(id)      ← fetch jika input_mode = 'iot'

logFormProvider
    └── calculationProvider (watch)
    └── applyIotData() ← dipanggil saat iotSensorProvider selesai load

connectivityProvider
    └── offlineQueueCountProvider
    └── (trigger flush → LogRepository)
```

---

## 📌 Catatan Penting

1. `iotSensorProvider` hanya di-fetch jika mesin yang dipilih `input_mode == 'iot'`
2. `sessionLockProvider` timer dimulai di `AppLifecycleObserver` — pasang di `app.dart`
3. `calculationProvider` adalah derived (sync) — tidak perlu async
4. `logFormProvider.applyIotData()` dipanggil via `ref.listen(iotSensorProvider(...), ...)` di OperatorHomeScreen
5. Field RPM, Line Speed, Heater di UI cek `form.isIotMode` → jika true, `enabled: false`
