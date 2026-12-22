<?php

namespace App\Http\Requests;

use App\Models\Contribution;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContributionRequest extends FormRequest
{
    /** @var array<int, string> */
    public const VALID_KATEGORI = [
        Contribution::KATEGORI_LOMBA,
        Contribution::KATEGORI_SERTIFIKASI,
        Contribution::KATEGORI_ORGANISASI,
        Contribution::KATEGORI_PUBLIKASI,
    ];

    /** @var array<int, string> */
    public const VALID_TINGKAT = [
        Contribution::TINGKAT_KAMPUS,
        Contribution::TINGKAT_NASIONAL,
        Contribution::TINGKAT_INTERNASIONAL,
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $buktiRule = $this->isMethod('post') ? 'required' : 'nullable';

        return [
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', Rule::in(self::VALID_KATEGORI)],
            'tingkat' => ['required', 'string', Rule::in(self::VALID_TINGKAT)],
            'bukti' => [$buktiRule, 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul kontribusi wajib diisi.',
            'judul.max' => 'Judul kontribusi maksimal 150 karakter.',
            'kategori.in' => 'Kategori kontribusi tidak valid.',
            'tingkat.in' => 'Tingkat kontribusi tidak valid.',
            'bukti.required' => 'Dokumen bukti kontribusi wajib diunggah.',
            'bukti.mimes' => 'Format bukti harus PDF, JPG, JPEG, atau PNG.',
            'bukti.max' => 'Ukuran file bukti maksimal 2 MB.',
        ];
    }
}
