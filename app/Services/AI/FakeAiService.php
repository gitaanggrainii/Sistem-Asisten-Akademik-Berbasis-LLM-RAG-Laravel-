<?php

namespace App\Services\AI;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\TrainingStatus;
use App\Enums\TrainingType;
use App\Models\AiModelVersion;
use App\Models\Document;
use App\Services\AI\Contracts\AiServiceInterface;
use App\Services\AI\DTOs\ChatAnswer;
use App\Services\AI\DTOs\HealthStatus;
use App\Services\AI\DTOs\IngestResult;
use App\Services\AI\DTOs\ModelInfo;
use App\Services\AI\DTOs\PriorityExplanation;
use App\Services\AI\DTOs\RelatedMaterial;
use App\Services\AI\DTOs\Source;
use App\Services\AI\DTOs\TaskExtraction;
use App\Services\AI\DTOs\TrainingJobResult;
use App\Services\AI\Exceptions\AiServiceException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Implementasi palsu untuk pengembangan sebelum FastAPI tersedia.
 * Mengembalikan data dummy berbahasa Indonesia + jeda kecil supaya UI loading terasa nyata.
 * State training job disimpan di cache dan progresnya naik setiap kali status dicek.
 */
class FakeAiService implements AiServiceInterface
{
    private const CACHE_PREFIX = 'fake_ai:training:';

    public function __construct(
        protected int $delayMs = 400,
    ) {}

    public function health(): HealthStatus
    {
        $this->pause(0.3);

        return new HealthStatus(
            online: true,
            activeModel: AiModelVersion::active()->value('version') ?? 'v1.0.0',
            latencyMs: random_int(35, 140),
            message: 'Layanan AI (driver fake) berjalan normal.',
            serviceVersion: 'fake-0.1.0',
            components: ['vector_db' => 'ok', 'llm' => 'ok', 'embedding' => 'ok'],
            checkedAt: CarbonImmutable::now(),
        );
    }

    public function ingestDocument(Document $document): IngestResult
    {
        $this->pause(2);

        $pages = $document->pages ?? random_int(4, 60);

        return new IngestResult(
            documentId: $document->id,
            status: DocumentStatus::Siap,
            pages: $pages,
            chunks: $pages * random_int(3, 6),
            message: 'Dokumen berhasil diindeks.',
        );
    }

    public function deleteDocument(int $documentId): bool
    {
        $this->pause(0.5);

        return true;
    }

    public function chat(string $question, int $userId, ?int $courseId = null, ?int $taskId = null, array $history = []): ChatAnswer
    {
        $this->pause(3);

        $docs = $this->readyDocuments($userId, $courseId, DocumentType::Materi, 2);

        if ($docs->isEmpty()) {
            return new ChatAnswer(
                answer: 'Maaf, saya belum menemukan materi yang relevan. Unggah dokumen materi terlebih dahulu agar saya bisa menjawab berdasarkan isi dokumen tersebut.',
                sources: [],
                modelVersion: 'fake',
                latencyMs: random_int(800, 1800),
            );
        }

        $topic = Str::limit(trim($question, " ?\t\n"), 80);

        $answer = "Berdasarkan materi yang kamu unggah, berikut penjelasan tentang \"{$topic}\":\n\n"
            ."1. **Konsep utama** — materi menjelaskan definisi dan tujuan dari topik ini, lengkap dengan contoh kasus sederhana.\n"
            ."2. **Langkah penerapan** — urutan langkah yang disarankan dosen ada di bagian pembahasan, termasuk hal-hal yang sering keliru.\n"
            ."3. **Contoh soal** — coba kerjakan contoh di akhir bab untuk menguji pemahamanmu.\n\n"
            .'Kalau masih bingung, tanyakan bagian yang spesifik ya, misalnya contoh kasus atau perbedaannya dengan konsep lain.';

        return new ChatAnswer(
            answer: $answer,
            sources: $docs->map(fn (Document $d) => new Source($d->id, $d->title, random_int(1, max(1, $d->pages ?? 10))))->all(),
            modelVersion: 'fake',
            latencyMs: random_int(800, 1800),
        );
    }

