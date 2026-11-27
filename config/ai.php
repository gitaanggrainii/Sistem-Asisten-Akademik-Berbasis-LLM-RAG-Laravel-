<?php

/*
|--------------------------------------------------------------------------
| Layanan AI (Python FastAPI)
|--------------------------------------------------------------------------
|
| Semua pemanggilan AI dari Laravel lewat App\Services\AI\Contracts\AiServiceInterface.
| Driver:
|   - fake    : App\Services\AI\FakeAiService (data dummy, tanpa server)
|   - fastapi : App\Services\AI\FastApiAiService (HTTP ke FastAPI)
|
| Kontrak endpoint lengkap: docs/api-contract.md
|
*/

return [

    'driver' => env('AI_DRIVER', 'fake'),

    'base_url' => rtrim((string) env('AI_BASE_URL', 'http://localhost:8001'), '/'),

    'api_key' => env('AI_API_KEY'),

    // detik
    'timeout' => (int) env('AI_TIMEOUT', 60),

    // percobaan ulang untuk error koneksi / 5xx
    'retry' => [
        'times' => 2,
        'sleep_ms' => 300,
    ],

    /*
    | Daftar endpoint FastAPI. Placeholder {id}, {job_id}, {version}
    | diganti oleh FastApiAiService.
    */
    'endpoints' => [
        'health' => ['method' => 'GET', 'path' => '/health', 'description' => 'Cek status layanan'],
        'ingest' => ['method' => 'POST', 'path' => '/documents/ingest', 'description' => 'Kirim dokumen untuk di-chunk & embed'],
        'delete_document' => ['method' => 'DELETE', 'path' => '/documents/{id}', 'description' => 'Hapus dokumen dari vector DB'],
        'chat' => ['method' => 'POST', 'path' => '/chat', 'description' => 'Tanya-jawab RAG'],
        'extract_task' => ['method' => 'POST', 'path' => '/tasks/extract', 'description' => 'Ekstraksi deadline, deliverable, kriteria dari soal'],
        'related_materials' => ['method' => 'POST', 'path' => '/tasks/related-materials', 'description' => 'Cari materi terkait tugas'],
        'explain_priority' => ['method' => 'POST', 'path' => '/priority/explain', 'description' => 'Alasan urutan prioritas'],
        'training_start' => ['method' => 'POST', 'path' => '/training/start', 'description' => 'Mulai reindex / fine-tune'],
        'training_status' => ['method' => 'GET', 'path' => '/training/{job_id}', 'description' => 'Status & progres job'],
        'training_cancel' => ['method' => 'POST', 'path' => '/training/{job_id}/cancel', 'description' => 'Batalkan job'],
        'models' => ['method' => 'GET', 'path' => '/models', 'description' => 'Daftar versi model'],
        'activate_model' => ['method' => 'POST', 'path' => '/models/{version}/activate', 'description' => 'Aktifkan versi model'],
    ],

];
