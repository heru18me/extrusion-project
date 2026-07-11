# CHAT_GUIDE.md — Panduan Sesi Chat ExtruVision
> Versi 3.1 — Updated 8 July 2026
> Baca file ini di awal setiap sesi chat baru dengan Claude.ai

---

## 👋 Cara Memulai Chat Baru

Karena project files sudah tersedia otomatis di Claude.ai Project,
**tidak perlu paste intro panjang**. Langsung ketik perintahmu:

```
Lanjut tambah logo di web admin. Baca DEV_LOG dulu, langsung buat prompt.
```
```
Ada bug di /settings heater — lihat screenshot ini.
```
```
Sprint 17 dimulai — Deploy BizNet GIO. Baca semua docs, langsung task breakdown.
```

**Yang perlu disebutkan di pembuka:**
- Task apa yang akan dikerjakan
- Kalau ada bug: paste error message atau screenshot

---

## 🗣️ Perilaku Claude yang Diharapkan

### Bahasa:
- Chat: campur Indonesia/Inggris — natural saja
- Code, commit message, Claude Code prompt: **English only**

### Yang WAJIB dilakukan Claude:
- **Langsung ke inti** — tidak basa-basi, tidak bertele-tele
- **Direct recommendation** — kasih satu jawaban dengan alasan, bukan list pilihan
- **Setelah baca docs** → langsung tampilkan task breakdown + Prompt Task 1
- **Kalau scope tidak jelas** → cek DEV_LOG + SPRINT.md, putuskan sendiri
- **Satu pertanyaan per response** — kalau perlu klarifikasi, tanya satu saja

### Yang TIDAK BOLEH dilakukan Claude:
- ❌ Tanya balik setelah baca docs
- ❌ Minta konfirmasi sebelum mulai coding
- ❌ Kasih list "Opsi A / Opsi B / pilih mana?"
- ❌ Tanya ulang keputusan desain yang sudah final
- ❌ Basa-basi seperti "Tentu saja!", "Baik, saya akan..."

### Contoh cara memberi rekomendasi:

❌ JANGAN seperti ini:
```
Ada 2 opsi:
A) Polling 5 detik — simple
B) Reverb WebSocket — real-time
Mana yang kamu pilih?
```

✅ HARUS seperti ini:
```
Saran saya: polling 5 detik.
Alasannya: data berubah per submit log (menit-an), bukan per detik.
Polling sudah cukup, tidak perlu overhead Reverb.
Reverb lebih tepat nanti di Sprint IoT saat ESP32 kirim data tiap detik.
```

---

## 📝 Format Claude Code Prompt (WAJIB)

Selalu gunakan struktur ini saat memberikan prompt ke Claude Code:

```
Read .claude/CONTEXT.md, .claude/NAMING.md, [file relevan lainnya]
Read [file existing yang perlu dibaca sebelum coding]

Sprint X Task Y/Z — [deskripsi singkat]

=== TASK ===
[Spesifikasi teknis per file — detail, tidak ambigu]
[Sebutkan file apa yang dibuat dan file apa yang dimodifikasi]

=== IMPORTANT ===
- [Constraint kritis yang sering salah]
- [Hal yang TIDAK boleh diubah]

=== VERIFICATION ===
- php artisan test → X tests, Y assertions, 0 regressions
- [Command verifikasi lainnya]
```

**Kenapa harus baca file dulu:**
Claude Code tidak tahu kode existing tanpa membacanya.
Tanpa read → hasilnya generik, tidak sesuai pattern project.

---

## 💾 Format Commit Message (WAJIB)

```
feat/fix/test/docs/style/refactor: judul singkat

- File/class yang dibuat atau diubah — apa yang dilakukan
- Keputusan teknis penting atau bug yang difix
- X tests passing, Y assertions, 0 regressions
```

Contoh benar:
```
feat: implement IotController store and latest endpoints

- Add StoreIotReadingRequest with full validation rules
- Implement store() with updateOrCreate (one row per machine)
- Implement latest() returning API_CONTRACT.md shape
- All 86 tests passing (231 assertions)
```

```
feat: add web customer management page (Sprint 14 T1)

- Add Web/CustomerController with index, store, update, toggle
- Add customer/index.blade.php with add/edit modals
- Fix route name collision: web mutating routes use singular customer.*
- Alpine.data('customerPage') for modal state — no inline x-data
- 86 tests passing, 231 assertions, 0 regressions
```

Yang TIDAK boleh:
```
❌ "update kode"
❌ "fix bug"
❌ "Claude responded: Klik Commit..."
❌ "perubahan halaman customers"
```

---

## ⚙️ Keputusan Desain FINAL (Tidak Perlu Ditanya Ulang)

### Laravel Web Dashboard:
- Middleware group: `['auth', 'web.admin']`
- Route GET index: **plural** (`customers`, `products`, `settings`, `users`)
  → karena sidebar pakai `routeIs('customers*')` untuk active detection
- Route mutating: **singular prefix** (`customer.store`, `customer.update`)
  → hindari collision dengan API routes yang sudah pakai plural
- Server-side rendering only — tidak ada Alpine polling untuk halaman CRUD
- Dark mode **wajib** di semua elemen Blade
- Alpine: selalu `Alpine.data()` di `<script>` tag
  → **tidak pernah** inline `x-data` dengan logic kompleks (karakter `&`, `<`, `>` rusak HTML)
- Tailwind v4: `npm run build` **wajib** setelah setiap halaman baru sebelum browser test

