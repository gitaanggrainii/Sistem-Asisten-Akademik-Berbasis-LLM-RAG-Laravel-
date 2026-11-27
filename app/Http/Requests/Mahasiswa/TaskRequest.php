<?php

namespace App\Http\Requests\Mahasiswa;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Tambah & edit tugas beserta subtugasnya. */
class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task === null || $this->user()->can('update', $task);
    }

    protected function prepareForValidation(): void
    {
        // Buang baris kosong dari input dinamis.
        $this->merge([
            'deliverables' => array_values(array_filter((array) $this->input('deliverables', []), fn ($v) => filled($v))),
            'criteria' => array_values(array_filter((array) $this->input('criteria', []), fn ($v) => filled($v))),
            'subtasks' => array_values(array_filter((array) $this->input('subtasks', []), fn ($s) => filled($s['title'] ?? null))),
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'course_id' => ['nullable', Rule::exists('courses', 'id')->where('user_id', $userId)],
            'source_document_id' => ['nullable', Rule::exists('documents', 'id')->where('user_id', $userId)],
            'description' => ['nullable', 'string', 'max:5000'],
            'deadline_date' => ['required', 'date_format:Y-m-d'],
            'deadline_time' => ['required', 'date_format:H:i'],
            'weight' => ['nullable', 'integer', 'between:0,100'],
            'estimated_hours' => ['nullable', 'numeric', 'between:0,999'],
            'status' => ['required', Rule::enum(TaskStatus::class)],

            'deliverables' => ['array', 'max:20'],
            'deliverables.*' => ['string', 'max:255'],
            'criteria' => ['array', 'max:20'],
            'criteria.*' => ['string', 'max:255'],

            'subtasks' => ['array', 'max:30'],
            'subtasks.*.id' => ['nullable', 'integer'],
            'subtasks.*.title' => ['required', 'string', 'max:255'],
            'subtasks.*.estimated_hours' => ['nullable', 'numeric', 'between:0,99'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul tugas',
            'subtasks.*.title' => 'judul subtugas',
            'subtasks.*.estimated_hours' => 'estimasi jam subtugas',
            'deliverables.*' => 'deliverable',
            'criteria.*' => 'kriteria',
        ];
    }
}
