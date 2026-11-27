<?php

namespace App\Services\Planning;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Skor prioritas tugas 0–100:
 *   50% kedekatan deadline + 30% bobot nilai + 20% sisa beban kerja.
 *
 * Setiap komponen dinormalisasi ke 0–100 terlebih dulu:
 *   - deadline : 100 jika hari ini/lewat, turun linear sampai 0 pada DEADLINE_HORIZON_DAYS
 *   - bobot    : weight% / WEIGHT_CAP_PERCENT (bobot kosong dianggap netral = 50)
 *   - beban    : sisa jam / LOAD_CAP_HOURS (sisa jam = estimasi subtugas belum selesai)
 */
class PriorityScoringService
{
    public const WEIGHT_DEADLINE = 0.5;

    public const WEIGHT_GRADE = 0.3;

    public const WEIGHT_LOAD = 0.2;

    public const DEADLINE_HORIZON_DAYS = 14;

    public const WEIGHT_CAP_PERCENT = 40;

    public const LOAD_CAP_HOURS = 12;

    public function score(Task $task): float
    {
        return $this->breakdown($task)['score'];
    }

    /**
     * @return array{deadline: float, weight: float, load: float, remaining_hours: float, days_left: float, score: float}
     */
    public function breakdown(Task $task): array
    {
        $daysLeft = max(-30, now()->diffInHours($task->deadline, false) / 24);
        $remainingHours = $this->remainingHours($task);

        if ($task->status === TaskStatus::Selesai) {
            return ['deadline' => 0.0, 'weight' => 0.0, 'load' => 0.0, 'remaining_hours' => 0.0, 'days_left' => round($daysLeft, 1), 'score' => 0.0];
        }

        $deadline = $this->clamp(100 * (1 - max(0, $daysLeft) / self::DEADLINE_HORIZON_DAYS));
        $weight = $task->weight === null ? 50.0 : $this->clamp($task->weight / self::WEIGHT_CAP_PERCENT * 100);
        $load = $this->clamp($remainingHours / self::LOAD_CAP_HOURS * 100);

        $score = self::WEIGHT_DEADLINE * $deadline
            + self::WEIGHT_GRADE * $weight
            + self::WEIGHT_LOAD * $load;

        return [
            'deadline' => round($deadline, 1),
            'weight' => round($weight, 1),
            'load' => round($load, 1),
            'remaining_hours' => round($remainingHours, 1),
            'days_left' => round($daysLeft, 1),
            'score' => round($score, 2),
        ];
    }

    /** Sisa jam kerja: estimasi subtugas yang belum selesai, atau estimasi tugas × sisa progres. */
    public function remainingHours(Task $task): float
    {
        $subtasks = $task->relationLoaded('subtasks') ? $task->subtasks : $task->subtasks()->get();

        $fromSubtasks = (float) $subtasks->where('is_done', false)->sum(fn ($s) => (float) $s->estimated_hours);

        if ($fromSubtasks > 0) {
            return $fromSubtasks;
        }

        return (float) $task->estimated_hours * (1 - $task->progress_percent / 100);
    }

    /**
     * Hitung skor semua tugas aktif milik user dan kembalikan urut dari prioritas tertinggi.
     * Tidak menyimpan ke database.
     *
     * @return Collection<int, array{task: Task, breakdown: array}>
     */
    public function rank(User $user): Collection
    {
        return $user->tasks()
            ->active()
            ->with(['course', 'subtasks'])
            ->get()
            ->map(fn (Task $task) => ['task' => $task, 'breakdown' => $this->breakdown($task)])
            ->sortByDesc(fn ($row) => $row['breakdown']['score'])
            ->values();
    }

    private function clamp(float $value): float
    {
        return max(0.0, min(100.0, $value));
    }
}
