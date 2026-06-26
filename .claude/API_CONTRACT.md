# API_CONTRACT.md — Kontrak API Lengkap

> **Versi 1.3** — Added: Customers endpoints, updated Products (customer_id, revision), updated Users (position, department), updated Auth/me response, updated Logs (customer_id).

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

| Code | Situasi |
| ---- | ------- |
| 200  | GET / aksi sukses |
| 201  | POST store sukses |
| 401  | Token tidak valid |
| 403  | Role tidak punya akses |
| 404  | Tidak ditemukan |
| 422  | Validasi gagal |
| 429  | Rate limit / duplikat submit |

---

## 🔐 AUTH

### `POST /api/v1/auth/login` [throttle: 5/menit/IP]

```json
// Request
{ "operator_number": "03948", "password": "ext123" }

// Response 200
{
  "message": "Login successful.",
  "data": {
    "token": "1|aB3cD4eF5gH6iJ7kL8mN9oP0",
    "user": {
      "id": 1,
      "name": "Jeeva",
      "operator_number": "03948",
      "role": "operator",
      "position": "Supervisor",
      "department": "Extrusion 1",
      "date_joined": "2023-01-15",
      "is_active": true
    }
  }
}

// Response 401
{ "message": "Invalid operator number or password." }

// Response 429
{ "message": "Too many attempts. Try again in 60 seconds." }
```

### `GET /api/v1/auth/me` [auth]

```json
// Response 200
{
  "data": {
    "id": 1,
    "name": "Jeeva",
    "operator_number": "03948",
    "role": "operator",
    "position": "Supervisor",
    "department": "Extrusion 1",
    "date_joined": "2023-01-15",
    "working_duration": "2 years 3 months",
    "is_active": true
  }
}
```

### `POST /api/v1/auth/verify-password` [auth]

```json
// Request
{ "password": "ext123" }

// Response 200
{ "message": "Password verified.", "data": { "verified": true } }

// Response 401
{ "message": "Incorrect password.", "data": { "verified": false } }
```

### `POST /api/v1/auth/logout` [auth]

```json
// Response 200
{ "message": "Logged out successfully." }
```

---

## 🏢 CUSTOMERS

### `GET /api/v1/customers` [operator|admin]

```json
// Response 200
{
  "data": [
    { "id": 1, "name": "JAPACK'S INC.",       "is_active": true },
    { "id": 2, "name": "STC COMPANY LIMITED", "is_active": true },
    { "id": 3, "name": "JMP HOLDING (AUS)",   "is_active": true },
    { "id": 4, "name": "SMYJ PTY LTD (JMP)",  "is_active": true }
  ]
}
```

### `POST /api/v1/customers` [admin]

```json
// Request
{ "name": "NEW CUSTOMER LTD" }

// Response 201
{ "message": "Customer added successfully.", "data": { "id": 5 } }

// Response 422 (name sudah ada)
{
  "message": "Validation failed.",
  "errors": { "name": ["Customer name already exists."] }
}
```

### `PUT /api/v1/customers/{id}` [admin]

```json
// Request
{ "name": "NEW CUSTOMER LTD UPDATED" }

// Response 200
{ "message": "Customer updated successfully." }
```

### `PATCH /api/v1/customers/{id}/toggle` [admin]

```json
// Response 200
{ "message": "Customer deactivated successfully." }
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
      "machine_number": "A3",
      "max_rpm": 100.0,
      "max_line_speed": 50.0,
      "max_blower_hz": 60.0,
      "die_head_size": 150.0,
      "input_mode": "manual",
      "is_configured": true,
      "is_active": true
    },
    {
      "id": 5,
      "machine_number": "A6",
      "max_rpm": 0.0,
      "max_line_speed": 0.0,
      "max_blower_hz": 0.0,
      "die_head_size": 120.0,
      "input_mode": "manual",
      "is_configured": false,
      "is_active": false    // dismantled
    }
  ]
}
```

