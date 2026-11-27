<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\CourseColor;
use App\Enums\TaskStatus;
use App\Enums\Weekday;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\CourseRequest;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $courses = $request->user()->courses()
            ->with('classSchedules')
            ->withCount([
                'documents',
                'tasks as active_tasks_count' => fn ($q) => $q->where('status', '!=', TaskStatus::Selesai),
            ])
            ->orderBy('name')
            ->get();

        return view('mahasiswa.courses.index', [
            'courses' => $courses,
            'colors' => CourseColor::cases(),
            'days' => Weekday::cases(),
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        // TODO: implementasi — buat Course + classSchedules dari $request->validated()
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);

        // TODO: implementasi — update Course, sinkronkan classSchedules
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('delete', $course);

        // TODO: implementasi — hapus Course (dokumen & tugas terkait course_id → null)
        return back()->with('info', 'Fitur akan segera tersedia.');
    }
}
