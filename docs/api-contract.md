# Kontrak API — Layanan AI (FastAPI)

Dokumen ini adalah kontrak antara aplikasi web **Laravel** (klien) dan layanan **Python FastAPI** (server AI).
Implementasi klien: `app/Services/AI/FastApiAiService.php`. Daftar endpoint: `config/ai.php`.

## Ketentuan umum

| Hal | Ketentuan |
|---|---|
| Base URL | `AI_BASE_URL` (default `http://localhost:8001`) |
| Autentikasi | Header `Authorization: Bearer <AI_API_KEY>` di setiap request (kecuali `GET /health` boleh tanpa token) |
| Format | `Content-Type: application/json`, `Accept: application/json` (kecuali ingest: `multipart/form-data`) |
| Header tambahan | `X-Client: laravel-asisten-akademik` |
| Waktu | ISO-8601 dengan zona waktu, mis. `2026-12-04T23:59:00+07:00` |
| Timeout klien | `AI_TIMEOUT` detik (default 60). `GET /health` memakai timeout 5 detik |
| Retry klien | 2× percobaan ulang untuk error koneksi dan HTTP 5xx (jeda 300 ms) |
| ID | `user_id`, `course_id`, `document_id`, `task_id` adalah ID integer dari database Laravel |

### Format error

Semua error **wajib** memakai HTTP status yang sesuai dan body berikut:

```json
{
  "error": {
    "code": "document_not_found",
    "message": "Dokumen 42 tidak ditemukan di vector DB."
  }
}
```

Format bawaan FastAPI `{"detail": "..."}` juga diterima: klien membaca `error.message`, lalu `detail`, lalu `message`.

| Status | Arti | Contoh `code` |
|---|---|---|
| 400 | Request tidak valid secara logika | `bad_request` |
| 401 | Token tidak ada / salah | `unauthorized` |
| 404 | Resource tidak ditemukan | `document_not_found`, `job_not_found`, `model_not_found` |
| 409 | Konflik, mis. sudah ada job training yang berjalan | `training_in_progress` |
| 422 | Validasi body gagal | `validation_error` |
| 429 | Rate limit | `rate_limited` |
| 500/503 | Error internal / layanan belum siap | `internal_error`, `llm_unavailable` |

Di Laravel, semua error di atas dibungkus menjadi `App\Services\AI\Exceptions\AiServiceException`.

---

## 1. Health — `GET /health`

Cek status layanan. Dipakai di Dashboard Admin dan tombol "Tes Koneksi".

**Response 200**
```json
{
  "status": "ok",
  "version": "0.3.1",
  "active_model": "v1.1.0",
  "message": "Semua komponen normal.",
  "components": { "vector_db": "ok", "llm": "ok", "embedding": "ok" }
}
```
`status` selain `"ok"` (mis. `"degraded"`) dianggap **offline** oleh Laravel. Latensi diukur di sisi klien.

---

## 2. Ingest dokumen — `POST /documents/ingest`

Parse PDF → chunk → embed → simpan ke vector DB. Dipanggil oleh `ProcessDocumentJob` (queue).

**Request** — `multipart/form-data`

| Field | Tipe | Keterangan |
|---|---|---|
| `file` | file (PDF) | Maks. 10 MB |
| `document_id` | int | ID dokumen di Laravel (dipakai sebagai kunci di vector DB) |
| `user_id` | int | Pemilik dokumen, wajib disimpan sebagai metadata untuk filter retrieval |
| `course_id` | int \| string kosong | Mata kuliah (boleh kosong) |
| `type` | `materi` \| `tugas` | Jenis dokumen |
| `title` | string | Judul dokumen |

**Response 200**
```json
{
  "document_id": 12,
  "status": "ready",
  "pages": 42,
  "chunks": 188,
  "message": "Dokumen berhasil diindeks."
}
```
`status`: `ready` (siap), `processing` (diproses async; Laravel menandai *diproses*), `failed` (+ `message` alasan).
Mengirim ulang `document_id` yang sama **harus menimpa** chunk lama (idempoten).

