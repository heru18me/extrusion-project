# PRD — Product Requirements Document

# Sistem Monitoring Performa Mesin Ekstrusi Plastik

> **Versi:** 1.3 — Added: Customers table, position/department in users, screw_name in heater_configs, 62 machines (EXT1+EXT2), IoT pilot A3+B10, product import Excel.

---

## 1. Overview

### Masalah yang Diselesaikan

Proses monitoring mesin ekstrusi plastik saat ini dilakukan secara manual, menyebabkan keterlambatan deteksi masalah performa, kurangnya visibilitas data real-time lintas shift, dan kesulitan analisis historis.

### Tujuan Utama

Membangun sistem monitoring dua platform (Mobile Flutter + Web Laravel) yang memungkinkan:

- Operator mencatat parameter mesin dari ponsel Android — sebagian otomatis via IoT.
- Admin memantau semua mesin secara real-time dari web dashboard maupun mobile.
- Sistem menghitung otomatis Persentase Kapasitas, Output Kg/Hr, Yield, dan BUR.
- Monitor dinding kantor produksi menampilkan status semua mesin tanpa perlu interaksi.

---

## 2. Requirements

| #   | Kebutuhan                                                        | Prioritas |
| --- | ---------------------------------------------------------------- | --------- |
| 1   | Autentikasi dua role: Admin dan Operator                         | Tinggi    |
| 2   | Input parameter mesin dari Flutter (Android)                     | Tinggi    |
| 3   | Kalkulasi real-time di sisi klien + verifikasi server            | Tinggi    |
| 4   | Dashboard web real-time per mesin (WebSocket + polling fallback) | Tinggi    |
| 5   | Dinamis jumlah zona heater per mesin (EAV)                       | Tinggi    |
| 6   | Status mesin ON/OFF + catatan wajib saat OFF                     | Tinggi    |
| 7   | Konfigurasi nilai maksimum mesin oleh Admin                      | Tinggi    |
| 8   | Grafik yield per mesin (hanya saat mesin ON)                     | Sedang    |
| 9   | Preview fullscreen semua mesin — grid konfigurasi + auto-slide   | Tinggi    |
| 10  | Export history ke PDF / Excel (maks 31 hari)                     | Sedang    |
| 11  | UX: Dark/Light mode, 3 varian tombol, responsive semua layar     | Sedang    |
| 12  | Manajemen produk, operator, dan mesin oleh Admin                 | Tinggi    |
| 13  | Rate limiting + otorisasi per-role pada semua API endpoint       | Tinggi    |
| 14  | Validasi server-side hasil kalkulasi dari Flutter                | Tinggi    |
| 15  | Guard division-by-zero pada semua rumus kalkulasi                | Tinggi    |
| 16  | Offline queue: simpan log lokal jika jaringan putus              | Sedang    |
| 17  | Snapshot nilai konfigurasi mesin saat log dibuat                 | Sedang    |
| 18  | API versioning (/api/v1/)                                        | Sedang    |
| 19  | Pagination pada endpoint history & logs                          | Sedang    |
| 20  | Proteksi double submit                                           | Sedang    |
| 21  | **Session lock: app terkunci setelah X menit di background**     | Tinggi    |
| 22  | **Admin dapat hapus/reset password user**                        | Tinggi    |
| 23  | **IoT Hybrid: ESP32 kirim RPM + Speed + Heater otomatis**        | Sedang    |
| 24  | **Input mode per mesin: manual ↔ iot (switchable oleh admin)**   | Sedang    |
| 25  | **Device token khusus untuk autentikasi ESP32**                  | Sedang    |
| 26  | **Display token publik untuk monitor dinding (tanpa login)**     | Sedang    |
| 27  | **Fullscreen grid konfigurasi: kolom & interval slide**          | Sedang    |
| 28  | Backup database otomatis harian                                  | Sedang    |
| 29  | **Manajemen customer — CRUD, relasi ke produk**                  | Tinggi    |
| 30  | **Operator form: filter produk by customer dulu**                | Tinggi    |
| 31  | **Jabatan (position) & departemen ditampilkan setelah login**    | Sedang    |
| 32  | **Multi-screw heater — grouping per screw di form input**        | Sedang    |
| 33  | **Import produk via Excel (1000+ item)**                         | Tinggi    |
| 34  | **Revision tracking — insert row baru, nonaktifkan lama**        | Sedang    |

---

## 3. Core Features

### 📱 Flutter — Operator

