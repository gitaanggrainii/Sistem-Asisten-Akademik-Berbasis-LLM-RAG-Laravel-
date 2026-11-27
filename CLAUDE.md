# CLAUDE.md — Asisten Akademik (Laravel)

Aplikasi web yang membantu mahasiswa **memahami materi kuliah** (tanya-jawab RAG dari dokumen) dan **merencanakan tugas** (ekstraksi soal, prioritas, rencana belajar).

## Arsitektur

```
Browser ──► Laravel 12 (project ini) ──HTTP──► Python FastAPI (repo terpisah, belum ada)
            UI Blade, auth, MySQL,              ingest/chunk/embed, vector DB,
            logika penjadwalan & skor           retrieval + LLM, ekstraksi, retrain
```

- Semua pemanggilan AI lewat **`App\Services\AI\Contracts\AiServiceInterface`**.
  - `FakeAiService`: data dummy berbahasa Indonesia + jeda kecil (default saat ini).
  - `FastApiAiService`: HTTP client ke FastAPI (token, timeout, retry 2×, error → `AiServiceException`).
  - Dipilih oleh `AiServiceProvider` berdasarkan `config('ai.driver')` (`AI_DRIVER` di `.env`).
- Kontrak HTTP lengkap: **`docs/api-contract.md`**. Daftar endpoint: `config/ai.php`.
- Proses berat lewat queue (`QUEUE_CONNECTION=database`): `ProcessDocumentJob`, `StartTrainingJob`, `SyncTrainingStatusJob`.

## Struktur folder penting

```
app/
├── Enums/                 UserRole, DocumentType, DocumentStatus, TaskStatus, StudyPlanStatus,
│                          ChatRole, TrainingType, TrainingStatus + pendukung UI:
│                          CourseColor (mapping warna MK → class Tailwind), PriorityLevel, Weekday
├── Http/Controllers/
│   ├── Auth/              login (username), register, logout
│   ├── Mahasiswa/         Dashboard, Onboarding, Course, Document, Assistant, Task, Subtask,
│   │                      Priority, StudyPlan, Setting, Notification
│   └── Admin/             Dashboard, Student, Training, AiSetting
├── Http/Middleware/       EnsureUserHasRole (alias `role`), EnsureOnboarded (alias `onboarded`)
├── Http/Requests/         FormRequest per aksi tulis (Mahasiswa/, Admin/, Auth/)
├── Models/                12 model; relasi, casts enum, accessor (progress_percent, days_left, …)
├── Policies/              Course/Task/Document/ChatSession — pemilik saja (user_id)
├── Services/AI/           Contracts, FakeAiService, FastApiAiService, DTOs/, Exceptions/
├── Services/Planning/     PriorityScoringService (sudah jalan), StudyPlanScheduler (TODO)
├── Jobs/                  ProcessDocumentJob, StartTrainingJob, SyncTrainingStatusJob
└── Providers/             AppServiceProvider (locale Carbon, composer lonceng), AiServiceProvider
config/ai.php              driver, base_url, api_key, timeout, retry, endpoints
docs/api-contract.md       kontrak untuk tim FastAPI
lang/id/, lang/id.json     terjemahan validasi, auth, paginasi
resources/views/
├── layouts/               guest (landing & auth split), app (mahasiswa), admin (sidebar gelap)
├── components/ui/         komponen design system (lihat di bawah)
├── partials/              head, logo, flash-toasts
├── mahasiswa/<halaman>/   satu folder per halaman
└── admin/<halaman>/
```

## Konvensi

### Bahasa
- **Kode** (class, tabel, kolom, variabel, route name): bahasa Inggris.
- **Teks UI**, pesan flash, pesan validasi: bahasa Indonesia.
- Nilai enum yang disimpan di DB memakai istilah domain berbahasa Indonesia (`menunggu`, `belum_mulai`, `antre`, …) — jangan diubah tanpa migrasi data.

### Route
- Mahasiswa: URL tanpa prefix, nama `mahasiswa.*`, middleware `auth, role:mahasiswa` (+ `onboarded`).
- Admin: URL `/admin/*`, nama `admin.*`, middleware `auth, role:admin`.
- Redirect setelah login: `User::homeUrl()`.

