<?php

namespace App\Http\Requests\Mahasiswa;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Isi otomatis form tugas dari dokumen soal (bertipe tugas & berstatus siap). */
class ExtractTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'document_id' => [
                'required',
                Rule::exists('documents', 'id')
                    ->where('user_id', $this->user()->id)
                    ->where('type', DocumentType::Tugas->value)
                    ->where('status', DocumentStatus::Siap->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'document_id.exists' => 'Pilih dokumen soal tugas yang sudah selesai diproses.',
        ];
    }
}