    public function extractTask(int $documentId, int $userId): TaskExtraction
    {
        $this->pause(2.5);

        $document = Document::where('user_id', $userId)->find($documentId);

        if (! $document) {
            throw new AiServiceException('Dokumen tidak ditemukan.', status: 404, errorCode: 'document_not_found');
        }

        $title = Str::of($document->title)->replace(['Soal ', 'soal '], '')->trim()->toString();

        return new TaskExtraction(
            title: $title,
            description: "Kerjakan {$title} sesuai ketentuan pada dokumen soal. Jawaban dikumpulkan secara individu melalui LMS dalam format PDF.",
            deadline: CarbonImmutable::now()->addDays(7)->setTime(23, 59),
            deliverables: ['Laporan dalam format PDF', 'Lampiran kode/perhitungan', 'Slide presentasi (maks. 10 halaman)'],
            criteria: ['Ketepatan jawaban (40%)', 'Kelengkapan analisis (30%)', 'Sistematika penulisan (20%)', 'Ketepatan waktu (10%)'],
            weight: 20,
            estimatedHours: 8,
            subtasks: [
                ['title' => 'Pahami soal & kumpulkan referensi', 'estimated_hours' => 1.5],
                ['title' => 'Kerjakan bagian inti', 'estimated_hours' => 4],
                ['title' => 'Susun laporan', 'estimated_hours' => 2],
                ['title' => 'Periksa ulang & kumpulkan', 'estimated_hours' => 0.5],
            ],
            confidence: 0.87,
        );
    }

    public function relatedMaterials(int $userId, string $query, ?int $courseId = null, int $limit = 5): array
    {
        $this->pause(1);

        return $this->readyDocuments($userId, $courseId, DocumentType::Materi, $limit)
            ->map(fn (Document $d, int $i) => new RelatedMaterial(
                documentId: $d->id,
                title: $d->title,
                page: random_int(1, max(1, $d->pages ?? 10)),
                snippet: 'Bagian ini membahas konsep yang relevan dengan tugas, termasuk definisi, contoh, dan langkah-langkah penyelesaian.',
                score: round(0.92 - $i * 0.08, 2),
            ))
            ->values()
            ->all();
    }

    public function explainPriority(array $tasks): PriorityExplanation
    {
        $this->pause(1.5);

        $reasons = [];

        foreach ($tasks as $task) {
            $days = (int) $task['days_left'];
            $when = match (true) {
                $days < 0 => 'sudah melewati deadline',
                $days === 0 => 'deadline hari ini',
                $days === 1 => 'deadline besok',
                default => "deadline {$days} hari lagi",
            };

            $weight = $task['weight'] ? "bobot nilai {$task['weight']}%" : 'bobot belum diisi';
            $hours = rtrim(rtrim(number_format((float) $task['remaining_hours'], 1, ',', ''), '0'), ',');

            $advice = match (true) {
                $task['score'] >= 70 => 'Kerjakan hari ini agar masih ada waktu untuk revisi.',
                $task['score'] >= 40 => 'Cicil sekitar 1–2 jam per hari mulai minggu ini.',
                default => 'Bisa dikerjakan setelah tugas prioritas tinggi selesai.',
            };

            $reasons[(int) $task['task_id']] = ucfirst("{$when}, {$weight}, dan sisa beban sekitar {$hours} jam. {$advice}");
        }

        return new PriorityExplanation(
            reasons: $reasons,
            summary: 'Urutan disusun dari kombinasi kedekatan deadline, bobot nilai, dan sisa beban kerja.',
        );
    }

    public function startTraining(TrainingType $type, array $parameters): TrainingJobResult
    {
        $this->pause(1);

        $jobId = 'fake_'.$type->value.'_'.Str::lower(Str::random(10));

        $state = [
            'type' => $type->value,
            'status' => TrainingStatus::Berjalan->value,
            'progress' => 5,
            'started_at' => now()->toIso8601String(),
            'finished_at' => null,
            'model_version' => null,
        ];

        $this->putState($jobId, $state);

        return $this->resultFromState($jobId, $state);
    }

    public function trainingStatus(string $externalJobId): TrainingJobResult
    {
        $this->pause(0.3);

        // Job yang tidak dikenal (mis. dari seeder) dianggap sedang berjalan di 40%.
        $state = $this->getState($externalJobId) ?? [
            'type' => str_contains($externalJobId, 'finetune') ? TrainingType::Finetune->value : TrainingType::Reindex->value,
            'status' => TrainingStatus::Berjalan->value,
            'progress' => 40,
            'started_at' => now()->subMinutes(4)->toIso8601String(),
            'finished_at' => null,
            'model_version' => null,
        ];

        if ($state['status'] === TrainingStatus::Berjalan->value) {
            $state['progress'] = min(100, $state['progress'] + random_int(12, 28));

            if ($state['progress'] >= 100) {
                $state['status'] = TrainingStatus::Berhasil->value;
                $state['finished_at'] = now()->toIso8601String();
                $state['model_version'] = $this->nextVersion();
            }

            $this->putState($externalJobId, $state);
        }

        return $this->resultFromState($externalJobId, $state);
    }