- **Login** dengan role Operator
- **Session Lock**: app terkunci otomatis setelah X menit di background (default 5 menit, configurable); buka kembali dengan password
- **Home Page**: pilih operator, shift, mesin, status ON/OFF + catatan jika OFF
- **Mode Manual**: semua field input tampil (RPM, Line Speed, Blower, Heater, produk, stabilizer)
- **Mode IoT** (jika `input_mode = iot`): field RPM, Line Speed, dan Heater ter-disable dan auto-filled dari data ESP32 terbaru; operator tetap mengisi produk, shift, stabilizer, density, thickness, width secara manual
- **Kalkulasi Real-time**: Output, Yield, BUR otomatis dengan guard division-by-zero
- **Offline Queue**: simpan ke Hive jika jaringan putus, kirim ulang otomatis

### 📱 Flutter — Admin

- **Login** dengan role Admin
- **Home Page**: status ON/OFF semua mesin real-time (polling 5 detik)
- **Engineering Page**: grafik yield per mesin (skip nilai null/OFF)
- **History Page**: riwayat log paginated
- **Parameter Page**: form input lengkap (termasuk IoT override manual)
- **Setting Page**: CRUD mesin, heater, nilai max, die head, `input_mode`, device token ESP32
- **Product Page**: CRUD produk
- **User Page**: CRUD operator — tambah, edit, nonaktifkan, hapus (jika belum ada log), reset password

### 🌐 Web Dashboard — Admin

- **Login**: admin only
- **Dashboard**: real-time cards 14 mesin + status + parameter
- **Preview Page**:
  - Mode normal: chart yield per mesin susun ke bawah
  - **Mode Fullscreen**: grid konfigurasi (1–4 kolom), auto-slide setiap X detik jika mesin > kapasitas layar, interval dapat dikonfigurasi
  - **Display Token**: admin generate token publik → URL `/display/{token}` bisa diakses tanpa login untuk monitor dinding; read-only, tidak ada sidebar
- **History Page**: filter tanggal wajib + export PDF/Excel
- **Setting Page**: CRUD mesin + display settings (kolom, interval, token publik)
- **Product Page**: CRUD produk
- **User Page**: CRUD + reset password + hapus user

---

## 4. User Flow (Tambahan IoT)

```
ESP32 (Mesin A1, mode iot):
  └── Baca sensor RPM + Line Speed + Heater tiap N detik
        └── POST /api/v1/iot/readings/1 (Device Token)
              └── Simpan ke iot_sensor_readings (upsert per mesin)

Operator buka Flutter, pilih Mesin A1 (mode iot):
  └── Flutter GET /api/v1/iot/readings/latest/1
        └── Auto-fill RPM, Line Speed, Heater (disabled)
              └── Operator isi: produk, shift, stabilizer, dll
                    └── Tekan Simpan → POST /api/v1/logs (data gabungan)

Admin ganti A1 ke mode manual (ESP32 bermasalah):
  └── Setting → Mesin A1 → input_mode: iot → manual
        └── Flutter A1 tampilkan semua field manual seperti biasa
```

---

## 5. Architecture

```mermaid
flowchart TD
    subgraph IoT["🤖 ESP32 (A1 pilot)"]
        SENSOR[Sensor RPM + Speed + Heater]
        ESP[ESP32 Wi-Fi]
        SENSOR --> ESP
    end

    subgraph Mobile["📱 Flutter App"]
        OP[Operator - Manual / IoT Auto-fill]
        LOCK[Session Lock]
        QUEUE[Offline Queue Hive]
    end

    subgraph Backend["⚙️ Laravel API /api/v1/"]
        THROTTLE[Rate Limiter]
        AUTH[Sanctum + Role Guard]
        IOT_AUTH[Device Token Guard]
        CTRL[Controllers]
        CALC[Calculation Re-validator]
    end

    subgraph Display["🖥️ Monitor Dinding"]
        PUBLIC[/display/token - No Login]
    end

    subgraph Web["🌐 Web Dashboard"]
        DASH[Dashboard Real-time]
        PREVIEW[Preview Grid Fullscreen]
    end

    subgraph DB["🗄️ MySQL"]
        TABLES[(machine_logs · iot_sensor_readings\ndevice_tokens · display_settings)]
    end

    ESP --"POST /api/v1/iot/readings/{id}"--> IOT_AUTH
    OP --"POST /api/v1/logs"--> THROTTLE --> AUTH --> CTRL
    IOT_AUTH --> CTRL --> CALC --> DB
    QUEUE --"retry saat online"--> THROTTLE
    Web --> AUTH
    DASH --"WebSocket / Polling"--> AUTH
    PUBLIC --"token check"--> PREVIEW
    PREVIEW --> DB
```

