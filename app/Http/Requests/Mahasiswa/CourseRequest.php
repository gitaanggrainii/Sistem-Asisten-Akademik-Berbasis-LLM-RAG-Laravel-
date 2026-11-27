<?php

namespace App\Http\Requests\Mahasiswa;

use App\Enums\CourseColor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Tambah & edit mata kuliah beserta jadwalnya. */
class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course === null || $this->user()->can('update', $course);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:30'],
            'lecturer' => ['nullable', 'string', 'max:255'],
            'sks' => ['required', 'integer', 'between:1,6'],
            'color' => ['required', Rule::enum(CourseColor::class)],

            'schedules' => ['nullable', 'array', 'max:7'],
            'schedules.*.day' => ['required', 'integer', 'between:1,7'],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i', 'after:schedules.*.start_time'],
            'schedules.*.room' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama mata kuliah',
            'schedules.*.day' => 'hari',
            'schedules.*.start_time' => 'jam mulai',
            'schedules.*.end_time' => 'jam selesai',
            'schedules.*.room' => 'ruangan',
        ];
    }
}
