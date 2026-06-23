# API_CONTRACT.md — Kontrak API Lengkap

> **Versi 1.2** — Ditambahkan: IoT endpoints, Session Lock, Display Settings, User Delete & Password Reset.

---

## 📌 Konvensi Umum

### Headers

```
Content-Type: application/json
Accept: application/json
Authorization: Bearer {sanctum_token}       ← semua endpoint kecuali login & IoT
X-Device-Token: {plain_token}               ← khusus endpoint IoT (ESP32)
```

### Format Response

```json
{ "message": "...", "data": { ... } }       ← sukses
{ "message": "...", "errors": { ... } }     ← error validasi
```

### HTTP Codes

| Code | Situasi                      |
| ---- | ---------------------------- |
| 200  | GET / aksi sukses            |
| 201  | POST store sukses            |
| 401  | Token tidak valid            |
| 403  | Role tidak punya akses       |
| 404  | Tidak ditemukan              |
| 422  | Validasi gagal               |
| 429  | Rate limit / duplikat submit |

---

## 🔐 AUTH

### `POST /api/v1/auth/login` [throttle: 5/menit/IP]

```json

// Request
{ "operator_number": "849", "password": "ext123" }

// Response 200
{
  "message": "Login berhasil.",
  "data": {
    "token": "1|aB3cD4eF5gH6iJ7kL8mN9oP0",
    "user": {
      "id": 2,
      "name": "Nafsiah",
      "operator_number": "849",
      "role": "operator",
      "date_joined": "2023-01-15",
      "is_active": true
    }
  }
}

// Response 401
{ "message": "Nomor operator atau password salah." }

// Response 429
{ "message": "Terlalu banyak percobaan. Coba lagi dalam 60 detik." }
```

### `POST /api/v1/auth/verify-password` [auth] — untuk session lock

```json
// Request
{ "password": "Password123" }

// Response 200
{ "message": "Password valid.", "data": { "verified": true } }
// Response 401
{ "message": "Password salah.", "data": { "verified": false } }
```

### `POST /api/v1/auth/logout` [auth]

```json
// Response 200
{ "message": "Logout berhasil." }
```

### `GET /api/v1/auth/me` [auth]

```json
// Response 200
{
  "data": {
    "id": 2,
    "name": "Nafsiah",
    "operator_number": "849",
    "role": "operator",
    "date_joined": "2023-01-15",
    "working_duration": "2 tahun 3 bulan",
    "is_active": true
  }
}
```

---

## 🏭 MACHINES

### `GET /api/v1/machines` [operator|admin]

```json
// Response 200
{
  "data": [
    {
      "id": 1,
      "machine_number": "A1",
      "max_rpm": 100.0,
      "max_line_speed": 50.0,
      "max_blower_hz": 60.0,
      "die_head_size": 150.0,
      "input_mode": "iot",
      "is_configured": true,
      "is_active": true
    },
    {
      "id": 8,
      "machine_number": "B1r",
      "max_rpm": 0.0,
      "max_line_speed": 0.0,
      "max_blower_hz": 0.0,
      "die_head_size": 0.0,
      "input_mode": "manual",
      "is_configured": false,
      "is_active": true
    }
  ]
}
```

> `is_configured: false` → Flutter blokir mesin ini dari form operator.
> `input_mode: "iot"` → Flutter auto-fill RPM/Speed/Heater dari ESP32.

### `GET /api/v1/machines/status` [operator|admin]

> ⚠️ Daftarkan route ini SEBELUM `machines/{id}`.

```json
// Response 200
{
  "data": [
    {
      "machine_id": 1,
      "machine_number": "A1",
      "machine_status": true,
      "input_mode": "iot",
      "last_logged_at": "2025-01-15T08:30:00.000000Z",
      "operator_name": "Ahmad Fauzi",
      "off_note": null
    },
    {
      "machine_id": 2,
      "machine_number": "A2",
      "machine_status": false,
      "input_mode": "manual",
      "last_logged_at": "2025-01-15T06:00:00.000000Z",
      "operator_name": "Budi Santoso",
      "off_note": "Ganti filter barrel"
    },
    {
      "machine_id": 3,
      "machine_number": "A3",
      "machine_status": null,
      "input_mode": "manual",
      "last_logged_at": null,
      "operator_name": null,
      "off_note": null
    }
  ]
}
```

