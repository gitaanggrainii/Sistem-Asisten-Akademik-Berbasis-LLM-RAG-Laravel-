<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class SubtaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task') ?? $this->route('subtask')?->task;

        return $task && $this->user()->can('update', $task);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'estimated_hours' => ['nullable', 'numeric', 'between:0,99'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'judul subtugas'];
    }
}
