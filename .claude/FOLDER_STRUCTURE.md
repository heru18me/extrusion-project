# FOLDER_STRUCTURE.md — Struktur Direktori Project
> **Versi 1.3** — Added: Customer files, ProductImportService, screw_name migration, updated models.

---

## ⚙️ Laravel Backend — `extrusion-monitor/`

```
extrusion-monitor/
├── app/
│   ├── Console/Commands/
│   │   └── CleanExportFiles.php
│   │
│   ├── Events/
│   │   └── MachineLogUpdated.php
│   │
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/V1/
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── CustomerController.php            ← BARU: CRUD customers
│   │   │   │   ├── MachineController.php
│   │   │   │   ├── HeaterConfigController.php
│   │   │   │   ├── DeviceTokenController.php
│   │   │   │   ├── IotController.php
│   │   │   │   ├── ProductController.php             ← + import Excel endpoint
│   │   │   │   ├── UserController.php                ← + delete + password reset
│   │   │   │   ├── LogController.php
│   │   │   │   ├── DisplaySettingsController.php
│   │   │   │   └── ExportController.php
│   │   │   │
│   │   │   └── Web/
│   │   │       ├── AuthController.php
│   │   │       ├── DashboardController.php
│   │   │       ├── DisplayController.php
│   │   │       ├── PreviewController.php
│   │   │       ├── HistoryController.php
│   │   │       ├── ParameterController.php
│   │   │       ├── SettingController.php
│   │   │       ├── ProductController.php
│   │   │       ├── CustomerController.php            ← BARU
│   │   │       └── UserController.php
│   │   │
│   │   ├── Middleware/
│   │   │   ├── CheckRole.php
│   │   │   └── CheckDeviceToken.php
│   │   │
│   │   └── Requests/
│   │       ├── Auth/LoginRequest.php
│   │       ├── Customer/StoreCustomerRequest.php     ← BARU
│   │       ├── Customer/UpdateCustomerRequest.php    ← BARU
│   │       ├── Machine/StoreMachineRequest.php
│   │       ├── Machine/UpdateMachineRequest.php
│   │       ├── HeaterConfig/StoreHeaterConfigRequest.php
│   │       ├── Iot/StoreIotReadingRequest.php
│   │       ├── Product/StoreProductRequest.php       ← + customer_id, revision
│   │       ├── Product/UpdateProductRequest.php
│   │       ├── Product/ImportProductRequest.php      ← BARU: validasi file Excel
│   │       ├── User/StoreUserRequest.php             ← + position, department
│   │       ├── User/UpdateUserRequest.php
│   │       ├── User/ResetPasswordRequest.php
│   │       ├── Log/StoreLogRequest.php               ← + customer_id
│   │       └── Display/UpdateDisplaySettingsRequest.php
│   │
│   ├── Jobs/
│   │   ├── ExportPdfJob.php
│   │   └── ExportExcelJob.php
│   │
│   ├── Models/
│   │   ├── User.php                                  ← + position, department
│   │   ├── Customer.php                              ← BARU
│   │   ├── Machine.php
│   │   ├── HeaterConfig.php                          ← + screw_name
│   │   ├── Product.php                               ← + customer_id, revision, etc.
│   │   ├── MachineLog.php                            ← + customer_id
│   │   ├── HeaterValue.php
│   │   ├── IotSensorReading.php
│   │   ├── DeviceToken.php
│   │   └── DisplaySetting.php
│   │
│   └── Services/
│       ├── CalculationService.php
│       ├── ExportService.php
│       └── ProductImportService.php                  ← BARU: import Excel 1000+ produk
│
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php      ← + position NOT NULL, department nullable
│   │   ├── 2025_01_01_100000_create_customers_table.php  ← BARU
│   │   ├── 2025_01_01_100001_create_machines_table.php
│   │   ├── 2025_01_01_100002_create_heater_configs_table.php  ← + screw_name nullable
│   │   ├── 2025_01_01_100003_create_products_table.php        ← + customer_id, revision, etc.
│   │   ├── 2025_01_01_100004_create_machine_logs_table.php    ← + customer_id snapshot
│   │   ├── 2025_01_01_100005_create_heater_values_table.php
│   │   ├── 2025_01_01_100006_create_iot_sensor_readings_table.php
│   │   ├── 2025_01_01_100007_create_device_tokens_table.php
│   │   └── 2025_01_01_100008_create_display_settings_table.php
│   │
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── UserSeeder.php                            ← 51 users nyata + position + department
│       ├── CustomerSeeder.php                        ← BARU: 4 contoh customer
│       ├── MachineSeeder.php                         ← 62 mesin, A3+B10 = iot
│       ├── HeaterConfigSeeder.php                    ← EXT1 (single) + EXT2 (multi-screw)
│       ├── ProductSeeder.php                         ← 2 contoh, import nyata via Excel
│       └── DisplaySettingSeeder.php
│
├── resources/views/
│   ├── layouts/
│   │   ├── app.blade.php
│   │   ├── auth.blade.php
│   │   └── display.blade.php
│   ├── components/
│   │   ├── machine-card.blade.php
│   │   ├── yield-chart.blade.php
│   │   └── sidebar-nav.blade.php
│   ├── auth/login.blade.php
│   ├── dashboard/index.blade.php
│   ├── display/
│   │   ├── index.blade.php
│   │   └── preview.blade.php
│   ├── history/index.blade.php
│   ├── parameter/index.blade.php
│   ├── setting/
│   │   ├── index.blade.php
│   │   ├── heater.blade.php
│   │   └── display.blade.php
│   ├── product/index.blade.php
│   ├── customer/index.blade.php                     ← BARU
│   └── user/index.blade.php
│
├── routes/
│   ├── api.php
│   ├── web.php
│   └── channels.php
│
├── storage/exports/
└── .env
```