### `GET /api/v1/machines/status` [operator|admin]

> ⚠️ Route ini HARUS didaftarkan SEBELUM `machines/{id}`.

```json
// Response 200
{
  "data": [
    {
      "machine_id": 1,
      "machine_number": "A3",
      "machine_status": true,
      "input_mode": "manual",
      "last_logged_at": "2025-01-15T08:30:00.000000Z",
      "operator_name": "Jeeva",
      "off_note": null
    },
    {
      "machine_id": 2,
      "machine_number": "A4",
      "machine_status": false,
      "input_mode": "manual",
      "last_logged_at": "2025-01-15T06:00:00.000000Z",
      "operator_name": "Sanjay",
      "off_note": "Change barrel filter"
    },
    {
      "machine_id": 3,
      "machine_number": "A5(a)",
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
// Response 200 — single screw machine (e.g. A3, B10)
{
  "data": [
    { "id": 1, "screw_name": null, "zone_name": "C1", "order_position": 1, "is_active": true },
    { "id": 2, "screw_name": null, "zone_name": "C2", "order_position": 2, "is_active": true },
    { "id": 3, "screw_name": null, "zone_name": "AD", "order_position": 3, "is_active": true },
    { "id": 4, "screw_name": null, "zone_name": "D1", "order_position": 4, "is_active": true }
  ]
}

// Response 200 — multi-screw machine (e.g. A11)
{
  "data": [
    { "id": 10, "screw_name": "A-OUT",   "zone_name": "C1", "order_position": 1, "is_active": true },
    { "id": 11, "screw_name": "A-OUT",   "zone_name": "C2", "order_position": 2, "is_active": true },
    { "id": 12, "screw_name": "A-OUT",   "zone_name": "C3", "order_position": 3, "is_active": true },
    { "id": 13, "screw_name": "A-OUT",   "zone_name": "AD", "order_position": 4, "is_active": true },
    { "id": 14, "screw_name": "A-OUT",   "zone_name": "J",  "order_position": 5, "is_active": true },
    { "id": 15, "screw_name": "B-MID",   "zone_name": "C1", "order_position": 1, "is_active": true },
    { "id": 16, "screw_name": "B-MID",   "zone_name": "C2", "order_position": 2, "is_active": true },
    { "id": 17, "screw_name": "B-MID",   "zone_name": "CF", "order_position": 6, "is_active": true },
    { "id": 18, "screw_name": "B-MID",   "zone_name": "D1", "order_position": 7, "is_active": true },
    { "id": 19, "screw_name": "C-INNER", "zone_name": "C1", "order_position": 1, "is_active": true },
    { "id": 20, "screw_name": "C-INNER", "zone_name": "C2", "order_position": 2, "is_active": true }
  ]
}
```

> **Flutter grouping logic:**
> - `screw_name == null` on all items → render flat list
> - Any `screw_name` present → group by screw_name, render with screw header per group

### `POST /api/v1/machines/{id}/device-token` [admin]

```json
// Response 201
{
  "message": "Device token generated successfully.",
  "data": {
    "machine_number": "A3",
    "token": "dt_plain_abc123xyz789",
    "note": "Copy this token now. It will not be shown again."
  }
}
```

### `DELETE /api/v1/machines/{id}/device-token` [admin]

```json
// Response 200
{ "message": "Device token for A3 revoked successfully." }
```

---

## 🤖 IOT SENSOR

### `POST /api/v1/iot/readings/{machine_id}` [X-Device-Token]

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
    { "zone": "AD", "temp": 195.0 },
    { "zone": "D1", "temp": 200.0 },
    { "zone": "D2", "temp": 198.0 }
  ],
  "recorded_at": "2025-01-15T08:29:55Z"
}

// Response 200
{ "message": "Sensor data saved successfully." }

