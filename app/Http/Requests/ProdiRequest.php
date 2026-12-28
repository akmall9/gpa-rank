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
        $facultyId = $this->input('faculty_id');

        return [
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id'],
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('prodis', 'nama')
                    ->where(fn ($query) => $facultyId
                        ? $query->where('faculty_id', $facultyId)
                        : $query->whereNull('faculty_id'))
                    ->ignore($prodiId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'faculty_id.exists' => 'Fakultas yang dipilih tidak valid.',
            'nama.required' => 'Nama program studi wajib diisi.',
            'nama.max' => 'Nama program studi maksimal 100 karakter.',
            'nama.unique' => 'Program studi dengan nama tersebut sudah terdaftar pada fakultas ini.',
        ];
    }
}
