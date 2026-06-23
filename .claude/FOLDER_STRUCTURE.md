# FOLDER_STRUCTURE.md — Struktur Direktori Project
> **Versi 1.2** — Ditambahkan: IoT files, Session Lock, Display Controller.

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
│   │   │   │   ├── MachineController.php
│   │   │   │   ├── HeaterConfigController.php
│   │   │   │   ├── DeviceTokenController.php     ← generate/revoke ESP32 token
│   │   │   │   ├── IotController.php             ← POST sensor readings, GET latest
│   │   │   │   ├── ProductController.php
│   │   │   │   ├── UserController.php            ← + delete + password reset
│   │   │   │   ├── LogController.php
│   │   │   │   ├── DisplaySettingsController.php ← GET + PUT display config
│   │   │   │   └── ExportController.php
│   │   │   │
│   │   │   └── Web/
│   │   │       ├── AuthController.php
│   │   │       ├── DashboardController.php
│   │   │       ├── DisplayController.php         ← GET /display/{token} (public)
│   │   │       ├── PreviewController.php
│   │   │       ├── HistoryController.php
│   │   │       ├── ParameterController.php
│   │   │       ├── SettingController.php
│   │   │       ├── ProductController.php
│   │   │       └── UserController.php
│   │   │
│   │   ├── Middleware/
│   │   │   ├── CheckRole.php                     ← cek role admin/operator
│   │   │   └── CheckDeviceToken.php              ← cek X-Device-Token (ESP32)
│   │   │
│   │   └── Requests/
│   │       ├── Auth/LoginRequest.php
│   │       ├── Machine/StoreMachineRequest.php
│   │       ├── Machine/UpdateMachineRequest.php
│   │       ├── HeaterConfig/StoreHeaterConfigRequest.php
│   │       ├── Iot/StoreIotReadingRequest.php    ← validasi payload ESP32
│   │       ├── Product/StoreProductRequest.php
│   │       ├── Product/UpdateProductRequest.php
│   │       ├── User/StoreUserRequest.php
│   │       ├── User/UpdateUserRequest.php
│   │       ├── User/ResetPasswordRequest.php     ← admin reset password user
│   │       ├── Log/StoreLogRequest.php
│   │       └── Display/UpdateDisplaySettingsRequest.php
│   │
│   ├── Jobs/
│   │   ├── ExportPdfJob.php
│   │   └── ExportExcelJob.php
│   │
│   ├── Models/
│   │   ├── User.php
│   │   ├── Machine.php
│   │   ├── HeaterConfig.php
│   │   ├── Product.php
│   │   ├── MachineLog.php
│   │   ├── HeaterValue.php
│   │   ├── IotSensorReading.php                 ← model baru
│   │   ├── DeviceToken.php                      ← model baru
│   │   └── DisplaySetting.php                   ← model baru (single row)
│   │
│   └── Services/
│       ├── CalculationService.php
│       └── ExportService.php
│
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 2025_01_01_100000_create_machines_table.php
│   │   ├── 2025_01_01_100001_create_heater_configs_table.php
│   │   ├── 2025_01_01_100002_create_products_table.php
│   │   ├── 2025_01_01_100003_create_machine_logs_table.php
│   │   ├── 2025_01_01_100004_create_heater_values_table.php
│   │   ├── 2025_01_01_100005_create_iot_sensor_readings_table.php  ← baru
│   │   ├── 2025_01_01_100006_create_device_tokens_table.php        ← baru
│   │   └── 2025_01_01_100007_create_display_settings_table.php     ← baru
│   │
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── UserSeeder.php
│       ├── MachineSeeder.php
│       ├── HeaterConfigSeeder.php
│       ├── ProductSeeder.php
│       └── DisplaySettingSeeder.php                                ← baru (seed baris default)
│
├── resources/views/
│   ├── layouts/
│   │   ├── app.blade.php
│   │   ├── auth.blade.php
│   │   └── display.blade.php                    ← layout khusus monitor dinding (tanpa sidebar)
│   ├── components/
│   │   ├── machine-card.blade.php
│   │   ├── yield-chart.blade.php
│   │   └── sidebar-nav.blade.php
│   ├── auth/login.blade.php
│   ├── dashboard/index.blade.php
│   ├── display/
│   │   ├── index.blade.php                      ← /display/{token} — fullscreen grid
│   │   └── preview.blade.php                    ← /preview — preview biasa dengan config panel
│   ├── history/index.blade.php
│   ├── parameter/index.blade.php
│   ├── setting/
│   │   ├── index.blade.php
│   │   ├── heater.blade.php
│   │   └── display.blade.php                    ← konfigurasi kolom, interval, token publik
│   ├── product/index.blade.php
│   └── user/index.blade.php
│
├── routes/
│   ├── api.php
│   ├── web.php                                  ← tambah Route::get('/display/{token}', ...)
│   └── channels.php
│
├── storage/exports/                             ← hasil export PDF/Excel (auto-clean)
└── .env
```

---

## 📱 Flutter App — `extrusion_monitor_app/lib/`

```
lib/
├── main.dart
├── app.dart                                     ← AppLifecycleObserver untuk session lock
│
├── core/
│   ├── constants/
│   │   ├── app_colors.dart
│   │   ├── app_sizes.dart
│   │   └── api_endpoints.dart
│   ├── theme/app_theme.dart
│   ├── router/app_router.dart                   ← redirect ke SessionLockScreen jika terkunci
│   ├── network/
│   │   ├── dio_client.dart
│   │   └── auth_interceptor.dart
│   └── utils/
│       ├── calculation_utils.dart
│       ├── offline_queue_service.dart
│       └── session_lock_service.dart            ← timer + lock logic
│
├── data/
│   ├── models/
│   │   ├── user_model.dart
│   │   ├── machine_model.dart                   ← + input_mode, is_configured
│   │   ├── heater_config_model.dart
│   │   ├── product_model.dart
│   │   ├── machine_log_model.dart
│   │   ├── heater_value_model.dart
│   │   ├── machine_status_model.dart
│   │   └── iot_sensor_model.dart                ← baru
│   │
│   └── repositories/
│       ├── auth_repository.dart                 ← + verifyPassword()
│       ├── machine_repository.dart              ← + generateDeviceToken(), revokeToken()
│       ├── product_repository.dart
│       ├── operator_repository.dart             ← + deleteUser(), resetPassword()
│       ├── log_repository.dart
│       └── iot_repository.dart                  ← baru: getLatestSensor()
│
├── providers/
│   ├── auth_provider.dart                       ← + sessionLockProvider
│   ├── machine_provider.dart
│   ├── iot_provider.dart                        ← baru: iotSensorProvider(machineId)
│   ├── product_provider.dart
│   ├── operator_provider.dart
│   ├── log_form_provider.dart                   ← + isIotMode, applyIotData()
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
    │   ├── iot_badge.dart                       ← baru: badge "IoT" di field auto-filled
    │   └── loading_overlay.dart
    │
    ├── auth/screens/
    │   ├── login_screen.dart
    │   └── session_lock_screen.dart             ← baru: input password untuk unlock
    │
    ├── operator/screens/
    │   ├── operator_home_screen.dart            ← + IoT mode handling
    │   └── operator_user_screen.dart
    │
    └── admin/screens/
        ├── admin_home_screen.dart
        ├── engineering_screen.dart
        ├── history_screen.dart
        ├── parameter_screen.dart
        ├── setting_screen.dart
        ├── setting_heater_screen.dart
        ├── setting_iot_screen.dart              ← baru: manage device token per mesin
        ├── product_screen.dart
        └── admin_user_screen.dart               ← + delete + reset password
```

---

## Template `.env` Laravel
```env
APP_NAME="Extrusion Monitor"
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
