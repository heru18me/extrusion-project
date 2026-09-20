# FLUTTER_STATE.md — Peta Riverpod Providers
> **Versi 1.5** — Updated 20 September 2026: Sprint 18 — MachineModel + ProductModel target fields, CalculationResult outputPerShift, OperatorHomeScreen Target Produksi section.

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
| `customerListProvider` | `AsyncNotifier<List<CustomerModel>>` | `customer_provider.dart` | List customer aktif |
| `productListProvider` | `AsyncNotifier<List<ProductModel>>` | `product_provider.dart` | Semua produk aktif |
| `productByCustomerProvider(id)` | `AsyncNotifier<List<ProductModel>>` | `product_provider.dart` | Produk filter by customer |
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
Future<void> login(String operatorNumber, String password)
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
void lock()
Future<bool> unlock(String password)   // POST /api/v1/auth/verify-password
void startTimer()
void cancelTimer()

final sessionLockProvider = StateNotifierProvider<SessionLockNotifier, SessionLockState>

final lockDurationProvider = Provider<int>((ref) {
  return Hive.box('app_settings').get('lock_minutes', defaultValue: 5);
});
```

**Digunakan di:** `LoginScreen`, `SessionLockScreen`, `SplashScreen`, `app.dart`

---

## 👤 UserModel

```dart
class UserModel {
  final int id;
  final String name;
  final String operatorNumber;   // always String — leading zeros preserved
  final String role;             // 'admin' or 'operator'
  final String position;         // NOT NULL: "Engineer", "Supervisor",
                                 // "Assistant Supervisor", "Operator Mix Material", "Operator"
  final String? department;      // nullable: "Engineering", "Extrusion 1", "Extrusion 2 & 3"
  final String? dateJoined;
  final String? workingDuration; // dari API /operators/{id}
  final bool isActive;

  // Display helper
  String get displayRole => position; // tampilkan position, bukan role enum
}
```

**Displayed after login:**
```
Jeeva
03948 · Supervisor · Extrusion 1
```

---

## 🏭 machine_provider.dart

### `machineListProvider`
```dart
final machineListProvider = AsyncNotifierProvider<MachineListNotifier, List<MachineModel>>

class MachineModel {
  final int id;
  final String machineNumber;
  final double maxRpm, maxLineSpeed, maxBlowerHz, dieHeadSize;
  final String inputMode;              // 'manual' atau 'iot'
  final bool isConfigured;            // true jika semua max > 0
  final bool isActive;
  // Sprint 18: target production metrics
  final double? targetOutputPerShift; // target kg/shift (1 shift = 12 jam), nullable
  final double? targetYield;          // target yield value, nullable
}
```

> **fromJson null-safe pattern (Sprint 18):**
> ```dart
> targetOutputPerShift: json['target_output_per_shift'] != null
>     ? (json['target_output_per_shift'] as num).toDouble() : null,
> targetYield: json['target_yield'] != null
>     ? (json['target_yield'] as num).toDouble() : null,
> ```

### `machineStatusListProvider`
```dart
// Auto-refresh setiap 5 detik via Timer.periodic
final machineStatusListProvider = AsyncNotifierProvider<MachineStatusNotifier, List<MachineStatusModel>>

class MachineStatusModel {
  final int machineId;
  final String machineNumber;
  final bool? machineStatus;
  final String inputMode;
  final DateTime? lastLoggedAt;
  final String? operatorName;
  final String? offNote;
}
```

### `activeHeatersProvider(machineId)`
```dart
final activeHeatersProvider = AsyncNotifierProviderFamily<ActiveHeatersNotifier, List<HeaterConfigModel>, int>

class HeaterConfigModel {
  final int id;
  final int machineId;
  final String? screwName;    // null = single screw, "A-OUT"/"B-MID"/"C-INNER" = multi-screw
  final String zoneName;      // "C1", "C2", "AD", "CF", "D1", etc.
  final int orderPosition;
  final bool isActive;

  // Helper
  bool get isMultiScrew => screwName != null;
}

// UI grouping logic:
// final hasMultiScrew = heaters.any((h) => h.screwName != null);
// if (hasMultiScrew) → group by screwName, render with header
// else → flat list, no headers
```

---

## 🤖 iot_provider.dart

**File:** `providers/iot_provider.dart`

```dart
class IotSensorModel {
  final int machineId;
  final String machineNumber;
  final double? rpm;
  final double? lineSpeed;
  final double? blowerHz;
  final List<IotHeaterReading> heaterData;
  final DateTime recordedAt;
}

class IotHeaterReading {
  final String zone;
  final double temp;
}

// IoT pilot machines: A3 and B10
final iotSensorProvider = AsyncNotifierProviderFamily<IotSensorNotifier, IotSensorModel?, int>

