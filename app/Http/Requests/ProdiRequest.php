<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProdiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $prodiId = $this->route('prodi')?->id;

        return [
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('prodis', 'nama')->ignore($prodiId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama program studi wajib diisi.',
            'nama.max' => 'Nama program studi maksimal 100 karakter.',
            'nama.unique' => 'Program studi dengan nama tersebut sudah terdaftar.',
        ];
    }
}
