<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Kirim pertanyaan ke asisten (chat materi umum atau chat khusus tugas). */
class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'message' => ['required', 'string', 'min:2', 'max:2000'],
            'chat_session_id' => ['nullable', Rule::exists('chat_sessions', 'id')->where('user_id', $userId)],
            'course_id' => ['nullable', Rule::exists('courses', 'id')->where('user_id', $userId)],
            'task_id' => ['nullable', Rule::exists('tasks', 'id')->where('user_id', $userId)],
        ];
    }
}