**Error**: `422` file bukan PDF / rusak, `413` file terlalu besar.

---

## 3. Hapus dokumen — `DELETE /documents/{id}`

Hapus seluruh chunk milik `document_id` dari vector DB.

**Response 200**
```json
{ "document_id": 12, "deleted": true, "chunks_deleted": 188 }
```
**Error**: `404 document_not_found`. Laravel menganggap 404 sebagai gagal; sebaiknya kembalikan 200 dengan `deleted: false` jika dokumen memang tidak pernah diindeks.

---

## 4. Chat RAG — `POST /chat`

**Request**
```json
{
  "question": "Apa perbedaan 2NF dan 3NF?",
  "user_id": 2,
  "course_id": 1,
  "task_id": null,
  "history": [
    { "role": "user", "content": "Jelaskan normalisasi." },
    { "role": "assistant", "content": "Normalisasi adalah ..." }
  ]
}
```
- Retrieval **wajib** difilter `user_id` (mahasiswa hanya boleh melihat dokumennya sendiri).
- `course_id` opsional → filter tambahan.
- `task_id` terisi → chat khusus tugas; prioritaskan dokumen soal tugas tersebut + materi MK-nya.
- `history` maks. ~10 pesan terakhir, urut kronologis.

**Response 200**
```json
{
  "answer": "Perbedaannya ada pada jenis ketergantungan...\n\n• **2NF** ...",
  "sources": [
    { "document_id": 3, "title": "Modul 3 — Normalisasi Basis Data", "page": 12, "snippet": "Bentuk normal kedua..." },
    { "document_id": 3, "title": "Modul 3 — Normalisasi Basis Data", "page": 15, "snippet": "..." }
  ],
  "model_version": "v1.1.0",
  "latency_ms": 1840
}
```
`answer` boleh memakai Markdown sederhana (`**tebal**`, `*miring*`, daftar). `sources` boleh kosong jika tidak ada konteks relevan.

---

## 5. Ekstraksi tugas — `POST /tasks/extract`

Ekstrak informasi tugas dari dokumen bertipe `tugas` yang sudah di-ingest.

**Request**
```json
{ "document_id": 5, "user_id": 2 }
```

**Response 200** (field yang tidak ditemukan diisi `null` / array kosong)
```json
{
  "title": "Tugas Besar Basis Data",
  "description": "Rancang basis data sistem perpustakaan ...",
  "deadline": "2026-12-04T23:59:00+07:00",
  "deliverables": ["Diagram ERD (PDF)", "Dokumen normalisasi"],
  "criteria": ["Kelengkapan entitas (30%)", "Ketepatan normalisasi (40%)"],
  "weight": 25,
  "estimated_hours": 8,
  "subtasks": [
    { "title": "Identifikasi entitas", "estimated_hours": 1.5 },
    { "title": "Gambar ERD", "estimated_hours": 2 }
  ],
  "confidence": 0.87
}
```
**Error**: `404 document_not_found`, `409 document_not_ready` (dokumen belum selesai di-ingest).

---

## 6. Materi terkait — `POST /tasks/related-materials`

**Request**
```json
{
  "user_id": 2,
  "query": "Perancangan ERD & Normalisasi Sistem Perpustakaan. Rancang ERD ...",
  "course_id": 1,
  "limit": 5
}
```
**Response 200**
```json
{
  "items": [
    { "document_id": 3, "title": "Modul 3 — Normalisasi Basis Data", "page": 12, "snippet": "...", "score": 0.91 },
    { "document_id": 3, "title": "Modul 3 — Normalisasi Basis Data", "page": 20, "snippet": "...", "score": 0.84 }
  ]
}
```
Hanya dokumen `type = materi` milik `user_id`, urut `score` menurun (0–1).

---

## 7. Penjelasan prioritas — `POST /priority/explain`

Skor dihitung di Laravel (`PriorityScoringService`: 50% deadline + 30% bobot + 20% beban). FastAPI hanya membuat **alasan bahasa alami**.