class IotSensorNotifier extends FamilyAsyncNotifier<IotSensorModel?, int> {
  // GET /api/v1/iot/readings/latest/{machineId}
  // Returns null if 404 (no ESP32 data yet)
  Future<void> refresh()  // auto-refresh every 30 seconds
}
```

**Digunakan di:** `OperatorHomeScreen` dan `ParameterScreen`

---

## 🏢 customer_provider.dart

**File:** `providers/customer_provider.dart`

```dart
class CustomerModel {
  final int id;
  final String name;
  final bool isActive;
}

// List semua customer aktif
final customerListProvider = AsyncNotifierProvider<CustomerListNotifier, List<CustomerModel>>

class CustomerListNotifier extends AsyncNotifier<List<CustomerModel>> {
  // GET /api/v1/customers
}
```

**Digunakan di:** `OperatorHomeScreen`, `ParameterScreen`, `ProductScreen`

---

## 📦 product_provider.dart (Sprint 18 updated)

**File:** `providers/product_provider.dart`

```dart
class ProductModel {
  final int id;
  final int customerId;
  final String customerName;
  final String itemName;
  final String revision;
  final int layer;
  final double density;
  final double thickness;
  final double width;
  final double? lengthPerRoll;
  final String plasticType;
  final bool isActive;
  // Sprint 18: target quality metric
  final double? targetBurMin;  // minimum BUR target, nullable
                               // auto-suggest frontend: HDPE→3.3, LDPE→1.5
}

// Semua produk aktif
final productListProvider = AsyncNotifierProvider<ProductListNotifier, List<ProductModel>>

// Produk filter by customer — digunakan di form operator
final productByCustomerProvider = AsyncNotifierProviderFamily<ProductByCustomerNotifier, List<ProductModel>, int>

class ProductByCustomerNotifier extends FamilyAsyncNotifier<List<ProductModel>, int> {
  // GET /api/v1/products?customer_id={arg}
  // arg = customerId
}
```

> **fromJson null-safe pattern (Sprint 18):**
> ```dart
> targetBurMin: json['target_bur_min'] != null
>     ? (json['target_bur_min'] as num).toDouble() : null,
> ```

**Flow di form operator:**
```dart
// Step 1: operator pilih customer
ref.read(logFormProvider.notifier).setCustomer(customer);

// Step 2: watch products untuk customer tersebut
final products = ref.watch(productByCustomerProvider(selectedCustomer.id));

// Step 3: operator pilih product dari filtered list
ref.read(logFormProvider.notifier).setProduct(product);
```

---

## 📝 log_form_provider.dart

```dart
class LogFormState {
  final MachineModel? selectedMachine;
  final UserModel? selectedOperator;
  final int? selectedShift;
  final bool machineStatus;
  final String offNote;
  final CustomerModel? selectedCustomer;
  final ProductModel? selectedProduct;
  final double? rpm;
  final double? lineSpeed;
  final double? blowerHz;
  final double? stabilizerSize;
  final Map<int, double> heaterValues;     // {heater_config_id: temperature}
  final bool isSubmitting;
  final String? submitError;
  final bool isIotMode;
}

class LogFormNotifier extends StateNotifier<LogFormState>
// Actions
void setMachine(MachineModel machine)
void setOperator(UserModel operator)
void setShift(int shift)
void setMachineStatus(bool status)
void setOffNote(String note)
void setCustomer(CustomerModel customer)   // also clears selectedProduct
void setProduct(ProductModel product)
void setRpm(double? value)
void setLineSpeed(double? value)
void setBlowerHz(double? value)
void setStabilizerSize(double? value)
void setHeaterValue(int configId, double temp)
void applyIotData(IotSensorModel iot)
Future<bool> submit()
void reset()

final logFormProvider = StateNotifierProvider<LogFormNotifier, LogFormState>
```

> **Note:** `setCustomer()` harus clear `selectedProduct` — karena product list akan berubah saat customer berubah.

---

## 🔢 calculation_provider.dart (Sprint 18 updated)

```dart
class CalculationResult {
  final double? rpmPct;
  final double? speedPct;
  final double? blowerPct;
  final double? outputKgHr;
  final double? yieldValue;
  final double? burValue;
  // Sprint 18: derived client-side only — NOT stored in DB, NOT sent to API
  final double? outputPerShift;  // = outputKgHr × 12 (kg/shift, 1 shift = 12 jam)
                                 // null when outputKgHr is null
  final bool hasError;
  final String? errorMessage;
}

final calculationProvider = Provider<CalculationResult>((ref) {
  final form = ref.watch(logFormProvider);
  final machine = form.selectedMachine;
  return CalculationUtils.calculate(form, machine);
  // outputPerShift computed inside CalculationUtils.calculate()
});
```

---

## 🎯 Target Metrics — Sprint 18

**Source data untuk Target Produksi section di OperatorHomeScreen:**

```dart
// Dari form state — accessed in OperatorHomeScreen build()
final form = ref.watch(logFormProvider);
final calc = ref.watch(calculationProvider);