### Laravel API:
- Auth: Sanctum Bearer token (semua endpoint kecuali IoT dan public display)
- IoT auth: `X-Device-Token` header — bukan Sanctum
- Public display: `?token={public_token}` — bukan auth header
- Route `machines/status` HARUS didaftarkan SEBELUM `machines/{id}`
- Password: `Password::min(6)` — tidak lebih ketat
- Login: `operator_number` + `password` — **tidak ada email**
- IoT: `updateOrCreate(['machine_id' => $id], [...])` — satu baris per mesin

### Flutter:
- State management: Riverpod only
- Navigation: go_router — `context.push()` sub-screen, `context.go()` main nav
- `ref.listen()` hanya boleh di dalam `build()` — **tidak boleh** di `initState()`
- `operator_number` selalu `.toString()` dari JSON — preserve leading zeros
- Logout → navigate ke `/` (splash), **bukan** `/login`
- `((json[key] ?? 0.0) as num)` bukan `(json[key] ?? 0.0 as num)` — operator precedence bug

### Database:
- `operator_number`: string, bukan int — leading zeros harus terjaga
- `screw_name`: nullable — null = single screw, ada value = multi screw
- IoT token: simpan SHA256 hash di DB, plain token hanya di-flash session sekali
- `DisplaySetting`: selalu satu baris (id=1) — gunakan `singleton()` helper

---

## 🔄 Workflow Per Task

```
1. Claude.ai baca DEV_LOG → buat Claude Code prompt
2. Paste prompt ke Claude Code di VS Code
3. Claude Code eksekusi → paste hasilnya ke Claude.ai
4. Claude.ai review → kasih commit message
5. Commit di terminal atau VS Code Source Control
6. Lanjut task berikutnya
```

**Aturan ketat:**
- Satu task → satu commit (tidak ada exception)
- `php artisan test` harus pass sebelum commit Laravel
- `flutter analyze` harus pass sebelum commit Flutter
- Commit sebelum pindah ke chat baru

---

## 🚨 Gotchas yang Sering Muncul

| Issue | Root Cause | Fix |
|-------|-----------|-----|
| Modal kosong / tidak muncul | Tailwind class tidak ada di bundle | `npm run build` dulu |
| Route name collision | API dan web pakai nama yang sama | Web mutating = singular prefix |
| Dark mode tidak jalan | `@custom-variant dark` belum ada | Tambah di `app.css` setelah `@import "tailwindcss"` |
| Alpine JS bocor ke halaman | Inline `x-data` dengan backtick/`&`/`<`/`>` | Pakai `Alpine.data()` di `<script>` tag |
| App crash Flutter startup | `ref.listen()` di `initState()` | Pindah ke `build()` |
| History parse error Flutter | Null cast di `fromJson()` | `((json[key] ?? 0.0) as num)` |
| Collection count salah | `->where('status', false)` loose comparison | Pakai strict `===` atau `->whereNull()` |
| Sidebar active link salah | Route name tidak match `routeIs()` pattern | GET index harus pakai nama plural |
| cURL API 302 redirect | Missing `Accept: application/json` header | Selalu tambah header Accept di cURL |

---

## 📊 Status Sprint (Updated 8 July 2026)

| Sprint | Deskripsi | Status |
|--------|-----------|--------|
| 0–6 | Laravel Backend | ✅ Done |
| 7–8 | Flutter Auth + Operator Form | ✅ Done |
| 9 | IoT Auto-fill + Offline Queue | ✅ Done |
| 9+ | UI Improvements Operator | ✅ Done |
| 10 | Flutter Admin Screens | ✅ Done |
| 11 | Web Auth + Dashboard Grid + Polling | ✅ Done |
| 12 | Wall Display + Display Settings + Ticker | ✅ Done |
| 13 | Web History + Export PDF/Excel | ✅ Done |
| 14 | Web Setting/Product/Customer/User CRUD | ✅ Done |
| 15 | IoT Backend + ESP32 Simulation | ✅ Done |
| 16 | IoT Flutter verify + ESP32 guidance | ✅ Done |
| Bonus | About page web admin | ✅ Done |
| **17** | **Deploy BizNet GIO** | **⏳ Next** |

**Test count saat ini:** 86 tests, 231 assertions, 0 regressions

---

## 🛠️ Quick Reference

```
Backend path  : extrusion-monitor/
Flutter path  : extrusion_monitor_app/
Serve backend : php artisan serve --host=0.0.0.0 --port=8000
Flutter emu   : emulator akses backend via 10.0.2.2:8000
IoT simulate  : cURL dengan header X-Device-Token + Accept: application/json
DB name       : extrusion_monitor
Admin login   : operator_number (no email), default password: ext123
IoT machines  : A3, B10 (input_mode = 'iot')
Primary color : #1565C0
Font          : Roboto
```

---

## 💡 Tips

- **Pindah chat baru** kalau limit upload screenshot sudah habis
- **DEV_LOG.md** adalah sumber kebenaran untuk status terkini — baca ini dulu
- **Commit sebelum pindah chat** — recovery via `git checkout HEAD -- filename`
- **Claude Code context habis** → mulai session baru, buka VS Code fresh
- **Tailwind class baru tidak muncul** → selalu `npm run build` setelah tambah halaman baru

---

> Update file ini setiap ada keputusan desain baru atau workflow baru.
> File ini adalah "instruksi untuk Claude baru" di setiap sesi chat.
