<?php

namespace App\Http\Requests;

use App\Models\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SemesterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $semester = $this->route('semester');
        $semesterId = $semester instanceof Semester ? $semester->id : $semester;

        return [
            'semester_ke' => [
                'required',
                'integer',
                'min:1',
                'max:14',
                Rule::unique('semesters', 'semester_ke')
                    ->where(fn ($query) => $query->where('user_id', $this->user()->id))
                    ->ignore($semesterId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'semester_ke.unique' => 'Semester tersebut sudah pernah ditambahkan.',
            'semester_ke.min' => 'Nomor semester minimal 1.',
            'semester_ke.max' => 'Nomor semester maksimal 14.',
        ];
    }
}