---

## 📱 Flutter App — `extrusion_monitor_app/lib/`

```
lib/
├── main.dart
├── app.dart
│
├── core/
│   ├── constants/
│   │   ├── app_colors.dart
│   │   ├── app_sizes.dart
│   │   └── api_endpoints.dart
│   ├── theme/app_theme.dart
│   ├── router/app_router.dart
│   ├── network/
│   │   ├── dio_client.dart
│   │   └── auth_interceptor.dart
│   └── utils/
│       ├── calculation_utils.dart
│       ├── offline_queue_service.dart
│       └── session_lock_service.dart
│
├── data/
│   ├── models/
│   │   ├── user_model.dart               ← + position (NOT NULL), department (nullable)
│   │   ├── customer_model.dart           ← BARU
│   │   ├── machine_model.dart
│   │   ├── heater_config_model.dart      ← + screw_name (nullable)
│   │   ├── product_model.dart            ← + customer_id, revision, length_per_roll, plastic_type
│   │   ├── machine_log_model.dart        ← + customer_id, customer_name
│   │   ├── heater_value_model.dart
│   │   ├── machine_status_model.dart
│   │   └── iot_sensor_model.dart
│   │
│   └── repositories/
│       ├── auth_repository.dart
│       ├── customer_repository.dart      ← BARU: getCustomers()
│       ├── machine_repository.dart
│       ├── iot_repository.dart
│       ├── product_repository.dart       ← + getProductsByCustomer(), importExcel()
│       ├── operator_repository.dart
│       └── log_repository.dart
│
├── providers/
│   ├── auth_provider.dart
│   ├── machine_provider.dart
│   ├── iot_provider.dart
│   ├── customer_provider.dart            ← BARU: customerListProvider
│   ├── product_provider.dart             ← + productByCustomerProvider(customerId)
│   ├── operator_provider.dart
│   ├── log_form_provider.dart            ← + selectedCustomer, setCustomer()
│   ├── calculation_provider.dart
│   ├── log_provider.dart
│   ├── connectivity_provider.dart
│   └── theme_provider.dart
│
└── presentation/
    ├── shared/widgets/
    │   ├── app_button.dart
    │   ├── app_text_field.dart
    │   ├── capacity_indicator.dart
    │   ├── machine_status_badge.dart
    │   ├── offline_badge.dart
    │   ├── iot_badge.dart
    │   └── loading_overlay.dart
    │
    ├── auth/screens/
    │   ├── login_screen.dart
    │   └── session_lock_screen.dart
    │
    ├── operator/screens/
    │   ├── operator_home_screen.dart     ← + customer selector, multi-screw heater grouping
    │   └── operator_user_screen.dart
    │
    └── admin/screens/
        ├── admin_home_screen.dart        ← ✅ Done (Sprint 10)
        ├── engineering_screen.dart       ← ✅ Done (Sprint 10)
        ├── history_screen.dart
        ├── parameter_screen.dart         ← + customer selector, multi-screw heater grouping
        ├── setting_screen.dart
        ├── setting_heater_screen.dart    ← + screw_name support
        ├── setting_iot_screen.dart
        ├── product_screen.dart           ← + import Excel button
        ├── customer_screen.dart          ← BARU: CRUD customers
        └── admin_user_screen.dart
```

---

## Template `.env` Laravel
```env
APP_NAME="ExtruVision"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_DATABASE=extrusion_monitor
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=extrusion-monitor
REVERB_APP_KEY=your-key
REVERB_APP_SECRET=your-secret
REVERB_HOST=0.0.0.0
REVERB_PORT=6001
REVERB_SCHEME=https

WEB_DASHBOARD_URL=https://yourdomain.com
SANCTUM_STATEFUL_DOMAINS=yourdomain.com
```
