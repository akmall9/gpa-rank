<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseGradeRequest extends FormRequest
{
    /**
     * Daftar huruf mutu yang valid sesuai kontrak GPA Rank.
     *
     * @var array<int, string>
     */
    public const VALID_GRADES = ['A', 'AB', 'B', 'BC', 'C', 'D', 'E'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_mk' => ['required', 'string', 'max:120'],
            'sks' => ['required', 'integer', 'min:1', 'max:6'],
            'nilai' => ['required', Rule::in(self::VALID_GRADES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_mk.required' => 'Nama mata kuliah wajib diisi.',
            'sks.min' => 'Jumlah SKS minimal 1.',
            'sks.max' => 'Jumlah SKS maksimal 6.',
            'nilai.in' => 'Nilai huruf mutu harus salah satu dari A, AB, B, BC, C, D, atau E.',
        ];
    }
}
