<?php

namespace App\Http\Requests\Mahasiswa;

use App\Enums\CourseColor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'prodi' => ['required', 'string', 'max:100'],
            'semester' => ['required', 'integer', 'between:1,14'],

            'courses' => ['nullable', 'array', 'max:15'],
            'courses.*.name' => ['required', 'string', 'max:255'],
            'courses.*.code' => ['nullable', 'string', 'max:30'],
            'courses.*.sks' => ['required', 'integer', 'between:1,6'],
            'courses.*.lecturer' => ['nullable', 'string', 'max:255'],
            'courses.*.color' => ['required', Rule::enum(CourseColor::class)],
            'courses.*.day' => ['required', 'integer', 'between:1,7'],
            'courses.*.start_time' => ['required', 'date_format:H:i'],
            'courses.*.end_time' => ['required', 'date_format:H:i', 'after:courses.*.start_time'],

            'slots' => ['nullable', 'array', 'max:30'],
            'slots.*.day' => ['required', 'integer', 'between:1,7'],
            'slots.*.start_time' => ['required', 'date_format:H:i'],
            'slots.*.end_time' => ['required', 'date_format:H:i', 'after:slots.*.start_time'],
        ];
    }

    public function attributes(): array
    {
        return [
            'courses.*.name' => 'nama mata kuliah',
            'courses.*.sks' => 'SKS',
            'courses.*.day' => 'hari',
            'courses.*.start_time' => 'jam mulai',
            'courses.*.end_time' => 'jam selesai',
            'slots.*.day' => 'hari',
            'slots.*.start_time' => 'jam mulai',
            'slots.*.end_time' => 'jam selesai',
        ];
    }
}
