<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\SubtaskRequest;
use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SubtaskController extends Controller
{
    public function store(SubtaskRequest $request, Task $task): RedirectResponse
    {
        // TODO: implementasi — $task->subtasks()->create([... , 'sort_order' => max + 1])
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function toggle(Subtask $subtask): RedirectResponse
    {
        Gate::authorize('update', $subtask->task);

        // TODO: implementasi — $subtask->update(['is_done' => ! $subtask->is_done])
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function destroy(Subtask $subtask): RedirectResponse
    {
        Gate::authorize('update', $subtask->task);

        // TODO: implementasi — $subtask->delete()
        return back()->with('info', 'Fitur akan segera tersedia.');
    }
}
