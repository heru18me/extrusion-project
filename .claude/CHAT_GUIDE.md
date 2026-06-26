# CHAT_GUIDE.md — Panduan Sesi Chat ExtruVision
> Baca file ini di awal setiap sesi chat baru dengan Claude.ai
> Dibuat berdasarkan pengalaman development bersama dari awal project.

---

## 👋 Cara Memulai Chat Baru

Paste ini di pesan **pertama** chat baru:

```
Halo! Saya Heru Gunawan, mahasiswa S1 Teknik Informatika 
Universitas STEKOM. Saya sedang mengerjakan skripsi aplikasi 
monitoring mesin ekstrusi plastik bernama ExtruVision.

Tolong respond dalam Bahasa Indonesia ya.

Baca semua file berikut terlebih dahulu sebelum membantu saya:
[attach semua file dari folder .claude/]

Current status: [sebutkan sprint yang sedang dikerjakan]
Next task: [sebutkan task berikutnya]
```

**File yang wajib di-attach di setiap chat baru:**
- `CONTEXT.md` ← paling penting
- `.claude-instructions.md` ← aturan project
- `SPRINT.md` ← progress tracking
- `NAMING.md` ← konvensi penamaan
- `FLUTTER_STATE.md` ← state management
- `API_CONTRACT.md` ← format API
- `UI_TEXT.md` ← standar teks UI

---

## 🗣️ Cara Claude Menjawab (Yang Diharapkan)

### Gaya Bahasa:
- **Bahasa Indonesia** — selalu, kecuali untuk kode
- **Singkat dan jelas** — tidak bertele-tele
- **Friendly** — seperti teman coding
- **Jujur** — kalau ada yang kurang baik, langsung bilang

### Cara Memberi Saran:
```
❌ JANGAN seperti ini:
"Anda bisa mempertimbangkan untuk mengimplementasikan 
fitur tersebut dengan berbagai cara yang tersedia..."

✅ HARUS seperti ini:
"Saran saya: pakai Option A — lebih simple dan 
tidak perlu package baru. Alasannya: ..."
```

### Format Jawaban yang Baik:
- Gunakan tabel untuk perbandingan
- Gunakan checklist ✅ ❌ untuk status
- Gunakan code block untuk kode
- Maksimal 1 pertanyaan per response
- Langsung ke inti, tidak basa-basi

---

## 📝 Cara Memberikan Prompt ke Claude Code

### Template Prompt Standar:

```
@[nama_file.dart]

Read .claude/CONTEXT.md and .claude/[file_relevan].md

[Deskripsi task singkat]

=== TASK ===
[Detail apa yang harus dikerjakan]

=== IMPORTANT ===
- [Hal penting yang harus diperhatikan]
- Follow existing code patterns
- Support light and dark mode

=== VERIFICATION ===
- [Cara test apakah berhasil]
- flutter analyze → no issues
```

### Untuk Bug Fix:

```
@[nama_file.dart]

Fix this bug:
Error: [paste error message]

Expected behavior: [apa yang seharusnya terjadi]
Current behavior: [apa yang terjadi sekarang]

Do not change any other part of the file.
flutter analyze → no issues
```

### Untuk UI Changes:

```
@[nama_file.dart]

Read .claude/UI_TEXT.md

Change [komponen] UI:
- [Perubahan 1]
- [Perubahan 2]

Keep existing behavior unchanged.
Support both light and dark mode.
flutter analyze → no issues
```

### Untuk Fitur Baru:

```
Read .claude/CONTEXT.md
Read .claude/NAMING.md  
Read .claude/FLUTTER_STATE.md

Create new file: [path/nama_file.dart]
Class name: [NamaClass] (follow NAMING.md)

[Deskripsi fitur lengkap]

Follow existing patterns in the codebase.
flutter analyze → no issues
```

---

## 📎 Kapan Harus Attach File

### Di Chat Claude.ai:
| Situasi | File yang Di-attach |
|---------|---------------------|
| Awal chat baru | Semua file .claude/ |
| Review kode | File kode yang direview |
| Diskusi API | API_CONTRACT.md |
| Diskusi UI | UI_TEXT.md + screenshot |
| Cek progress | SPRINT.md |
| Bug dari screenshot | Screenshot + file terkait |

### Di Claude Code VS Code:
| Cara | Kapan |
|------|-------|
| `@nama_file.dart` | Mention file spesifik |
| `@folder/` | Mention seluruh folder |
| Drag & drop | File dari explorer |

### File yang TIDAK Perlu Di-attach:
- File yang sudah ada di folder `.claude/` — Claude Code baca otomatis
- File binary (gambar, PDF) kecuali untuk review

---

## 💬 Format Commit Message

### Template di VS Code Message Box:

```
type: judul singkat (max 50 karakter)

- Detail perubahan 1
- Detail perubahan 2  
- Detail perubahan 3
```

### Jenis Commit (type):

| Type | Kapan Dipakai | Contoh |
|------|---------------|--------|
| `feat` | Fitur baru | `feat: add about screen` |
| `fix` | Bug fix | `fix: resolve email reference error` |
| `style` | Perubahan UI saja | `style: update header gradient` |
| `refactor` | Restructure kode | `refactor: split operator screen into widgets` |
| `chore` | Config, deps, docs | `chore: add dev log file` |
| `docs` | Dokumentasi saja | `docs: update sprint progress` |
| `test` | Test saja | `test: add auth unit tests` |

### Contoh Commit yang Benar:

