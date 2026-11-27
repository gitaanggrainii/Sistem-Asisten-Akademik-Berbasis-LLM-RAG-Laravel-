<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentStatus;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = $request->query('status');

        $students = User::mahasiswa()
            ->withCount(['documents', 'tasks'])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('nim', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'search' => $search,
            'status' => $status,
            'totals' => [
                'all' => User::mahasiswa()->count(),
                'active' => User::mahasiswa()->where('is_active', true)->count(),
                'inactive' => User::mahasiswa()->where('is_active', false)->count(),
            ],
        ]);
    }

    /** Profil & ringkasan aktivitas. Isi chat TIDAK ditampilkan (privasi). */
    public function show(User $user): View
    {
        abort_unless($user->isMahasiswa(), 404);

        $user->loadCount(['courses', 'chatSessions', 'documents', 'tasks']);

        $documentsByStatus = $user->documents()->toBase()
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $tasksByStatus = $user->tasks()->toBase()
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.students.show', [
            'student' => $user,
            'documentsByStatus' => collect(DocumentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($documentsByStatus[$s->value] ?? 0)]),
            'tasksByStatus' => collect(TaskStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($tasksByStatus[$s->value] ?? 0)]),
            'recentDocuments' => $user->documents()->with('course')->latest()->limit(8)->get(),
            'lastChatAt' => $user->chatSessions()->max('updated_at'),
        ]);
    }

    public function toggleActive(User $user): RedirectResponse
    {
        abort_unless($user->isMahasiswa(), 404);

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active
            ? "Akun {$user->name} diaktifkan kembali."
            : "Akun {$user->name} dinonaktifkan. Mahasiswa tidak bisa login sampai diaktifkan kembali.");
    }
}