### `GET /api/v1/machines/{id}/heaters` [operator|admin]

```json
// Response 200
{
  "data": [
    { "id": 1, "zone_name": "C1", "order_position": 1, "is_active": true },
    { "id": 2, "zone_name": "C2", "order_position": 2, "is_active": true },
    { "id": 3, "zone_name": "C3", "order_position": 3, "is_active": true },
    { "id": 4, "zone_name": "C4", "order_position": 4, "is_active": true },
    { "id": 5, "zone_name": "C5", "order_position": 5, "is_active": true },
    { "id": 6, "zone_name": "AD", "order_position": 6, "is_active": true },
    { "id": 7, "zone_name": "J", "order_position": 7, "is_active": true }
  ]
}
```

### `POST /api/v1/machines/{id}/device-token` [admin]

```json
// Request: tidak ada body
// Response 201
{
  "message": "Device token berhasil dibuat.",
  "data": {
    "machine_number": "A1",
    "token": "dt_plain_abc123xyz789",
    "note": "Simpan token ini sekarang. Tidak bisa ditampilkan lagi."
  }
}
```

### `DELETE /api/v1/machines/{id}/device-token` [admin]

```json
// Response 200
{ "message": "Device token A1 berhasil direvoke." }
```

---

## 🤖 IOT SENSOR

### `POST /api/v1/iot/readings/{machine_id}` [X-Device-Token]

_Digunakan oleh ESP32. Bukan Sanctum — pakai header X-Device-Token._

```json
// Request
{
  "rpm": 75.5,
  "line_speed": 32.0,
  "blower_hz": 45.0,
  "heater_data": [
    { "zone": "C1", "temp": 180.0 },
    { "zone": "C2", "temp": 185.0 },
    { "zone": "C3", "temp": 190.0 },
    { "zone": "C4", "temp": 188.0 },
    { "zone": "C5", "temp": 185.0 },
    { "zone": "AD", "temp": 195.0 },
    { "zone": "J",  "temp": 200.0 }
  ],
  "recorded_at": "2025-01-15T08:29:55Z"
}

// Response 200 (upsert)
{ "message": "Sensor data berhasil disimpan." }

// Response 401 (token tidak valid)
{ "message": "Device token tidak valid atau tidak aktif." }
```

### `GET /api/v1/iot/readings/latest/{machine_id}` [operator|admin]

_Digunakan oleh Flutter untuk auto-fill form di mode IoT._

```json
// Response 200
{
  "data": {
    "machine_id": 1,
    "machine_number": "A1",
    "rpm": 75.5,
    "line_speed": 32.0,
    "blower_hz": 45.0,
    "heater_data": [
      { "zone": "C1", "temp": 180.0 },
      { "zone": "C2", "temp": 185.0 },
      { "zone": "C3", "temp": 190.0 },
      { "zone": "C4", "temp": 188.0 },
      { "zone": "C5", "temp": 185.0 },
      { "zone": "AD", "temp": 195.0 },
      { "zone": "J",  "temp": 200.0 }
    ],
    "recorded_at": "2025-01-15T08:29:55.000000Z"
  }
}

// Response 404 (belum ada data dari ESP32)
{ "message": "Belum ada data sensor untuk mesin ini." }
```

---

## 📦 PRODUCTS

### `GET /api/v1/products` [operator|admin]

```json
// Response 200
{
  "data": [
    {
      "id": 1,
      "item_name": "PE Film 25µm",
      "layer": 3,
      "density": 0.923,
      "thickness": 25.0,
      "width": 1200.0,
      "is_active": true
    }
  ]
}
```

### `POST /api/v1/products` [admin]

```json
// Request
{
  "item_name": "PE Film 25µm",
  "layer": 3,
  "density": 0.923,
  "thickness": 25.0,
  "width": 1200.0
}
// Response 201
{ "message": "Produk berhasil ditambahkan.", "data": { "id": 1 } }
```

### `PUT /api/v1/products/{id}` [admin]

