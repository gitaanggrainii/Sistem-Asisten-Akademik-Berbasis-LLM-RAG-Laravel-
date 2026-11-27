<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudySlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'slots' => ['nullable', 'array', 'max:30'],
            'slots.*.day' => ['required', 'integer', 'between:1,7'],
            'slots.*.start_time' => ['required', 'date_format:H:i'],
            'slots.*.end_time' => ['required', 'date_format:H:i', 'after:slots.*.start_time'],
        ];
    }

    public function attributes(): array
    {
        return [
            'slots.*.day' => 'hari',
            'slots.*.start_time' => 'jam mulai',
            'slots.*.end_time' => 'jam selesai',
        ];
    }
}
