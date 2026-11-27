<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StudyPlanRequest;
use App\Models\ClassSchedule;
use App\Models\StudyPlan;
use App\Models\Subtask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

class StudyPlanController extends Controller
{
    /** Rentang jam kalender. */
    public const START_HOUR = 7;

    public const END_HOUR = 22;

    public const HOUR_HEIGHT = 56; // px

    public function index(Request $request): View
    {
        $user = $request->user();
        $weekStart = $this->resolveWeek($request->query('week'));
        $weekEnd = $weekStart->copy()->addDays(6);

        $days = collect(range(0, 6))->map(fn ($i) => $weekStart->copy()->addDays($i));

        $plans = $user->studyPlans()
            ->with('subtask.task.course')
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->orderBy('start_time')
            ->get();

        $schedules = ClassSchedule::query()
            ->whereIn('course_id', $user->courses()->select('id'))
            ->with('course')
            ->get();

        // Susun event per tanggal: blok kuliah (abu-abu) + blok sesi belajar (warna MK).
        $events = $days->mapWithKeys(function (Carbon $day) use ($plans, $schedules) {
            $classEvents = $schedules
                ->filter(fn (ClassSchedule $s) => $s->day->value === $day->dayOfWeekIso)
                ->map(fn (ClassSchedule $s) => [
                    'type' => 'class',
                    'title' => $s->course->name,
                    'meta' => trim(substr($s->start_time, 0, 5).'–'.substr($s->end_time, 0, 5).' · '.($s->room ?? ''), ' ·'),
                    ...$this->position($s->start_time, $s->end_time),
                ]);

            $planEvents = $plans
                ->filter(fn (StudyPlan $p) => $p->date->isSameDay($day))
                ->map(fn (StudyPlan $p) => [
                    'type' => 'plan',
                    'plan' => $p,
                    ...$this->position($p->start_time, $p->end_time),
                ]);

            return [$day->toDateString() => $classEvents->concat($planEvents)->values()];
        });

        $subtaskOptions = Subtask::query()
            ->where('is_done', false)
            ->whereHas('task', fn ($q) => $q->where('user_id', $user->id)->active())
            ->with('task.course')
            ->get()
            ->sortBy(fn ($s) => $s->task->deadline)
            ->values();

        return view('mahasiswa.study-plan.index', [
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'days' => $days,
            'events' => $events,
            'plans' => $plans,
            'subtaskOptions' => $subtaskOptions,
            'hours' => range(self::START_HOUR, self::END_HOUR - 1),
            'hourHeight' => self::HOUR_HEIGHT,
            'prevWeek' => $weekStart->copy()->subWeek()->toDateString(),
            'nextWeek' => $weekStart->copy()->addWeek()->toDateString(),
            'isCurrentWeek' => $weekStart->isSameDay(now()->startOfWeek(Carbon::MONDAY)),
            'totalHours' => round($plans->sum(fn ($p) => $this->minutes($p->end_time) - $this->minutes($p->start_time)) / 60, 1),
        ]);
    }

    public function store(StudyPlanRequest $request): RedirectResponse
    {
        // TODO: implementasi — buat StudyPlan untuk user (cek bentrok dengan jadwal kuliah & sesi lain)
        return back()->withInput()->with('info', 'Fitur akan segera tersedia.');
    }

    public function generate(Request $request): RedirectResponse
    {
        // TODO: implementasi — StudyPlanScheduler::generate($user, $weekStart)
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function complete(Request $request, StudyPlan $studyPlan): RedirectResponse
    {
        abort_unless($studyPlan->user_id === $request->user()->id, 403);

        // TODO: implementasi — toggle status terjadwal ⇄ selesai
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function destroy(Request $request, StudyPlan $studyPlan): RedirectResponse
    {
        abort_unless($studyPlan->user_id === $request->user()->id, 403);

        // TODO: implementasi — $studyPlan->delete()
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    private function resolveWeek(?string $week): Carbon
    {
        try {
            $date = $week ? Carbon::createFromFormat('Y-m-d', $week) : now();
        } catch (Throwable) {
            $date = now();
        }

        return $date->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    private function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    /** Posisi blok di kalender (px), dipotong ke rentang jam yang tampil. */
    private function position(string $start, string $end): array
    {
        $min = self::START_HOUR * 60;
        $max = self::END_HOUR * 60;

        $from = max($min, min($max, $this->minutes($start)));
        $to = max($min, min($max, $this->minutes($end)));

        return [
            'top' => (int) round(($from - $min) / 60 * self::HOUR_HEIGHT),
            'height' => max(22, (int) round(($to - $from) / 60 * self::HOUR_HEIGHT) - 2),
        ];
    }
}