// Response 401
{ "message": "Invalid or inactive device token." }
```

### `GET /api/v1/iot/readings/latest/{machine_id}` [operator|admin]

```json
// Response 200
{
  "data": {
    "machine_id": 1,
    "machine_number": "A3",
    "rpm": 75.5,
    "line_speed": 32.0,
    "blower_hz": 45.0,
    "heater_data": [
      { "zone": "C1", "temp": 180.0 },
      { "zone": "C2", "temp": 185.0 },
      { "zone": "C3", "temp": 190.0 },
      { "zone": "AD", "temp": 195.0 },
      { "zone": "D1", "temp": 200.0 },
      { "zone": "D2", "temp": 198.0 }
    ],
    "recorded_at": "2025-01-15T08:29:55.000000Z"
  }
}

// Response 404
{ "message": "No sensor data available for this machine." }
```

---

## 📦 PRODUCTS

### `GET /api/v1/products` [operator|admin]

Query params:
- `?customer_id={id}` → filter by customer (digunakan di form operator)
- `?is_active=1` → hanya produk aktif (default)

```json
// Response 200
{
  "data": [
    {
      "id": 1,
      "customer_id": 1,
      "customer_name": "JAPACK'S INC.",
      "item_name": "CCB45",
      "revision": "A",
      "layer": 2,
      "density": 0.90,
      "thickness": 28.0,
      "width": 650.0,
      "length_per_roll": 7030.0,
      "plastic_type": "PE",
      "is_active": true
    },
    {
      "id": 2,
      "customer_id": 1,
      "customer_name": "JAPACK'S INC.",
      "item_name": "CCB70",
      "revision": "A",
      "layer": 2,
      "density": 0.90,
      "thickness": 37.0,
      "width": 800.0,
      "length_per_roll": 4130.0,
      "plastic_type": "PE",
      "is_active": true
    }
  ]
}
```

### `POST /api/v1/products` [admin]

```json
// Request
{
  "customer_id": 1,
  "item_name": "CCB45",
  "revision": "A",
  "layer": 2,
  "density": 0.90,
  "thickness": 28.0,
  "width": 650.0,
  "length_per_roll": 7030.0,
  "plastic_type": "PE"
}

// Response 201
{ "message": "Product added successfully.", "data": { "id": 1 } }
```

### `PUT /api/v1/products/{id}` [admin]

```json
// Request: sama dengan POST
// Response 200
{ "message": "Product updated successfully." }
```

### `PATCH /api/v1/products/{id}/toggle` [admin]

```json
// Response 200
{ "message": "Product deactivated successfully." }
```

### `POST /api/v1/products/import` [admin]

```json
// Request: multipart/form-data
// file: Excel file (.xlsx)

// Response 200
{
  "message": "Import successful.",
  "data": {
    "imported": 1045,
    "skipped": 3,
    "errors": [
      { "row": 45, "reason": "Customer not found: UNKNOWN CO." }
    ]
  }
}