### Otorisasi
- Controller memakai `Gate::authorize('view|update|delete', $model)`; FormRequest `authorize()` untuk update.
- Validasi `exists` selalu dibatasi `user_id` milik user yang login.
- Admin **tidak boleh** melihat isi chat mahasiswa.

### Design token (tailwind.config.js)
- `primary` (indigo, utama `primary-600`, hover `primary-700`).
- `ai` (teal) **khusus konten hasil AI** — selalu bungkus dengan `<x-ui.ai-box>`.
- `accent` (amber), status `success | warning | danger | info`, netral `slate`.
- Latar halaman `slate-50`, kartu putih `border-slate-200 rounded-xl shadow-sm`, input/tombol `rounded-lg`, modal `rounded-2xl`.
- Warna MK: pakai `$course->palette` (enum `CourseColor`) → `solid()`, `soft()`, `block()`, `ring()`. Class ditulis utuh di enum; folder `app/Enums` masuk `content` Tailwind.
- Prioritas: `PriorityLevel::fromScore()` → ≥70 Tinggi (merah), 40–69 Sedang (amber), <40 Rendah (hijau).
- Deadline ≤ 2 hari merah (`$task->is_urgent`), lewat deadline → badge "Terlambat" (`$task->is_overdue`).
- Font Plus Jakarta Sans. Ikon: `@svg('lucide-nama', 'h-4 w-4')` atau prop `icon="nama"` di komponen.

### Komponen UI (`resources/views/components/ui`)
`button, input, select, textarea, badge, card, modal, table, empty-state, stat-card, alert, dropdown, dropdown-item, ai-box, source-chip, page-header, course-label, priority-badge, progress, deadline`

- Modal: `$dispatch('open-modal', 'nama')` atau `$dispatch('open-modal', { name: 'nama', ...data })`; tutup `close-modal`.
- Toast: flash `success | info | warning | error` otomatis tampil; dari JS `window.toast('pesan', 'success')`.
- Setiap list kosong wajib memakai `<x-ui.empty-state>`.
- **Jangan** menaruh directive Blade (`@js`, `@svg`, `@if`) di atribut tag komponen `<x-…>` — pakai `{{ Js::from($x) }}` atau pindahkan `x-data` ke elemen HTML biasa.
- Hindari directive yang menempel langsung setelah huruf/angka (`00@endif`), Blade tidak mengenalinya.

### Aturan AiService
- Controller/job **tidak boleh** memanggil HTTP FastAPI langsung; selalu inject `AiServiceInterface`.
- Setiap method mengembalikan **DTO** (`App\Services\AI\DTOs\*`), bukan array mentah.
- Tangkap `AiServiceException` dan tampilkan pesan via flash `error` / alert, bukan halaman error.
- `health()` tidak melempar exception (mengembalikan status offline).
- Endpoint baru: tambah di `config/ai.php` → method di interface → kedua implementasi → `docs/api-contract.md`.

### Data waktu
- Timezone default `Asia/Jakarta`, locale `id` (Carbon `translatedFormat`, `diffForHumans`).
- Kolom `time` disimpan `HH:MM:SS`; tampilkan dengan accessor (`label`, `time_range`).

## Status implementasi
- **Berfungsi penuh**: auth & redirect role, semua halaman baca (data seeder), Retrain Model (start/status polling/cancel/aktifkan versi), Pengaturan AI (tes koneksi), perbarui prioritas, notifikasi (tandai dibaca), toggle aktif mahasiswa, lewati onboarding.
- **Kerangka (`// TODO: implementasi`)**: CRUD MK, dokumen (upload/hapus), chat (kirim pesan), tugas (simpan/ubah/hapus/status/ekstrak), subtugas, rencana belajar (manual/otomatis/selesai/hapus), pengaturan profil/akun/password/slot/notifikasi, simpan data onboarding, `StudyPlanScheduler`.
  Cari dengan: `grep -rn "TODO: implementasi" app`.

## Perintah penting

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed          # buat tabel + data demo (MySQL)
composer run dev                    # server + queue + vite sekaligus
# atau terpisah:
php artisan serve
php artisan queue:work
npm run dev

npm run build                       # build aset produksi
php artisan route:list --except-vendor
php artisan view:cache              # pastikan semua Blade ter-compile
php artisan config:clear            # setelah mengubah AI_DRIVER
```

Akun demo: `admin / admin123`, `gita / gita123`.