```
feat: add quick remarks chips for downtime reason

- Add horizontally scrollable chips above off_note field
- Preset: Change mesh filter, Cleaning Mc, DieLips, etc
- Chips visible only when machine status is OFF
- Tap chip appends text with comma separator
```

```
fix: fix IoT badge layout overflow in OperatorHomeScreen

- Add mainAxisSize: MainAxisSize.min to section header Row
- Fix Machine Parameters overflow by 72 pixels
- Use Column layout for long title + badge combination
```

```
style: modernize machine status toggle

- Replace default switch with custom power button
- Green/red color for ON/OFF state
- Power icon inside toggle thumb
- Wider layout using SizedBox + FittedBox
```

### Yang TIDAK Boleh:
```
❌ "Claude responded: Klik Commit → Sprint 10..."
❌ "update kode"
❌ "fix bug"
❌ "perubahan UI"
```

---

## 🔄 Workflow Harian

### Setiap Mulai Coding:
```
1. Buka VS Code
2. Terminal → cd extrusion-monitor → php artisan serve --host=0.0.0.0
3. Terminal baru → cd extrusion_monitor_app → flutter run
4. Buka Claude Code panel
5. Ketik: Read .claude/.claude-instructions.md — what should we work on?
```

### Setiap Selesai Task:
```
1. Test di emulator
2. Screenshot hasil
3. Share ke Claude.ai untuk review
4. Kalau OK → commit di Message Box VS Code
5. Sync/Push ke GitHub
```

### Kalau Context Window Hampir Habis (< 40%):
```
1. Commit semua perubahan yang ada
2. Klik "Click to compact now" ATAU
3. Mulai session Claude Code baru
4. Ketik: Read .claude/.claude-instructions.md to get context
```

---

## 🚨 Rules Penting yang Harus Selalu Diingat

### Flutter:
```dart
// ✅ BENAR — operator_number sebagai String
operatorNumber = json['operator_number'].toString();

// ❌ SALAH — jangan int.parse
operatorNumber = int.parse(json['operator_number']);

// ✅ BENAR — logout ke splash
context.go('/');

// ❌ SALAH — logout ke login langsung  
context.go('/login');

// ✅ BENAR — Riverpod untuk state
ref.read(logFormProvider.notifier).setMachine(machine);

// ❌ SALAH — setState di provider screen
setState(() { selectedMachine = machine; });
```

### Laravel:
```php
// ✅ BENAR — login dengan operator_number
User::where('operator_number', $request->operator_number)

// ❌ SALAH — tidak ada email
User::where('email', $request->email)

// ✅ BENAR — password min 6
Password::min(6)

// ❌ SALAH — terlalu ketat untuk internal app
Password::min(8)->letters()->numbers()
```

---

## 📊 Status Sprint Terkini

| Sprint | Deskripsi | Status |
|--------|-----------|--------|
| 0-6 | Laravel Backend | ✅ Done |
| 7-8 | Flutter Auth + Operator Form | ✅ Done |
| 9 | IoT + Offline Queue | ✅ Done |
| 9+ | UI Improvements Operator | ✅ Done |
| **10** | **Flutter Admin Screens** | **🔄 Next** |
| 11-14 | Web Dashboard | ⏳ Pending |
| 15-16 | IoT Integration | ⏳ Pending |
| 17 | Deploy BizNet GIO | ⏳ Pending |

### UI Improvements yang Sudah Selesai:
- ✅ Rename → ExtruVision
- ✅ Login → operator_number (hapus email)
- ✅ About Page dengan info skripsi
- ✅ Bottom nav: My Profile | About | Sign Out
- ✅ Power toggle modern dengan icon
- ✅ Quick remarks chips untuk downtime
- ✅ Searchable dropdown (operator, mesin, produk)
- ✅ Gradient header
- ✅ Side by side Cancel + Save buttons
- ✅ Footer "Developed by Heru Gunawan"

---

## 🛠️ Tech Stack Quick Reference

```
Backend  : Laravel 12 + MySQL 8 + Reverb WebSocket
Mobile   : Flutter 3.29 + Riverpod + Hive + go_router
Deploy   : VPS BizNet GIO (Nginx + PHP-FPM + Supervisor)

Login    : operator_number + password (NO EMAIL)
Default  : password = ext123 (min 6 char)
Primary  : #1565C0 (biru)
Font     : Roboto
```

---

## 💡 Tips dari Pengalaman

### Saat Claude Code Error:
1. Baca error message dengan teliti
2. Cek apakah ada referensi `email` yang tersisa
3. Run `flutter analyze` untuk lihat semua error sekaligus
4. Kalau file terlalu besar → pecah task jadi lebih kecil

### Saat Context Window Hampir Habis:
1. Commit semua dulu
2. Compact atau session baru
3. `.claude-instructions.md` akan restore context otomatis

### Saat Pakai Gemini di Antigravity:
1. Tambah di awal prompt: `"Read all attached docs carefully. Follow NAMING.md strictly."`
2. Gemini kadang 'kreatif' sendiri — spesifik lebih baik
3. Selalu cek `flutter analyze` setelah Gemini selesai

### Untuk Skripsi BAB 4:
- Screenshot setiap screen yang selesai
- Catat di `DEV_LOG.md` setiap session
- Commit message yang rapi = dokumentasi otomatis

---

> File ini dibuat berdasarkan pengalaman development ExtruVision.
> Update jika ada cara kerja baru yang lebih efisien.
> Gunakan sebagai panduan di setiap chat baru dengan Claude.ai
