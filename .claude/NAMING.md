# NAMING.md — Standar Penamaan Project
> **Versi 1.3** — Added: Customer model/controller, updated migrations, position/department in users.

---

## ⚙️ Laravel — Models

| Entity | Class | File |
|--------|-------|------|
| User/Operator | `User` | `User.php` |
| Customer | `Customer` | `Customer.php` |
| Mesin | `Machine` | `Machine.php` |
| Heater Config | `HeaterConfig` | `HeaterConfig.php` |
| Produk | `Product` | `Product.php` |
| Log Mesin | `MachineLog` | `MachineLog.php` |
| Nilai Heater | `HeaterValue` | `HeaterValue.php` |
| Data Sensor IoT | `IotSensorReading` | `IotSensorReading.php` |
| Token ESP32 | `DeviceToken` | `DeviceToken.php` |
| Setting Display | `DisplaySetting` | `DisplaySetting.php` |

---

## ⚙️ Laravel — API Controllers `app/Http/Controllers/Api/V1/`

| Fungsi | Class | File |
|--------|-------|------|
| Auth | `AuthController` | `AuthController.php` |
| Customer | `CustomerController` | `CustomerController.php` |
| Mesin | `MachineController` | `MachineController.php` |
| Zona Heater | `HeaterConfigController` | `HeaterConfigController.php` |
| Device Token ESP32 | `DeviceTokenController` | `DeviceTokenController.php` |
| IoT Sensor | `IotController` | `IotController.php` |
| Produk | `ProductController` | `ProductController.php` |
| User | `UserController` | `UserController.php` |
| Log | `LogController` | `LogController.php` |
| Display Settings | `DisplaySettingsController` | `DisplaySettingsController.php` |
| Export | `ExportController` | `ExportController.php` |

---

## ⚙️ Laravel — Web Controllers `app/Http/Controllers/Web/`

| Fungsi | Class | File |
|--------|-------|------|
| Auth Web | `AuthController` | `AuthController.php` |
| Dashboard | `DashboardController` | `DashboardController.php` |
| Display (publik) | `DisplayController` | `DisplayController.php` |
| Preview | `PreviewController` | `PreviewController.php` |
| History | `HistoryController` | `HistoryController.php` |
| Parameter | `ParameterController` | `ParameterController.php` |
| Setting | `SettingController` | `SettingController.php` |
| Produk Web | `ProductController` | `ProductController.php` |
| User Web | `UserController` | `UserController.php` |
| Customer Web | `CustomerController` | `CustomerController.php` |

---

## ⚙️ Laravel — Middleware

| Fungsi | Class | Alias |
|--------|-------|-------|
| Cek role user | `CheckRole` | `role` |
| Cek device token ESP32 | `CheckDeviceToken` | `device.token` |

---

## ⚙️ Laravel — Form Requests

| Aksi | Class | File |
|------|-------|------|
| Login | `LoginRequest` | `Auth/LoginRequest.php` |
| Store Customer | `StoreCustomerRequest` | `Customer/StoreCustomerRequest.php` |
| Update Customer | `UpdateCustomerRequest` | `Customer/UpdateCustomerRequest.php` |
| Store Machine | `StoreMachineRequest` | `Machine/StoreMachineRequest.php` |
| Update Machine | `UpdateMachineRequest` | `Machine/UpdateMachineRequest.php` |
| Store Heater | `StoreHeaterConfigRequest` | `HeaterConfig/StoreHeaterConfigRequest.php` |
| Store IoT Reading | `StoreIotReadingRequest` | `Iot/StoreIotReadingRequest.php` |
| Store Product | `StoreProductRequest` | `Product/StoreProductRequest.php` |
| Update Product | `UpdateProductRequest` | `Product/UpdateProductRequest.php` |
| Store User | `StoreUserRequest` | `User/StoreUserRequest.php` |
| Update User | `UpdateUserRequest` | `User/UpdateUserRequest.php` |
| Reset Password | `ResetPasswordRequest` | `User/ResetPasswordRequest.php` |
| Store Log | `StoreLogRequest` | `Log/StoreLogRequest.php` |
| Update Display | `UpdateDisplaySettingsRequest` | `Display/UpdateDisplaySettingsRequest.php` |

---

## ⚙️ Laravel — Services, Events, Jobs

| Tipe | Class | File |
|------|-------|------|
| Kalkulasi server | `CalculationService` | `Services/CalculationService.php` |
| Export PDF/Excel | `ExportService` | `Services/ExportService.php` |
| Import Produk | `ProductImportService` | `Services/ProductImportService.php` |
| Event broadcast | `MachineLogUpdated` | `Events/MachineLogUpdated.php` |
| Job export PDF | `ExportPdfJob` | `Jobs/ExportPdfJob.php` |
| Job export Excel | `ExportExcelJob` | `Jobs/ExportExcelJob.php` |
| Command hapus export | `CleanExportFiles` | `Console/Commands/CleanExportFiles.php` |

---

## ⚙️ Laravel — Seeders & Migrations

```
Seeders:
  UserSeeder, CustomerSeeder, MachineSeeder,
  HeaterConfigSeeder, ProductSeeder, DisplaySettingSeeder

Migrations (urutan):
  000000_create_users_table               ← + position (NOT NULL), department (nullable)
  100000_create_customers_table           ← BARU
  100001_create_machines_table
  100002_create_heater_configs_table      ← + screw_name (nullable)
  100003_create_products_table            ← + customer_id, revision, length_per_roll, plastic_type
  100004_create_machine_logs_table        ← + customer_id (snapshot)
  100005_create_heater_values_table
  100006_create_iot_sensor_readings_table
  100007_create_device_tokens_table
  100008_create_display_settings_table
```

