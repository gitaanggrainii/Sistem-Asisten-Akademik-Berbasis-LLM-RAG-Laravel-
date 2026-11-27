<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->user()->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'alpha_dash', Rule::unique('users')->ignore($id)],
            'nim' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/', Rule::unique('users')->ignore($id)],
            'prodi' => ['nullable', 'string', 'max:100'],
            'semester' => ['nullable', 'integer', 'between:1,14'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama lengkap'];
    }
}
