<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'notify_h3' => $this->boolean('notify_h3'),
            'notify_h1' => $this->boolean('notify_h1'),
        ]);
    }

    public function rules(): array
    {
        return [
            'notify_h3' => ['boolean'],
            'notify_h1' => ['boolean'],
        ];
    }
}