---

## 6. Database Schema

### Perubahan & Tambahan

#### `users` — perubahan kolom

| Kolom           | Tipe                      | Keterangan |
| --------------- | ------------------------- | ---------- |
| operator_number | VARCHAR, unique, NOT NULL | login identifier, string |
| email           | —                         | **dihapus** |
| password        | VARCHAR                   | bcrypt, min 6 char, default: ext123 |
| position        | VARCHAR, NOT NULL         | **BARU** — "Engineer", "Supervisor", dll |
| department      | VARCHAR, nullable         | **BARU** — "Engineering", "Extrusion 1", dll |

#### `customers` — tabel baru

| Kolom     | Tipe    | Keterangan |
| --------- | ------- | ---------- |
| id        | INT PK  | |
| name      | VARCHAR | "JAPACK'S INC.", "STC COMPANY LIMITED", dll |
| is_active | BOOLEAN | default true |

#### `machines` — tambah kolom

| Kolom      | Tipe                 | Keterangan |
| ---------- | -------------------- | ---------- |
| input_mode | ENUM('manual','iot') | default 'manual'; IoT pilot: A3, B10 |

#### `heater_configs` — tambah kolom

| Kolom      | Tipe             | Keterangan |
| ---------- | ---------------- | ---------- |
| screw_name | VARCHAR, nullable | **BARU** — "A-OUT", "B-MID", "C-INNER", null untuk 1 screw |

#### `products` — tambah kolom

| Kolom           | Tipe              | Keterangan |
| --------------- | ----------------- | ---------- |
| customer_id     | FK→customers      | **BARU** — NOT NULL |
| revision        | VARCHAR(10)       | **BARU** — "A","B","1","G", dll |
| length_per_roll | FLOAT, nullable   | **BARU** — M/roll, referensi saja |
| plastic_type    | VARCHAR           | **BARU** — default 'PE' |

#### `machine_logs` — tambah kolom

| Kolom       | Tipe              | Keterangan |
| ----------- | ----------------- | ---------- |
| customer_id | FK→customers, nullable | **BARU** — snapshot saat log dibuat |

#### `iot_sensor_readings` — tabel baru

Lihat CONTEXT.md.

#### `device_tokens` — tabel baru

Lihat CONTEXT.md.

#### `display_settings` — tabel baru (satu baris)

Lihat CONTEXT.md.

---

## 7. Tech Stack

_(tidak berubah dari v1.1 — Laravel 12, Flutter 3.29, MySQL 8, Reverb)_

---

## 8. Rumus Kalkulasi

_(tidak berubah dari v1.1 — semua guard division-by-zero tetap berlaku)_

> **Catatan IoT**: Saat mode IoT, Flutter mengambil `rpm` dan `line_speed` dari `iot_sensor_readings` dan menggunakannya dalam kalkulasi yang sama. Hasil kalkulasi tetap diverifikasi server seperti biasa.

---

## 9. Security & Validation Rules

_(tidak berubah dari v1.1, ditambah:)_

### Session Lock (Flutter)

- Saat `AppLifecycleState.paused` → mulai timer (default 5 menit)
- Saat `AppLifecycleState.resumed` → jika timer habis, tampilkan `SessionLockScreen`
- `SessionLockScreen` minta password → POST `/api/v1/auth/verify-password`
- Durasi lock dapat dikonfigurasi operator di app settings (disimpan di Hive)

### Login Policy

- Login menggunakan `operator_number` + `password`
- Tidak ada email — aplikasi internal pabrik
- `operator_number` bersifat unique, contoh: 849, 1386, 1431
- Password default semua user baru: `ext123` (min 6 karakter)
- Admin login juga menggunakan operator_number

### Device Token (ESP32)

- Header: `X-Device-Token: {plain_token}`
- Middleware `CheckDeviceToken` memvalidasi token di tabel `device_tokens`
- Token hanya berlaku untuk `machine_id` yang terdaftar
- Endpoint IoT tidak menggunakan Sanctum — pakai middleware terpisah

### Display Token (Monitor Dinding)

- Route `/display/{token}` memvalidasi token di `display_settings.public_token`
- Jika valid: tampilkan Preview page (read-only, tanpa sidebar, tanpa login)
- Jika tidak valid / `is_public = false`: redirect ke login

### Admin Delete User

- Jika user belum punya log → hard delete diizinkan
- Jika user sudah punya log → tolak 422, hanya bisa nonaktifkan (`is_active = false`)

---

_PRD v1.2 — siap sebagai referensi development._
