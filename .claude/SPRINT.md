# SPRINT.md — Urutan Pengerjaan
> **Versi 1.3** — Scope update: real machine data (54 machines), customers table, products update, users update.
> Selesaikan satu sprint sebelum lanjut.

---

## 🗺️ Gambaran Fase

```
Fase 1: Laravel Backend (Sprint 0–6)   ✅ Done
Fase 2: Flutter App    (Sprint 7–10)   🔄 In Progress
Fase 3: Web Dashboard  (Sprint 11–14)  ⏳ Pending
Fase 4: IoT            (Sprint 15–16)  ⏳ Pending
Fase 5: Deploy         (Sprint 17)     ⏳ Pending
```

---

## ⚠️ Scope Changes (v1.3) — Perlu Re-visit Backend

Sebelum melanjutkan Sprint 10 Flutter, ada beberapa perubahan scope dari data nyata yang perlu diimplementasikan di backend (bisa dikerjakan paralel atau sebelum Sprint 10 selesai):

### Database Changes:
- [ ] Migration baru: `create_customers_table`
- [ ] Migration update: `add_position_department_to_users_table`
- [ ] Migration update: `add_screw_name_to_heater_configs_table`
- [ ] Migration update: `add_customer_revision_etc_to_products_table`
- [ ] Migration update: `add_customer_id_to_machine_logs_table`

### Seeder Updates:
- [ ] `UserSeeder` → 51 users nyata (dari CSV), + position + department
- [ ] `MachineSeeder` → 62 mesin nyata (A3–D16 + EXT2), IoT pilot: A3 + B10
- [ ] `HeaterConfigSeeder` → + screw_name (EXT2 multi-screw), zona baru CF/D3/D4/D5
- [ ] `CustomerSeeder` → baru (4 customer contoh)
- [ ] `ProductSeeder` → update (+ customer_id, revision, dll)

### New API Endpoints:
- [ ] `GET /api/v1/customers` — list aktif
- [ ] `POST /api/v1/customers` — tambah customer
- [ ] `PUT /api/v1/customers/{id}` — edit customer
- [ ] `PATCH /api/v1/customers/{id}/toggle` — aktif/nonaktif
- [ ] `GET /api/v1/products?customer_id={id}` — filter by customer
- [ ] `POST /api/v1/products/import` — import Excel

### New Flutter Providers:
- [ ] `customerListProvider` — list customers
- [ ] `productByCustomerProvider(customerId)` — products filtered

---

## FASE 1 — Laravel Backend ✅ Done (with scope changes above)

### Sprint 0 ✅ — Project Setup
### Sprint 1 ✅ — Migrations, Models & Seeders
### Sprint 2 ✅ — Auth API
### Sprint 3 ✅ — Machine, Heater & Device Token API
### Sprint 4 ✅ — Product & User API
### Sprint 5 ✅ — Log API + Display Settings
### Sprint 6 ✅ — Export + WebSocket

---

## FASE 2 — Flutter App 🔄 In Progress

### Sprint 7 ✅ — Flutter Setup + Auth + Session Lock
### Sprint 8 ✅ — Flutter Operator Form + Kalkulasi Real-time
### Sprint 9 ✅ — IoT Auto-fill + Submit + Offline Queue

### Sprint 9+ ✅ — UI Improvements OperatorHomeScreen
- ✅ Searchable dropdown (operator, machine, product)
- ✅ Power toggle modern
- ✅ Quick remarks chips
- ✅ Gradient header
- ✅ Side-by-side Cancel + Save buttons

### Sprint 10 🔄 — Flutter Admin Screens

#### AdminHomeScreen ✅
- ✅ Collapsible SliverAppBar dengan gradient
- ✅ Summary strip (Online/Offline/No data/Total)
- ✅ Machine grid 2 kolom dengan status card
- ✅ Live indicator + auto-polling 5 detik
- ✅ Bottom navigation + More menu

#### Remaining Sprint 10:
- [ ] `EngineeringScreen` — grafik yield per mesin (fl_chart)
- [ ] `HistoryScreen` — list paginated + filter
- [ ] `ParameterScreen` — mirror operator form
- [ ] `SettingScreen` — CRUD mesin + input_mode
- [ ] `SettingHeaterScreen` — zona heater per mesin
- [ ] `SettingIotScreen` — generate/revoke device token
- [ ] `ProductScreen` — CRUD + import Excel
- [ ] `CustomerScreen` — CRUD customer (BARU)
- [ ] `AdminUserScreen` — CRUD + delete + reset password

#### Sprint 10 — Operator Form Updates (scope change):
- [ ] Tambah customer selector (filter by customer → load products)
- [ ] Update `logFormProvider` → tambah selectedCustomer
- [ ] Update `ProductModel` → tambah customer_id, revision, dll
- [ ] Update `CustomerModel` → baru

---

## FASE 3 — Web Dashboard ⏳ Pending

### Sprint 11 — Web Setup + Auth + Dashboard
### Sprint 12 — Preview Fullscreen Grid
### Sprint 13 — History + Export
### Sprint 14 — Setting + Product + Customer + User + Parameter

---

## FASE 4 — IoT Integration ⏳ Pending

### Sprint 15 — Backend IoT Endpoint (verify)
### Sprint 16 — Flutter IoT + ESP32 Guidance

---

## FASE 5 — Deploy ⏳ Pending

### Sprint 17 — Deploy BizNet GIO

---

## 📌 Aturan

1. Satu sprint per sesi — jangan loncat
2. Test setiap endpoint sebelum lanjut
3. Selalu attach `CONTEXT.md` di awal sesi baru
4. Refer ke `NAMING.md` untuk nama file/class baru
5. Refer ke `API_CONTRACT.md` untuk format request/response
6. Refer ke `FLUTTER_STATE.md` saat membuat provider baru
