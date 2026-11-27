<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\SendMessageRequest;
use App\Models\ChatSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssistantController extends Controller
{
    /** Contoh pertanyaan saat chat masih kosong. */
    private const EXAMPLE_QUESTIONS = [
        'Jelaskan perbedaan 2NF dan 3NF beserta contohnya.',
        'Ringkas materi routing di Laravel dalam 5 poin.',
        'Apa itu heuristik admissible pada algoritma A*?',
        'Buatkan 3 soal latihan tentang distribusi normal.',
    ];

    public function index(Request $request): View
    {
        return $this->render($request, null);
    }

    public function show(Request $request, ChatSession $session): View
    {
        Gate::authorize('view', $session);

        return $this->render($request, $session);
    }

    public function sendMessage(SendMessageRequest $request): RedirectResponse
    {
        // TODO: implementasi
        //  1. Ambil / buat ChatSession (judul = potongan pertanyaan pertama)
        //  2. Simpan pesan user (role user)
        //  3. $answer = AiServiceInterface::chat($message, $userId, $courseId, $taskId, $history)
        //  4. Simpan pesan assistant + $answer->sourcesToArray()
        //  5. Redirect ke assistant.show (atau tasks.show untuk chat tugas)
        //  Tangani AiServiceException → back()->with('error', $e->getMessage())
        return back()->withInput()->with('info', 'Fitur akan segera tersedia.');
    }

    private function render(Request $request, ?ChatSession $session): View
    {
        $user = $request->user();

        $sessions = $user->chatSessions()
            ->with(['course', 'task', 'latestMessage'])
            ->latest('updated_at')
            ->get();

        $session?->load(['messages', 'course', 'task']);

        return view('mahasiswa.assistant.index', [
            'sessions' => $sessions,
            'activeSession' => $session,
            'courses' => $user->courses()->orderBy('name')->get(),
            'selectedCourseId' => $session?->course_id ?? $request->integer('course_id') ?: null,
            'examples' => self::EXAMPLE_QUESTIONS,
            'hasReadyDocuments' => $user->documents()->where('status', 'siap')->exists(),
        ]);
    }
}