    public function cancelTraining(string $externalJobId): TrainingJobResult
    {
        $this->pause(0.5);

        $state = $this->getState($externalJobId) ?? [
            'type' => TrainingType::Reindex->value,
            'progress' => 40,
            'started_at' => now()->subMinutes(4)->toIso8601String(),
            'model_version' => null,
        ];

        $state['status'] = TrainingStatus::Dibatalkan->value;
        $state['finished_at'] = now()->toIso8601String();

        $this->putState($externalJobId, $state);

        return $this->resultFromState($externalJobId, $state);
    }

    public function models(): array
    {
        $this->pause(0.3);

        return AiModelVersion::latest()->get()
            ->map(fn (AiModelVersion $v) => new ModelInfo(
                version: $v->version,
                embeddingModel: $v->embedding_model,
                llmModel: $v->llm_model,
                isActive: $v->is_active,
                notes: $v->notes,
                createdAt: CarbonImmutable::parse($v->created_at),
            ))
            ->all();
    }

    public function activateModel(string $version): ModelInfo
    {
        $this->pause(0.8);

        $model = AiModelVersion::where('version', $version)->first();

        if (! $model) {
            throw new AiServiceException("Versi model {$version} tidak ditemukan di layanan AI.", status: 404, errorCode: 'model_not_found');
        }

        return new ModelInfo(
            version: $model->version,
            embeddingModel: $model->embedding_model,
            llmModel: $model->llm_model,
            isActive: true,
            notes: $model->notes,
        );
    }

    // ================================================================= Internal

    protected function pause(float $factor = 1): void
    {
        if ($this->delayMs > 0) {
            usleep((int) ($this->delayMs * $factor * 1000));
        }
    }

    /** @return \Illuminate\Support\Collection<int, Document> */
    protected function readyDocuments(int $userId, ?int $courseId, DocumentType $type, int $limit)
    {
        $query = Document::where('user_id', $userId)
            ->where('status', DocumentStatus::Siap)
            ->where('type', $type);

        $scoped = $courseId ? (clone $query)->where('course_id', $courseId)->limit($limit)->get() : collect();

        return $scoped->isNotEmpty() ? $scoped : $query->latest()->limit($limit)->get();
    }

    protected function getState(string $jobId): ?array
    {
        return Cache::get(self::CACHE_PREFIX.$jobId);
    }

    protected function putState(string $jobId, array $state): void
    {
        Cache::put(self::CACHE_PREFIX.$jobId, $state, now()->addDay());
    }

    protected function resultFromState(string $jobId, array $state): TrainingJobResult
    {
        $status = TrainingStatus::from($state['status']);
        $isFinetune = $state['type'] === TrainingType::Finetune->value;

        return new TrainingJobResult(
            externalJobId: $jobId,
            status: $status,
            progress: (int) $state['progress'],
            message: $this->progressMessage($status, (int) $state['progress'], $isFinetune),
            modelVersion: $state['model_version'] ?? null,
            llmModel: $isFinetune ? 'llama-3.1-8b-instruct-akademik-lora' : null,
            startedAt: ! empty($state['started_at']) ? CarbonImmutable::parse($state['started_at']) : null,
            finishedAt: ! empty($state['finished_at']) ? CarbonImmutable::parse($state['finished_at']) : null,
        );
    }

    protected function progressMessage(TrainingStatus $status, int $progress, bool $isFinetune): string
    {
        return match ($status) {
            TrainingStatus::Berhasil => $isFinetune
                ? 'Fine-tune selesai. Model baru siap diaktifkan.'
                : 'Reindex selesai. Seluruh dokumen berstatus siap telah diindeks ulang.',
            TrainingStatus::Dibatalkan => 'Job dibatalkan oleh administrator.',
            TrainingStatus::Gagal => 'Job gagal.',
            TrainingStatus::Antre => 'Menunggu antrean worker…',
            TrainingStatus::Berjalan => $isFinetune
                ? match (true) {
                    $progress < 20 => 'Menyiapkan dataset pelatihan…',
                    $progress < 85 => 'Melatih model: epoch '.min(3, 1 + intdiv($progress - 20, 22)).'/3…',
                    default => 'Mengevaluasi & menyimpan checkpoint…',
                }
            : match (true) {
                $progress < 20 => 'Mengumpulkan dokumen berstatus siap…',
                $progress < 40 => 'Mem-parsing dan memecah dokumen menjadi chunk…',
                $progress < 90 => 'Membuat embedding chunk '.number_format((int) ($progress / 100 * 4300), 0, ',', '.').' dari 4.300…',
                default => 'Menyimpan indeks ke vector database…',
            },
        };
    }

    protected function nextVersion(): string
    {
        $count = AiModelVersion::count();

        do {
            $version = 'v1.'.$count.'.0';
            $count++;
        } while (AiModelVersion::where('version', $version)->exists());

        return $version;
    }
}
