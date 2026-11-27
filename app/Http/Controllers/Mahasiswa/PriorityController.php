<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\AI\Contracts\AiServiceInterface;
use App\Services\AI\Exceptions\AiServiceException;
use App\Services\Planning\PriorityScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PriorityController extends Controller
{
    public function index(Request $request, PriorityScoringService $scoring): View
    {
        $user = $request->user();

        $tasks = $user->tasks()
            ->active()
            ->with(['course', 'subtasks'])
            ->orderByRaw('priority_score IS NULL')
            ->orderByDesc('priority_score')
            ->orderBy('deadline')
            ->get();

        // Rincian faktor dihitung langsung (tidak disimpan) untuk ditampilkan di setiap baris.
        $breakdowns = $tasks->mapWithKeys(fn ($task) => [$task->id => $scoring->breakdown($task)]);

        return view('mahasiswa.priorities.index', [
            'tasks' => $tasks,
            'breakdowns' => $breakdowns,
            'lastUpdated' => $tasks->max('priority_updated_at'),
            'weights' => [
                'deadline' => PriorityScoringService::WEIGHT_DEADLINE * 100,
                'grade' => PriorityScoringService::WEIGHT_GRADE * 100,
                'load' => PriorityScoringService::WEIGHT_LOAD * 100,
            ],
            'horizonDays' => PriorityScoringService::DEADLINE_HORIZON_DAYS,
        ]);
    }

    /**
     * Hitung ulang skor semua tugas aktif (PriorityScoringService) dan minta alasan dari AI.
     * Jika layanan AI gagal, skor tetap disimpan dan alasan lama dipertahankan.
     */
    public function refresh(Request $request, PriorityScoringService $scoring, AiServiceInterface $ai): RedirectResponse
    {
        $ranked = $scoring->rank($request->user());

        if ($ranked->isEmpty()) {
            return back()->with('info', 'Tidak ada tugas aktif untuk dinilai.');
        }

        $payload = $ranked->map(fn ($row) => [
            'task_id' => $row['task']->id,
            'title' => $row['task']->title,
            'course' => $row['task']->course?->name,
            'deadline' => $row['task']->deadline->toIso8601String(),
            'days_left' => $row['task']->days_left,
            'weight' => $row['task']->weight,
            'remaining_hours' => $row['breakdown']['remaining_hours'],
            'score' => $row['breakdown']['score'],
        ])->all();

        $explanation = null;
        $aiError = null;

        try {
            $explanation = $ai->explainPriority($payload);
        } catch (AiServiceException $e) {
            $aiError = $e->getMessage();
        }

        DB::transaction(function () use ($ranked, $explanation) {
            foreach ($ranked as $row) {
                $task = $row['task'];

                $task->update([
                    'priority_score' => $row['breakdown']['score'],
                    'priority_reason' => $explanation?->reasonFor($task->id) ?? $task->priority_reason,
                    'priority_updated_at' => now(),
                ]);
            }
        });

        if ($aiError) {
            return back()->with('warning', 'Skor diperbarui, tetapi alasan dari AI gagal dibuat: '.$aiError);
        }

        return back()
            ->with('success', 'Rekomendasi prioritas berhasil diperbarui.')
            ->with('priority_summary', $explanation?->summary);
    }
}
