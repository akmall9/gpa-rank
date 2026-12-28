<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UniversityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $universityId = $this->route('university')?->id;

        return [
            'nama' => [
                'required',
                'string',
                'max:150',
                Rule::unique('universities', 'nama')->ignore($universityId),
            ],
            'singkatan' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama universitas wajib diisi.',
            'nama.unique' => 'Universitas dengan nama tersebut sudah terdaftar.',
        ];
    }
}
