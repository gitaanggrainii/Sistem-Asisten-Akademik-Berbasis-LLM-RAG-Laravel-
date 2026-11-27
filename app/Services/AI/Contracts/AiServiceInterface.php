<?php

namespace App\Services\AI\Contracts;

use App\Enums\TrainingType;
use App\Models\Document;
use App\Services\AI\DTOs\ChatAnswer;
use App\Services\AI\DTOs\HealthStatus;
use App\Services\AI\DTOs\IngestResult;
use App\Services\AI\DTOs\ModelInfo;
use App\Services\AI\DTOs\PriorityExplanation;
use App\Services\AI\DTOs\RelatedMaterial;
use App\Services\AI\DTOs\TaskExtraction;
use App\Services\AI\DTOs\TrainingJobResult;
use App\Services\AI\Exceptions\AiServiceException;

/**
 * Satu-satunya pintu Laravel ke layanan AI (FastAPI).
 * Implementasi dipilih lewat config('ai.driver'): FakeAiService | FastApiAiService.
 * Setiap method memetakan satu endpoint di config/ai.php → docs/api-contract.md.
 *
 * Semua method (kecuali health) melempar AiServiceException saat gagal.
 */
interface AiServiceInterface
{
    /** GET /health — tidak melempar exception; layanan mati dikembalikan sebagai offline. */
    public function health(): HealthStatus;

    /** POST /documents/ingest — parse, chunk, dan embed dokumen ke vector DB. @throws AiServiceException */
    public function ingestDocument(Document $document): IngestResult;

    /** DELETE /documents/{id} — hapus seluruh chunk dokumen dari vector DB. @throws AiServiceException */
    public function deleteDocument(int $documentId): bool;

    /**
     * POST /chat — tanya-jawab RAG.
     *
     * @param  list<array{role:string, content:string}>  $history  pesan sebelumnya (maks. beberapa terakhir)
     *
     * @throws AiServiceException
     */
    public function chat(string $question, int $userId, ?int $courseId = null, ?int $taskId = null, array $history = []): ChatAnswer;

    /** POST /tasks/extract — ekstraksi deadline, deliverable, kriteria dari dokumen soal. @throws AiServiceException */
    public function extractTask(int $documentId, int $userId): TaskExtraction;

    /**
     * POST /tasks/related-materials — cari materi terkait tugas.
     *
     * @return list<RelatedMaterial>
     *
     * @throws AiServiceException
     */
    public function relatedMaterials(int $userId, string $query, ?int $courseId = null, int $limit = 5): array;

    /**
     * POST /priority/explain — alasan bahasa alami untuk urutan prioritas.
     *
     * @param  list<array{task_id:int, title:string, course:?string, deadline:string, days_left:int, weight:?int, remaining_hours:float, score:float}>  $tasks
     *
     * @throws AiServiceException
     */
    public function explainPriority(array $tasks): PriorityExplanation;

    /** POST /training/start — mulai reindex / fine-tune. @throws AiServiceException */
    public function startTraining(TrainingType $type, array $parameters): TrainingJobResult;

    /** GET /training/{job_id} — status & progres job. @throws AiServiceException */
    public function trainingStatus(string $externalJobId): TrainingJobResult;

    /** POST /training/{job_id}/cancel — batalkan job. @throws AiServiceException */
    public function cancelTraining(string $externalJobId): TrainingJobResult;

    /**
     * GET /models — daftar versi model.
     *
     * @return list<ModelInfo>
     *
     * @throws AiServiceException
     */
    public function models(): array;

    /** POST /models/{version}/activate — aktifkan versi model. @throws AiServiceException */
    public function activateModel(string $version): ModelInfo;
}