```json
// Request: sama dengan POST
// Response 200
{ "message": "Produk berhasil diupdate." }
```

### `PATCH /api/v1/products/{id}/toggle` [admin]

```json
// Response 200
{ "message": "Produk berhasil dinonaktifkan." }
```

---

## 👷 OPERATORS

### `GET /api/v1/operators` [operator|admin]

```json
// Response 200
{
  "data": [
    {
      "id": 2,
      "name": "Nafsiah",
      "operator_number": "849",
      "role": "operator",
      "date_joined": "2023-01-15",
      "is_active": true
    }
  ]
}
```

### `GET /api/v1/operators/{id}` [operator|admin]

```json
// Response 200
{
  "data": {
    "id": 2,
    "name": "Nafsiah",
    "operator_number": "849",
    "role": "operator",
    "date_joined": "2023-01-15",
    "working_duration": "2 tahun 3 bulan",
    "is_active": true
  }
}
```

### `POST /api/v1/users` [admin]

```json
// Request
{
  "name": "Nafsiah",
  "operator_number": "849",
  "role": "operator",
  "password": "ext123",
  "date_joined": "2023-01-15"
}
// Response 201
{ "message": "User berhasil ditambahkan.", "data": { "id": 2 } }

// Response 422 (operator_number sudah ada)
{
  "message": "Validasi gagal.",
  "errors": {
    "operator_number": ["Nomor operator sudah digunakan."]
  }
}
```

### `PUT /api/v1/users/{id}` [admin]

```json
// Request: sama dengan POST (operator_number unique ignore self)
// Response 200
{ "message": "User berhasil diupdate." }
```

### `PATCH /api/v1/users/{id}/toggle` [admin]

```json
// Response 200
{ "message": "User berhasil dinonaktifkan." }
```

---

## 👥 USERS

### `DELETE /api/v1/users/{id}` [admin]

```json
// Response 200 (berhasil hapus)
{ "message": "User Ahmad Fauzi berhasil dihapus." }

// Response 422 (sudah punya log)
{
  "message": "User tidak dapat dihapus karena memiliki data log.",
  "errors": {
    "user": ["Nonaktifkan user ini daripada menghapusnya."]
  }
}
```

### `PUT /api/v1/users/{id}/password` [admin]

```json
// Request
{
  "password": "ext123",
  "password_confirmation": "ext123"
}

// Response 200
{ "message": "Password Ahmad Fauzi berhasil direset." }

// Response 422
{
  "message": "Validasi gagal.",
  "errors": {
    "password": ["Password minimal 6 karakter."]
  }
}
```

---

## 📋 LOGS

### `POST /api/v1/logs` — Mesin ON (manual)

```json
// Request
{
  "machine_id": 1, "operator_id": 2, "product_id": 1,
  "shift": 1, "machine_status": true, "off_note": null,
  "rpm": 75.5, "line_speed": 32.0, "blower_hz": 45.0,
  "stabilizer_size": null,
  "output_kg_hr": 85.32, "yield_value": 1.130, "bur_value": 2.541,
  "logged_at": "2025-01-15T08:30:00Z",
  "heater_values": [
    { "heater_config_id": 1, "temperature_celsius": 180.0 },
    { "heater_config_id": 2, "temperature_celsius": 185.0 },
    { "heater_config_id": 3, "temperature_celsius": 190.0 },
    { "heater_config_id": 4, "temperature_celsius": 188.0 },
    { "heater_config_id": 5, "temperature_celsius": 185.0 },
    { "heater_config_id": 6, "temperature_celsius": 195.0 },
    { "heater_config_id": 7, "temperature_celsius": 200.0 }
  ]
}
// Response 201
{ "message": "Log berhasil disimpan.", "data": { "id": 1234, "logged_at": "..." } }
```

### `POST /api/v1/logs` — Mesin ON (IoT mode — data gabungan Flutter + ESP32)