// Response 422
{ "message": "Invalid file format. Please upload an .xlsx file." }
```

---

## 👷 OPERATORS

### `GET /api/v1/operators` [operator|admin]

```json
// Response 200
{
  "data": [
    {
      "id": 1,
      "name": "Jeeva",
      "operator_number": "03948",
      "role": "operator",
      "position": "Supervisor",
      "department": "Extrusion 1",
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
    "id": 1,
    "name": "Jeeva",
    "operator_number": "03948",
    "role": "operator",
    "position": "Supervisor",
    "department": "Extrusion 1",
    "date_joined": "2023-01-15",
    "working_duration": "2 years 3 months",
    "is_active": true
  }
}
```

---

## 👥 USERS

### `POST /api/v1/users` [admin]

```json
// Request
{
  "name": "Jeeva",
  "operator_number": "03948",
  "role": "operator",
  "position": "Supervisor",
  "department": "Extrusion 1",
  "password": "ext123",
  "date_joined": "2023-01-15"
}

// Response 201
{ "message": "User created successfully.", "data": { "id": 1 } }

// Response 422
{
  "message": "Validation failed.",
  "errors": {
    "operator_number": ["Operator number already in use."]
  }
}
```

### `PUT /api/v1/users/{id}` [admin]

```json
// Request: sama dengan POST (operator_number unique ignore self)
// Response 200
{ "message": "User updated successfully." }
```

### `PATCH /api/v1/users/{id}/toggle` [admin]

```json
// Response 200
{ "message": "User deactivated successfully." }
```

### `DELETE /api/v1/users/{id}` [admin]

```json
// Response 200
{ "message": "User Jeeva deleted successfully." }

// Response 422 (sudah punya log)
{
  "message": "Cannot delete user with existing records.",
  "errors": {
    "user": ["Deactivate this user instead of deleting."]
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
{ "message": "Password for Jeeva has been reset." }

// Response 422
{
  "message": "Validation failed.",
  "errors": { "password": ["Password must be at least 6 characters."] }
}
```

---

## 📋 LOGS

### `POST /api/v1/logs` — Machine ON

```json
// Request
{
  "machine_id": 1,
  "operator_id": 1,
  "customer_id": 1,
  "product_id": 1,
  "shift": 1,
  "machine_status": true,
  "off_note": null,
  "rpm": 75.5,
  "line_speed": 32.0,
  "blower_hz": 45.0,
  "stabilizer_size": null,
  "output_kg_hr": 85.32,
  "yield_value": 1.130,
  "bur_value": 2.541,
  "logged_at": "2025-01-15T08:30:00Z",
  "heater_values": [
    { "heater_config_id": 1, "temperature_celsius": 180.0 },
    { "heater_config_id": 2, "temperature_celsius": 185.0 },
    { "heater_config_id": 3, "temperature_celsius": 190.0 },
    { "heater_config_id": 4, "temperature_celsius": 195.0 },
    { "heater_config_id": 5, "temperature_celsius": 200.0 }
  ]
}

// Response 201
{ "message": "Log saved successfully.", "data": { "id": 1234, "logged_at": "..." } }
```

### `POST /api/v1/logs` — Machine OFF

```json
{
  "machine_id": 1,
  "operator_id": 1,
  "customer_id": null,
  "product_id": null,
  "shift": 1,
  "machine_status": false,
  "off_note": "Change barrel filter",
  "rpm": null, "line_speed": null, "blower_hz": null,
  "stabilizer_size": null,
  "output_kg_hr": null, "yield_value": null, "bur_value": null,
  "logged_at": "2025-01-15T06:00:00Z",
  "heater_values": []
}

// Response 201
{ "message": "Log saved successfully.", "data": { "id": 1235, "logged_at": "..." } }

// Response 422 (off_note kosong)
{ "message": "Validation failed.", "errors": { "off_note": ["Downtime reason is required when machine is stopped."] } }

// Response 429 (duplikat)
{ "message": "Duplicate submission detected." }
```

### `GET /api/v1/logs` [admin]

Query: `?machine_id=1&customer_id=1&date_from=2025-01-01&date_to=2025-01-31&shift=1&per_page=50&page=1`

```json
// Response 200
{
  "data": [
    {
      "id": 1234,
      "machine_number": "A3",
      "operator_name": "Jeeva",
      "customer_name": "JAPACK'S INC.",
      "product_name": "CCB45",
      "revision": "A",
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

### `GET /api/v1/logs/yield/{machine_id}` [operator|admin]

```json
// Response 200
{
  "data": [
    { "logged_at": "2025-01-15T08:30:00.000000Z", "yield_value": 1.13 },
    { "logged_at": "2025-01-15T10:30:00.000000Z", "yield_value": 1.18 }
  ]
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
  "message": "Display settings updated.",
  "data": {
    "columns": 3,
    "interval_seconds": 15,
    "auto_slide": true,
    "is_public": true,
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
  "machine_number": "A3",
  "machine_status": true,
  "input_mode": "manual",
  "operator_name": "Jeeva",
  "customer_name": "JAPACK'S INC.",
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
