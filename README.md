# Asisten Akademik

Aplikasi web berbasis **LLM & RAG** yang membantu mahasiswa:

- **Memahami materi kuliah**: tanya-jawab berdasarkan dokumen yang diunggah, lengkap dengan sumber halaman.
- **Merencanakan tugas**: ekstraksi soal tugas otomatis, rekomendasi prioritas, dan rencana belajar mingguan.

Repo ini adalah aplikasi web utama (**Laravel 12**). Layanan AI (ingest dokumen, retrieval, LLM, retrain) dibangun terpisah dengan **Python FastAPI**. Sebelum layanan itu siap, aplikasi memakai driver AI palsu (`fake`).

## Teknologi

Laravel 12 · PHP 8.2+ · MySQL · Laravel Breeze (Blade) · Tailwind CSS · Alpine.js · Lucide Icons · Chart.js (CDN, dashboard admin)

## Persyaratan

- PHP 8.2+ dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`
- Composer 2
- Node.js 18+ dan npm
- MySQL 8 / MariaDB 10.6+

## Instalasi

```bash
# 1. Dependensi
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Database: buat database kosong terlebih dahulu, misalnya
#    CREATE DATABASE asisten_akademik CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
#    lalu sesuaikan DB_* di .env
php artisan migrate --seed

# 4. Jalankan (tiga proses)
php artisan serve        # http://localhost:8000
php artisan queue:work   # memproses dokumen & sinkronisasi training
npm run dev              # Vite (hot reload)
```

Alternatif satu perintah: `composer run dev` (menjalankan server, queue, log, dan Vite sekaligus).

Untuk produksi: `npm run build`, lalu jalankan `queue:work` dengan supervisor.

## Akun demo

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Mahasiswa | `gita` | `gita123` |

Seeder juga membuat 4 mata kuliah, 6 dokumen, 6 tugas beserta subtugas, rencana belajar minggu ini, 2 sesi chat, notifikasi, 5 mahasiswa tambahan, 2 versi model, dan 3 contoh training job untuk akun demo.

> Dokumen hasil seeder tidak memiliki file PDF asli, jadi pratinjau dan unduhan menampilkan pesan "file tidak ditemukan".

## Fitur

**Mahasiswa**: Dashboard · Onboarding 3 langkah · Mata Kuliah · Dokumen · Asisten Belajar (chat RAG) · Tugas (daftar, tambah/edit dengan ekstraksi AI, detail + materi terkait + chat tugas) · Rekomendasi Prioritas · Rencana Belajar (kalender mingguan) · Pengaturan · Notifikasi

**Admin**: Dashboard (statistik, status layanan AI, grafik unggahan) · Daftar & detail mahasiswa (aktif/nonaktif) · Retrain Model (reindex/fine-tune, polling progres, batalkan, aktifkan versi) · Pengaturan AI (konfigurasi, tes koneksi, daftar endpoint)

> Tahap ini fokus pada tampilan. Sebagian aksi tulis (CRUD MK/tugas/dokumen, kirim chat, rencana belajar, pengaturan) masih berupa kerangka dan menampilkan pesan "Fitur akan segera tersedia." Lihat `CLAUDE.md` untuk daftar lengkapnya.

## Layanan AI & mengganti driver

Semua pemanggilan AI lewat `App\Services\AI\Contracts\AiServiceInterface`:

| Driver | Implementasi | Kegunaan |
|---|---|---|
| `fake` (default) | `FakeAiService` | Data dummy, tanpa server AI |
| `fastapi` | `FastApiAiService` | HTTP ke layanan Python FastAPI |

Saat layanan FastAPI sudah berjalan, ubah `.env`:

```dotenv
AI_DRIVER=fastapi
AI_BASE_URL=http://localhost:8001
AI_API_KEY=token-rahasia-bersama
AI_TIMEOUT=60
```

lalu:

```bash
php artisan config:clear
php artisan queue:restart
```

Cek koneksi di **Admin → Pengaturan AI → Tes Koneksi**.

Kontrak endpoint untuk tim FastAPI (method, path, header, contoh request/response, kode error) ada di [`docs/api-contract.md`](docs/api-contract.md).

## Struktur singkat

```
app/Enums                  enum status & helper warna
app/Http/Controllers       Auth/, Mahasiswa/, Admin/
app/Services/AI            interface, FakeAiService, FastApiAiService, DTOs
app/Services/Planning      PriorityScoringService, StudyPlanScheduler
app/Jobs                   ProcessDocumentJob, StartTrainingJob, SyncTrainingStatusJob
config/ai.php              konfigurasi & daftar endpoint AI
resources/views            layouts, components/ui, mahasiswa/, admin/
docs/api-contract.md       kontrak API FastAPI
```

Panduan arsitektur & konvensi lengkap: [`CLAUDE.md`](CLAUDE.md).