**Request**
```json
{
  "tasks": [
    {
      "task_id": 7,
      "title": "Laporan Implementasi Algoritma A*",
      "course": "Kecerdasan Buatan",
      "deadline": "2026-11-28T23:59:00+07:00",
      "days_left": 1,
      "weight": 15,
      "remaining_hours": 4,
      "score": 78.0
    }
  ]
}
```
**Response 200**
```json
{
  "summary": "Fokuskan hari ini pada tugas Kecerdasan Buatan karena deadline besok.",
  "items": [
    { "task_id": 7, "reason": "Deadline besok dan belum dimulai. Estimasi 4 jam masih bisa diselesaikan jika mulai hari ini." }
  ]
}
```
Setiap `reason` 1–2 kalimat berbahasa Indonesia.

---

## 8. Mulai training — `POST /training/start`

**Request**
```json
{
  "type": "reindex",
  "parameters": {
    "scope": "courses",
    "course_ids": [1, 3],
    "document_ids": [3, 4, 9],
    "embedding_model": "intfloat/multilingual-e5-base",
    "chunk_size": 1000,
    "chunk_overlap": 200,
    "notes": "Reindex setelah upload materi baru."
  }
}
```
- `type`: `reindex` (bangun ulang indeks vektor) | `finetune` (latih ulang LLM)
- `scope`: `all` (semua dokumen berstatus siap) | `courses` (hanya `course_ids`)
- `document_ids`: daftar dokumen berstatus siap sesuai cakupan, dikirim Laravel sebagai referensi.

**Response 202**
```json
{
  "job_id": "trn_01JD8X3K9P",
  "status": "queued",
  "progress": 0,
  "message": "Job masuk antrean.",
  "started_at": null
}
```
**Error**: `409 training_in_progress` jika masih ada job berjalan.

---

## 9. Status training — `GET /training/{job_id}`

**Response 200**
```json
{
  "job_id": "trn_01JD8X3K9P",
  "type": "reindex",
  "status": "running",
  "progress": 45,
  "message": "Membuat embedding chunk 1.940 dari 4.300…",
  "model_version": null,
  "llm_model": null,
  "started_at": "2026-11-27T20:00:03+07:00",
  "finished_at": null
}
```
| `status` FastAPI | Status di Laravel |
|---|---|
| `queued` | antre |
| `running` | berjalan |
| `succeeded` | berhasil |
| `failed` | gagal (`message` = alasan) |
| `cancelled` | dibatalkan |

Saat `succeeded`, **wajib** mengisi `model_version` (mis. `"v1.2.0"`). Laravel mencatatnya di tabel `ai_model_versions` (belum aktif). `llm_model` diisi jika job fine-tune menghasilkan model baru.

Laravel melakukan polling endpoint ini tiap 5 detik selama halaman admin terbuka, dan tiap 15 detik dari queue worker.

**Error**: `404 job_not_found`.

---

## 10. Batalkan training — `POST /training/{job_id}/cancel`

**Request**: body kosong `{}`.

**Response 200**: format sama dengan status training, `status: "cancelled"`.

**Error**: `404 job_not_found`, `409 job_already_finished`.

---

## 11. Daftar model — `GET /models`

**Response 200**
```json
{
  "items": [
    {
      "version": "v1.1.0",
      "embedding_model": "intfloat/multilingual-e5-base",
      "llm_model": "llama-3.1-8b-instruct",
      "is_active": true,
      "notes": "Reindex chunk 1000/200",
      "created_at": "2026-11-21T20:07:32+07:00"
    }
  ]
}
```

---

## 12. Aktifkan model — `POST /models/{version}/activate`

**Request**: body kosong `{}`.

**Response 200**
```json
{
  "version": "v1.2.0",
  "embedding_model": "intfloat/multilingual-e5-base",
  "llm_model": "llama-3.1-8b-instruct",
  "is_active": true,
  "notes": null,
  "created_at": "2026-11-27T20:12:10+07:00"
}
```
Setelah aktivasi, semua request `/chat`, `/tasks/*`, dan `/priority/explain` memakai versi ini. Hanya satu versi yang aktif.

**Error**: `404 model_not_found`, `409 training_in_progress`.