final targetOutputPerShift = form.selectedMachine?.targetOutputPerShift;
final targetYield          = form.selectedMachine?.targetYield;
final targetBurMin         = form.selectedProduct?.targetBurMin;

// Display logic
final hasAnyTarget = targetOutputPerShift != null ||
                     targetYield != null ||
                     targetBurMin != null;

// Evaluation (semua: >= = OK, < = Low)
// Output/Shift: calc.outputPerShift vs targetOutputPerShift
// Yield:        calc.yieldValue     vs targetYield
// BUR:          calc.burValue       vs targetBurMin
```

**Badge style di Flutter:**
- OK → `AppColors.success` background (0.12 opacity) + text
- Low → `AppColors.error` background (0.12 opacity) + text
- Dark mode: 0.2 opacity (pakai `isDark` param, konsisten dengan file)

**Badge style di Web Dashboard:**
- OK → `bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400`
- Low → `bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400`

---

## 📜 log_provider.dart

```dart
class LogHistoryState {
  final List<MachineLogModel> logs;
  final int currentPage;
  final int totalPages;
  final bool isLoadingMore;
}
final logHistoryProvider = AsyncNotifierProvider<LogHistoryNotifier, LogHistoryState>

class YieldPoint {
  final DateTime loggedAt;
  final double yieldValue;
}
final yieldChartProvider = AsyncNotifierProviderFamily<YieldChartNotifier, List<YieldPoint>, int>
```

---

## 🌐 connectivity_provider.dart

```dart
final connectivityProvider = StreamProvider<bool>
final offlineQueueCountProvider = Provider<int>((ref) => Hive.box('pending_logs').length)
```

---

## 🎨 theme_provider.dart

```dart
final themeProvider = StateNotifierProvider<ThemeNotifier, ThemeMode>
// Stored in Hive box 'app_settings', key 'theme'
```

---

## 🔗 Dependency Graph

```
authProvider
    └── currentUserProvider (includes position, department)
    └── sessionLockProvider (timer saat app paused)

customerListProvider
    └── productByCustomerProvider(customerId)
          └── logFormProvider.selectedProduct

machineListProvider
    └── activeHeatersProvider(id)    ← includes screw_name
    └── iotSensorProvider(id)        ← fetch if input_mode = 'iot' (A3, B10)

logFormProvider
    └── calculationProvider (watch)
          └── outputPerShift = outputKgHr × 12  ← Sprint 18
    └── applyIotData() ← called via ref.listen(iotSensorProvider)
    └── setCustomer() → clears selectedProduct

connectivityProvider
    └── offlineQueueCountProvider
    └── (trigger flush → LogRepository)
```

---

## 📌 Catatan Penting

1. `iotSensorProvider` hanya di-fetch jika `input_mode == 'iot'` — saat ini hanya A3 dan B10
2. `sessionLockProvider` timer dimulai di `AppLifecycleObserver` — pasang di `app.dart`
3. `calculationProvider` adalah derived (sync) — tidak perlu async
4. `logFormProvider.applyIotData()` dipanggil via `ref.listen(iotSensorProvider(...), ...)` di OperatorHomeScreen
5. Field RPM, Line Speed, Heater di UI cek `form.isIotMode` → jika true, `enabled: false`
6. `setCustomer()` harus clear `selectedProduct` — product list berubah saat customer berubah
7. Heater zones: cek `screwName != null` → tampil grouped, else → flat list
8. `UserModel.position` adalah NOT NULL — selalu ada value untuk display
9. **DioClient timeout = 30 detik** (`connectTimeout` + `receiveTimeout`) — disesuaikan untuk latency Malaysia→West Java (VPS BizNet GIO). Jangan turunkan ke 5 detik.
10. **baseUrl production** = `https://extruvision.my.id/api/v1` (di `lib/core/constants/api_endpoints.dart`)
11. **App label** = `"ExtruVision"` (di `android/app/src/main/AndroidManifest.xml`)
12. **Sprint 18:** `outputPerShift` adalah computed field HANYA di client — tidak ada di DB dan tidak dikirim ke API
13. **Sprint 18:** `fromJson` nullable float pattern yang benar:
    ```dart
    // BENAR — null check dulu sebelum cast
    json['field'] != null ? (json['field'] as num).toDouble() : null
    // SALAH — operator precedence bug
    (json['field'] ?? 0.0 as num).toDouble()
    ```
14. **Sprint 18:** Auto-suggest `target_bur_min` di ProductScreen:
    - Hanya auto-fill jika field kosong
    - Exact match: `toUpperCase() == 'HDPE'` → 3.3, `== 'LDPE'` → 1.5
    - Tidak override jika user sudah isi manual atau edit existing product