---

## 📱 Flutter — Models `data/models/`

| Entity | Class | File |
|--------|-------|------|
| User | `UserModel` | `user_model.dart` |
| Customer | `CustomerModel` | `customer_model.dart` |
| Mesin | `MachineModel` | `machine_model.dart` |
| Heater Config | `HeaterConfigModel` | `heater_config_model.dart` |
| Produk | `ProductModel` | `product_model.dart` |
| Machine Log | `MachineLogModel` | `machine_log_model.dart` |
| Heater Value | `HeaterValueModel` | `heater_value_model.dart` |
| Status Mesin | `MachineStatusModel` | `machine_status_model.dart` |
| IoT Sensor | `IotSensorModel` | `iot_sensor_model.dart` |

---

## 📱 Flutter — Repositories `data/repositories/`

| Fungsi | Class | File |
|--------|-------|------|
| Auth | `AuthRepository` | `auth_repository.dart` |
| Customer | `CustomerRepository` | `customer_repository.dart` |
| Mesin | `MachineRepository` | `machine_repository.dart` |
| IoT Sensor | `IotRepository` | `iot_repository.dart` |
| Produk | `ProductRepository` | `product_repository.dart` |
| Operator | `OperatorRepository` | `operator_repository.dart` |
| Log | `LogRepository` | `log_repository.dart` |

---

## 📱 Flutter — Providers `providers/`

| Provider | File |
|----------|------|
| `authProvider`, `currentUserProvider`, `sessionLockProvider` | `auth_provider.dart` |
| `machineListProvider`, `machineStatusListProvider`, `activeHeatersProvider` | `machine_provider.dart` |
| `iotSensorProvider` | `iot_provider.dart` |
| `customerListProvider` | `customer_provider.dart` |
| `productListProvider`, `productByCustomerProvider` | `product_provider.dart` |
| `operatorListProvider`, `operatorDetailProvider` | `operator_provider.dart` |
| `logFormProvider` | `log_form_provider.dart` |
| `calculationProvider` | `calculation_provider.dart` |
| `logHistoryProvider`, `yieldChartProvider` | `log_provider.dart` |
| `connectivityProvider`, `offlineQueueCountProvider` | `connectivity_provider.dart` |
| `themeProvider` | `theme_provider.dart` |

---

## 📱 Flutter — Screens `presentation/`

| Screen | Class | File |
|--------|-------|------|
| Login | `LoginScreen` | `auth/screens/login_screen.dart` |
| Session Lock | `SessionLockScreen` | `auth/screens/session_lock_screen.dart` |
| Operator Home | `OperatorHomeScreen` | `operator/screens/operator_home_screen.dart` |
| Operator User | `OperatorUserScreen` | `operator/screens/operator_user_screen.dart` |
| Admin Home | `AdminHomeScreen` | `admin/screens/admin_home_screen.dart` |
| Engineering | `EngineeringScreen` | `admin/screens/engineering_screen.dart` |
| History | `HistoryScreen` | `admin/screens/history_screen.dart` |
| Parameter | `ParameterScreen` | `admin/screens/parameter_screen.dart` |
| Setting | `SettingScreen` | `admin/screens/setting_screen.dart` |
| Setting Heater | `SettingHeaterScreen` | `admin/screens/setting_heater_screen.dart` |
| Setting IoT | `SettingIotScreen` | `admin/screens/setting_iot_screen.dart` |
| Product | `ProductScreen` | `admin/screens/product_screen.dart` |
| Customer | `CustomerScreen` | `admin/screens/customer_screen.dart` |
| Admin User | `AdminUserScreen` | `admin/screens/admin_user_screen.dart` |

---

## 📱 Flutter — Shared Widgets

| Widget | Class | File |
|--------|-------|------|
| Tombol 3 ukuran | `AppButton` | `app_button.dart` |
| Text field | `AppTextField` | `app_text_field.dart` |
| Indikator % kapasitas | `CapacityIndicator` | `capacity_indicator.dart` |
| Badge ON/OFF | `MachineStatusBadge` | `machine_status_badge.dart` |
| Badge offline queue | `OfflineBadge` | `offline_badge.dart` |
| Badge IoT auto-fill | `IotBadge` | `iot_badge.dart` |
| Loading overlay | `LoadingOverlay` | `loading_overlay.dart` |

---

## 📱 Flutter — Route Names (go_router)

```dart
'/'                            → SplashScreen
'/login'                       → LoginScreen
'/lock'                        → SessionLockScreen
'/operator/home'               → OperatorHomeScreen
'/operator/user'               → OperatorUserScreen
'/admin/home'                  → AdminHomeScreen
'/admin/engineering'           → EngineeringScreen
'/admin/history'               → HistoryScreen
'/admin/parameter'             → ParameterScreen
'/admin/setting'               → SettingScreen
'/admin/setting/heater/:id'    → SettingHeaterScreen
'/admin/setting/iot/:id'       → SettingIotScreen
'/admin/product'               → ProductScreen
'/admin/customer'              → CustomerScreen
'/admin/user'                  → AdminUserScreen
```
