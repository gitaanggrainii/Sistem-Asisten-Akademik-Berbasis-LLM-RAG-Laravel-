<?php

namespace App\Http\Requests\Admin;

use App\Enums\TrainingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartTrainingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'chunk_size' => $this->input('chunk_size', 1000),
            'chunk_overlap' => $this->input('chunk_overlap', 200),
        ]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TrainingType::class)],
            'scope' => ['required', Rule::in(['all', 'courses'])],
            'course_ids' => ['required_if:scope,courses', 'array'],
            'course_ids.*' => ['integer', 'exists:courses,id'],
            'embedding_model' => ['required', 'string', 'max:150'],
            'chunk_size' => ['required', 'integer', 'between:100,8000'],
            'chunk_overlap' => ['required', 'integer', 'min:0', 'lt:chunk_size'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'jenis training',
            'course_ids' => 'mata kuliah',
        ];
    }

    public function messages(): array
    {
        return [
            'course_ids.required_if' => 'Pilih minimal satu mata kuliah jika cakupan data adalah "MK tertentu".',
        ];
    }
}
