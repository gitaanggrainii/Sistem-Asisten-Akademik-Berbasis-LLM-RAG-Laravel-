<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $tasks = $user->tasks()->with(['course', 'subtasks'])->get();
        $active = $tasks->where('status', '!=', TaskStatus::Selesai);
        $done = $tasks->where('status', TaskStatus::Selesai);

        $stats = [
            'active' => $active->count(),
            'due_this_week' => $active->filter(fn ($t) => $t->deadline->between(now(), now()->endOfWeek()))->count(),
            'done' => $done->count(),
            'progress' => $tasks->isEmpty() ? 0 : (int) round($tasks->avg('progress_percent')),
        ];

        $todayPlans = $user->studyPlans()
            ->with('subtask.task.course')
            ->whereDate('date', today())
            ->orderBy('start_time')
            ->get();

        $upcoming = $user->tasks()
            ->upcoming()
            ->with(['course', 'subtasks'])
            ->limit(5)
            ->get();

        $courseProgress = $user->courses()
            ->with('tasks.subtasks')
            ->orderBy('name')
            ->get()
            ->map(fn (Course $course) => [
                'course' => $course,
                'task_count' => $course->tasks->count(),
                'done_count' => $course->tasks->where('status', TaskStatus::Selesai)->count(),
                'progress' => $course->tasks->isEmpty() ? 0 : (int) round($course->tasks->avg('progress_percent')),
            ]);

        return view('mahasiswa.dashboard.index', compact('user', 'stats', 'todayPlans', 'upcoming', 'courseProgress'));
    }
}
