<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacultyRequest extends FormRequest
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
        $facultyId = $this->route('faculty')?->id;
        $universityId = $this->user()?->isCampusAdmin()
            ? $this->user()->university_id
            : $this->input('university_id');

        return [
            'university_id' => ['required', 'integer', 'exists:universities,id'],
            'nama' => [
                'required',
                'string',
                'max:150',
                Rule::unique('faculties', 'nama')
                    ->where('university_id', $universityId)
                    ->ignore($facultyId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'university_id.required' => 'Universitas wajib dipilih.',
            'nama.required' => 'Nama fakultas wajib diisi.',
            'nama.unique' => 'Fakultas dengan nama tersebut sudah ada di universitas ini.',
        ];
    }
}