```json
// Request: sama persis dengan manual, bedanya RPM/Speed/Heater diambil dari iot_sensor_readings
// Format identik — server tidak perlu tahu sumbernya dari IoT atau manual
{
  "machine_id": 1, "operator_id": 2, "product_id": 1,
  "shift": 1, "machine_status": true, "off_note": null,
  "rpm": 75.5,          // ← dari ESP32 (auto-filled di Flutter)
  "line_speed": 32.0,   // ← dari ESP32
  "blower_hz": 45.0,    // ← dari ESP32 (jika ada)
  "stabilizer_size": 160.0,   // ← input manual operator
  "output_kg_hr": 85.32, "yield_value": 1.130, "bur_value": 2.458,
  "logged_at": "2025-01-15T08:30:00Z",
  "heater_values": [...]   // ← dari ESP32 (auto-filled)
}
```

### `POST /api/v1/logs` — Mesin OFF

```json
{
  "machine_id": 1, "operator_id": 2, "product_id": null,
  "shift": 1, "machine_status": false,
  "off_note": "Ganti filter barrel",
  "rpm": null, "line_speed": null, "blower_hz": null,
  "stabilizer_size": null,
  "output_kg_hr": null, "yield_value": null, "bur_value": null,
  "logged_at": "2025-01-15T06:00:00Z",
  "heater_values": []
}
// Response 201
{ "message": "Log berhasil disimpan.", "data": { "id": 1235, "logged_at": "..." } }

// Response 422 (off_note kosong)
{ "message": "Validasi gagal.", "errors": { "off_note": ["Catatan wajib saat mesin OFF."] } }

// Response 429 (duplikat)
{ "message": "Duplikat submit terdeteksi." }
```

### `GET /api/v1/logs` [admin]

Query: `?machine_id=1&date_from=2025-01-01&date_to=2025-01-31&shift=1&per_page=50&page=1`

```json
// Response 200
{
  "data": [
    {
      "id": 1234,
      "machine_number": "A1",
      "operator_name": "Ahmad Fauzi",
      "product_name": "PE Film 25µm",
      "shift": 1,
      "machine_status": true,
      "off_note": null,
      "rpm": 75.5,
      "rpm_pct": 75.5,
      "line_speed": 32.0,
      "speed_pct": 64.0,
      "blower_hz": 45.0,
      "blower_pct": 75.0,
      "output_kg_hr": 85.32,
      "yield_value": 1.13,
      "bur_value": 2.541,
      "heater_values": [
        { "zone_name": "C1", "temperature_celsius": 180.0 },
        { "zone_name": "AD", "temperature_celsius": 195.0 }
      ],
      "logged_at": "2025-01-15T08:30:00.000000Z"
    }
  ],
  "meta": { "current_page": 1, "per_page": 50, "total": 1234, "last_page": 25 }
}
```

---

## 🖥️ DISPLAY SETTINGS

### `GET /api/v1/display/settings` [admin]

```json
// Response 200
{
  "data": {
    "columns": 2,
    "interval_seconds": 10,
    "auto_slide": true,
    "is_public": true,
    "public_url": "https://yourdomain.com/display/tok_abc123xyz"
  }
}
```

### `PUT /api/v1/display/settings` [admin]

```json
// Request
{
  "columns": 3,
  "interval_seconds": 15,
  "auto_slide": true,
  "is_public": true,
  "regenerate_token": false
}

// Response 200
{
  "message": "Display settings berhasil disimpan.",
  "data": {
    "columns": 3, "interval_seconds": 15,
    "auto_slide": true, "is_public": true,
    "public_url": "https://yourdomain.com/display/tok_abc123xyz"
  }
}
```

---

## 📡 WEBSOCKET EVENT

### `MachineLogUpdated` — channel `private-machine.{id}`

```json
{
  "machine_id": 1,
  "machine_number": "A1",
  "machine_status": true,
  "input_mode": "iot",
  "operator_name": "Ahmad Fauzi",
  "off_note": null,
  "rpm": 75.5,
  "rpm_pct": 75.5,
  "line_speed": 32.0,
  "speed_pct": 64.0,
  "blower_hz": 45.0,
  "blower_pct": 75.0,
  "output_kg_hr": 85.32,
  "yield_value": 1.13,
  "bur_value": 2.541,
  "logged_at": "2025-01-15T08:30:00.000000Z"
}
```
