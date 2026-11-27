<?php

namespace App\Http\Requests\Mahasiswa;

use App\Enums\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'title' => ['required', 'string', 'max:255'],
            'course_id' => ['nullable', Rule::exists('courses', 'id')->where('user_id', $this->user()->id)],
            'type' => ['required', Rule::enum(DocumentType::class)],
        ];
    }
}
