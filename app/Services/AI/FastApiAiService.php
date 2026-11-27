<?php

namespace App\Services\AI;

use App\Enums\TrainingType;
use App\Models\Document;
use App\Services\AI\Contracts\AiServiceInterface;
use App\Services\AI\DTOs\ChatAnswer;
use App\Services\AI\DTOs\HealthStatus;
use App\Services\AI\DTOs\IngestResult;
use App\Services\AI\DTOs\ModelInfo;
use App\Services\AI\DTOs\PriorityExplanation;
use App\Services\AI\DTOs\RelatedMaterial;
use App\Services\AI\DTOs\TaskExtraction;
use App\Services\AI\DTOs\TrainingJobResult;
use App\Services\AI\Exceptions\AiServiceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Implementasi HTTP ke layanan Python FastAPI.
 * Kontrak request/response: docs/api-contract.md.
 */
class FastApiAiService implements AiServiceInterface
{
    /**
     * @param  array<string, array{method:string, path:string}>  $endpoints
     */
    public function __construct(
        protected string $baseUrl,
        protected ?string $apiKey,
        protected int $timeout,
        protected array $endpoints,
        protected int $retryTimes = 2,
        protected int $retrySleepMs = 300,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            baseUrl: (string) config('ai.base_url'),
            apiKey: config('ai.api_key'),
            timeout: (int) config('ai.timeout', 60),
            endpoints: (array) config('ai.endpoints', []),
            retryTimes: (int) config('ai.retry.times', 2),
            retrySleepMs: (int) config('ai.retry.sleep_ms', 300),
        );
    }

    // ================================================================ Endpoints

    public function health(): HealthStatus
    {
        $start = microtime(true);

        try {
            $data = $this->send('health', timeout: 5, retry: false);

            return HealthStatus::fromArray($data, $this->elapsedMs($start));
        } catch (AiServiceException $e) {
            return HealthStatus::offline($e->getMessage(), $this->elapsedMs($start));
        }
    }

    public function ingestDocument(Document $document): IngestResult
    {
        $disk = Storage::disk('local');

        if (! $disk->exists($document->file_path)) {
            throw new AiServiceException("File dokumen tidak ditemukan di storage: {$document->file_path}", errorCode: 'file_missing');
        }

        $data = $this->send('ingest', configure: fn (PendingRequest $request) => $request
            ->asMultipart()
            ->attach('file', $disk->get($document->file_path), $document->original_name), payload: [
                'document_id' => $document->id,
                'user_id' => $document->user_id,
                'course_id' => $document->course_id,
                'type' => $document->type->value,
                'title' => $document->title,
            ]);

        return IngestResult::fromArray($data);
    }

    public function deleteDocument(int $documentId): bool
    {
        $data = $this->send('delete_document', ['id' => $documentId]);

        return (bool) ($data['deleted'] ?? true);
    }

    public function chat(string $question, int $userId, ?int $courseId = null, ?int $taskId = null, array $history = []): ChatAnswer
    {
        $data = $this->send('chat', payload: [
            'question' => $question,
            'user_id' => $userId,
            'course_id' => $courseId,
            'task_id' => $taskId,
            'history' => $history,
        ]);

        $this->requireKeys('chat', $data, ['answer']);

        return ChatAnswer::fromArray($data);
    }

    public function extractTask(int $documentId, int $userId): TaskExtraction
    {
        $data = $this->send('extract_task', payload: [
            'document_id' => $documentId,
            'user_id' => $userId,
        ]);

        return TaskExtraction::fromArray($data);
    }

    public function relatedMaterials(int $userId, string $query, ?int $courseId = null, int $limit = 5): array
    {
        $data = $this->send('related_materials', payload: [
            'user_id' => $userId,
            'query' => $query,
            'course_id' => $courseId,
            'limit' => $limit,
        ]);

        return array_map(RelatedMaterial::fromArray(...), $data['items'] ?? []);
    }

    public function explainPriority(array $tasks): PriorityExplanation
    {
        $data = $this->send('explain_priority', payload: ['tasks' => array_values($tasks)]);

        return PriorityExplanation::fromArray($data);
    }

    public function startTraining(TrainingType $type, array $parameters): TrainingJobResult
    {
        $data = $this->send('training_start', payload: [
            'type' => $type->value,
            'parameters' => $parameters,
        ]);

        $this->requireKeys('training_start', $data, ['job_id', 'status']);

        return TrainingJobResult::fromArray($data);
    }

    public function trainingStatus(string $externalJobId): TrainingJobResult
    {
        $data = $this->send('training_status', ['job_id' => $externalJobId]);

        $this->requireKeys('training_status', $data, ['job_id', 'status']);

        return TrainingJobResult::fromArray($data);
    }

    public function cancelTraining(string $externalJobId): TrainingJobResult
    {
        $data = $this->send('training_cancel', ['job_id' => $externalJobId]);

        $this->requireKeys('training_cancel', $data, ['job_id', 'status']);

        return TrainingJobResult::fromArray($data);
    }

    public function models(): array
    {
        $data = $this->send('models');

        return array_map(ModelInfo::fromArray(...), $data['items'] ?? []);
    }

    public function activateModel(string $version): ModelInfo
    {
        $data = $this->send('activate_model', ['version' => $version]);

        $this->requireKeys('activate_model', $data, ['version']);

        return ModelInfo::fromArray($data);
    }

    // ================================================================= Internal

    protected function client(?int $timeout = null, bool $retry = true): PendingRequest
    {
        $request = Http::baseUrl($this->baseUrl)
            ->when($this->apiKey, fn (PendingRequest $r) => $r->withToken($this->apiKey))
            ->timeout($timeout ?? $this->timeout)
            ->acceptJson()
            ->withHeaders(['X-Client' => 'laravel-asisten-akademik']);

        if ($retry && $this->retryTimes > 0) {
            // Percobaan pertama + retryTimes kali ulang, hanya untuk error koneksi / 5xx.
            $request->retry(
                $this->retryTimes + 1,
                $this->retrySleepMs,
                fn (Throwable $e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->serverError()),
                throw: false,
            );
        }

        return $request;
    }

    /**
     * Kirim request ke endpoint bernama (kunci di config ai.endpoints) dan kembalikan body JSON.
     *
     * @param  array<string, scalar>  $params  pengganti placeholder path, mis. ['job_id' => 'abc']
     *
     * @throws AiServiceException
     */
    protected function send(
        string $key,
        array $params = [],
        array $payload = [],
        ?callable $configure = null,
        ?int $timeout = null,
        bool $retry = true,
    ): array {
        $endpoint = $this->endpoints[$key] ?? throw new AiServiceException("Endpoint AI '{$key}' tidak terdaftar di config/ai.php.");

        $method = strtoupper($endpoint['method']);
        $path = preg_replace_callback(
            '/\{(\w+)\}/',
            fn ($m) => rawurlencode((string) ($params[$m[1]] ?? throw new AiServiceException("Parameter '{$m[1]}' wajib untuk endpoint {$key}."))),
            $endpoint['path'],
        );

        $request = $this->client($timeout, $retry);

        if ($configure) {
            $request = $configure($request);
        }

        try {
            /** @var Response $response */
            $response = match ($method) {
                'GET' => $request->get($path, $payload),
                'DELETE' => $request->delete($path, $payload),
                // post() otomatis memakai JSON, atau multipart jika ada attach().
                'POST' => $request->post($path, $configure ? array_map(fn ($v) => $v === null ? '' : (string) $v, $payload) : $payload),
                default => $request->send($method, $path, ['json' => $payload]),
            };
        } catch (ConnectionException $e) {
            Log::warning('AI service connection failed', ['endpoint' => $key, 'error' => $e->getMessage()]);

            throw AiServiceException::connection("{$method} {$path}", $e);
        } catch (RequestException $e) {
            $response = $e->response;
        } catch (Throwable $e) {
            throw new AiServiceException("Kesalahan saat memanggil layanan AI: {$e->getMessage()}", previous: $e);
        }

        if ($response->failed()) {
            Log::warning('AI service returned error', ['endpoint' => $key, 'status' => $response->status(), 'body' => $response->body()]);

            throw AiServiceException::fromResponse("{$method} {$path}", $response->status(), $response->json());
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw AiServiceException::invalidResponse("{$method} {$path}", 'body bukan JSON object.');
        }

        return $json;
    }

    /** @throws AiServiceException */
    protected function requireKeys(string $endpoint, array $data, array $keys): void
    {
        foreach ($keys as $k) {
            if (! array_key_exists($k, $data)) {
                throw AiServiceException::invalidResponse($endpoint, "field '{$k}' tidak ada.");
            }
        }
    }

    protected function elapsedMs(float $start): int
    {
        return (int) round((microtime(true) - $start) * 1000);
    }
}
