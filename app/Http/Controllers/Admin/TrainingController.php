<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentStatus;
use App\Enums\TrainingStatus;
use App\Enums\TrainingType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StartTrainingRequest;
use App\Jobs\StartTrainingJob;
use App\Models\AiModelVersion;
use App\Models\Course;
use App\Models\Document;
use App\Models\TrainingJob;
use App\Services\AI\Contracts\AiServiceInterface;
use App\Services\AI\Exceptions\AiServiceException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Retrain model — berfungsi penuh lewat AiServiceInterface (driver fake / fastapi).
 */
class TrainingController extends Controller
{
    public function index(): View
    {
        return view('admin.training.index', [
            'activeModel' => AiModelVersion::active()->first(),
            'models' => AiModelVersion::withCount('trainingJobs')->latest()->get(),
            'jobs' => TrainingJob::with(['triggeredBy', 'aiModelVersion'])->latest()->paginate(10),
            'runningJob' => TrainingJob::active()->latest()->first(),
            'courses' => Course::with('user:id,name')->orderBy('name')->get(['id', 'name', 'code', 'color', 'user_id']),
            'readyDocumentCount' => Document::where('status', DocumentStatus::Siap)->count(),
            'types' => TrainingType::cases(),
            'defaultEmbedding' => AiModelVersion::active()->value('embedding_model') ?? 'intfloat/multilingual-e5-base',
        ]);
    }

    public function store(StartTrainingRequest $request): RedirectResponse
    {
        if (TrainingJob::active()->exists()) {
            return back()->withInput()->with('error', 'Masih ada training job yang berjalan. Tunggu hingga selesai atau batalkan terlebih dahulu.');
        }

        $data = $request->validated();
        $courseIds = $data['scope'] === 'courses' ? array_map('intval', $data['course_ids'] ?? []) : [];

        $documentIds = Document::where('status', DocumentStatus::Siap)
            ->when($courseIds, fn ($q) => $q->whereIn('course_id', $courseIds))
            ->pluck('id')
            ->all();

        if (empty($documentIds)) {
            return back()->withInput()->with('error', 'Tidak ada dokumen berstatus siap pada cakupan data yang dipilih.');
        }

        $trainingJob = TrainingJob::create([
            'triggered_by' => $request->user()->id,
            'type' => $data['type'],
            'parameters' => [
                'scope' => $data['scope'],
                'course_ids' => $courseIds,
                'document_ids' => $documentIds,
                'embedding_model' => $data['embedding_model'],
                'chunk_size' => (int) $data['chunk_size'],
                'chunk_overlap' => (int) $data['chunk_overlap'],
                'notes' => $data['notes'] ?? null,
            ],
            'status' => TrainingStatus::Antre,
            'progress' => 0,
        ]);

        try {
            // Sinkron agar error dari layanan AI langsung tampil sebagai alert.
            StartTrainingJob::dispatchSync($trainingJob);
        } catch (AiServiceException $e) {
            return back()->withInput()->with('error', 'Gagal memulai training: '.$e->getMessage());
        }

        return redirect()->route('admin.training.index')
            ->with('success', "Training job #{$trainingJob->id} dimulai (".count($documentIds).' dokumen).');
    }

    public function show(TrainingJob $trainingJob): View
    {
        $trainingJob->load(['triggeredBy', 'aiModelVersion']);

        $courseIds = $trainingJob->parameters['course_ids'] ?? [];

        return view('admin.training.show', [
            'job' => $trainingJob,
            'courses' => $courseIds ? Course::with('user:id,name')->whereIn('id', $courseIds)->get() : collect(),
        ]);
    }

    /**
     * Endpoint JSON untuk polling (tiap 5 detik dari Alpine).
     * Jika job masih aktif, status terbaru diambil dari layanan AI.
     */
    public function status(TrainingJob $trainingJob, AiServiceInterface $ai): JsonResponse
    {
        $error = null;

        if ($trainingJob->status->isActive() && $trainingJob->external_job_id) {
            try {
                $trainingJob->applyResult($ai->trainingStatus($trainingJob->external_job_id));
            } catch (AiServiceException $e) {
                $error = $e->getMessage();
            }
        }

        $trainingJob->load('aiModelVersion');

        return response()->json([
            'id' => $trainingJob->id,
            'status' => $trainingJob->status->value,
            'status_label' => $trainingJob->status->label(),
            'status_badge' => $trainingJob->status->badge(),
            'is_active' => $trainingJob->status->isActive(),
            'progress' => $trainingJob->progress,
            'message' => $trainingJob->message,
            'started_at' => $trainingJob->started_at?->translatedFormat('d M Y, H.i'),
            'finished_at' => $trainingJob->finished_at?->translatedFormat('d M Y, H.i'),
            'duration' => $trainingJob->duration_label,
            'model_version' => $trainingJob->aiModelVersion?->version,
            'error' => $error,
        ], $error ? 502 : 200);
    }

    public function cancel(TrainingJob $trainingJob, AiServiceInterface $ai): RedirectResponse
    {
        if (! $trainingJob->status->isActive()) {
            return back()->with('info', 'Job ini sudah selesai, tidak bisa dibatalkan.');
        }

        try {
            if ($trainingJob->external_job_id) {
                $trainingJob->applyResult($ai->cancelTraining($trainingJob->external_job_id));
            } else {
                $trainingJob->update(['status' => TrainingStatus::Dibatalkan, 'finished_at' => now(), 'message' => 'Dibatalkan sebelum dikirim ke layanan AI.']);
            }
        } catch (AiServiceException $e) {
            return back()->with('error', 'Gagal membatalkan job: '.$e->getMessage());
        }

        return back()->with('success', "Training job #{$trainingJob->id} dibatalkan.");
    }

    public function activateModel(AiModelVersion $modelVersion, AiServiceInterface $ai): RedirectResponse
    {
        if ($modelVersion->is_active) {
            return back()->with('info', "Versi {$modelVersion->version} sudah aktif.");
        }

        try {
            $ai->activateModel($modelVersion->version);
        } catch (AiServiceException $e) {
            return back()->with('error', 'Gagal mengaktifkan model: '.$e->getMessage());
        }

        DB::transaction(function () use ($modelVersion) {
            AiModelVersion::where('is_active', true)->update(['is_active' => false]);
            $modelVersion->update(['is_active' => true, 'activated_at' => now()]);
        });

        return back()->with('success', "Versi model {$modelVersion->version} sekarang aktif.");
    }
}
