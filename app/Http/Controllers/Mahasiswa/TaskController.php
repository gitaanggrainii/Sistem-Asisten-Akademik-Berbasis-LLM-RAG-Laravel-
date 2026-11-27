<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\ExtractTaskRequest;
use App\Http\Requests\Mahasiswa\TaskRequest;
use App\Http\Requests\Mahasiswa\UpdateTaskStatusRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\AI\Contracts\AiServiceInterface;
use App\Services\AI\Exceptions\AiServiceException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $status = TaskStatus::tryFrom((string) $request->query('status'));
        $courseId = $request->integer('course_id') ?: null;
        $sort = $request->query('sort') === 'priority' ? 'priority' : 'deadline';

        $tasks = $user->tasks()
            ->with(['course', 'subtasks'])
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->when($courseId, fn ($q, $id) => $q->where('course_id', $id))
            ->when(
                $sort === 'priority',
                fn ($q) => $q->orderByRaw('priority_score IS NULL')->orderByDesc('priority_score')->orderBy('deadline'),
                fn ($q) => $q->orderByRaw("CASE WHEN status = 'selesai' THEN 1 ELSE 0 END")->orderBy('deadline'),
            )
            ->get();

        $counts = $user->tasks()->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('mahasiswa.tasks.index', [
            'tasks' => $tasks,
            'counts' => $counts,
            'totalCount' => $counts->sum(),
            'status' => $status,
            'courseId' => $courseId,
            'sort' => $sort,
            'courses' => $user->courses()->orderBy('name')->get(),
            'statuses' => TaskStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $task = new Task([
            'status' => TaskStatus::BelumMulai,
            'deadline' => now()->addWeek()->setTime(23, 59),
            'course_id' => $request->integer('course_id') ?: null,
        ]);

        return view('mahasiswa.tasks.create', $this->formData($request->user(), $task));
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        // TODO: implementasi
        //  - gabungkan deadline_date + deadline_time → deadline
        //  - buat Task + subtasks (sort_order sesuai urutan)
        //  - redirect ke tasks.show
        return back()->withInput()->with('info', 'Fitur akan segera tersedia.');
    }

    public function show(Task $task, AiServiceInterface $ai): View
    {
        Gate::authorize('view', $task);

        $task->load(['course', 'sourceDocument', 'subtasks']);

        $chatSession = $task->chatSessions()->with('messages')->latest()->first();

        $relatedMaterials = [];
        $relatedError = null;

        try {
            $relatedMaterials = $ai->relatedMaterials(
                userId: $task->user_id,
                query: trim($task->title.'. '.$task->description),
                courseId: $task->course_id,
                limit: 4,
            );
        } catch (AiServiceException $e) {
            $relatedError = $e->getMessage();
        }

        return view('mahasiswa.tasks.show', [
            'task' => $task,
            'chatSession' => $chatSession,
            'relatedMaterials' => $relatedMaterials,
            'relatedError' => $relatedError,
            'statuses' => TaskStatus::cases(),
        ]);
    }

    public function edit(Request $request, Task $task): View
    {
        Gate::authorize('update', $task);

        $task->load('subtasks');

        return view('mahasiswa.tasks.edit', $this->formData($request->user(), $task));
    }

    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        // TODO: implementasi
        //  - update Task, sinkronkan subtasks (update yang punya id, buat yang baru, hapus yang hilang)
        return back()->withInput()->with('info', 'Fitur akan segera tersedia.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        // TODO: implementasi — $task->delete() lalu redirect ke tasks.index
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): RedirectResponse
    {
        // TODO: implementasi — $task->update(['status' => $request->validated('status')])
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    /** Isi otomatis form dari dokumen soal tugas via AiServiceInterface::extractTask(). */
    public function extract(ExtractTaskRequest $request): RedirectResponse
    {
        // TODO: implementasi
        //  - $result = $ai->extractTask($documentId, $userId)
        //  - return back()->withInput([...$result->toArray(), 'source_document_id' => $documentId])
        //        ->with('extracted_fields', array_keys(array_filter($result->toArray())))
        //  Tangani AiServiceException → back()->with('error', $e->getMessage())
        return back()->withInput()->with('info', 'Fitur akan segera tersedia.');
    }

    private function formData(User $user, Task $task): array
    {
        return [
            'task' => $task,
            'courses' => $user->courses()->orderBy('name')->get(),
            'taskDocuments' => $user->documents()
                ->where('type', DocumentType::Tugas)
                ->with('course')
                ->latest()
                ->get(),
            'readyStatus' => DocumentStatus::Siap,
            'statuses' => TaskStatus::cases(),
            // Field yang diisi AI (diberi penanda di form)
            'extractedFields' => session('extracted_fields', []),
        ];
    }
}
