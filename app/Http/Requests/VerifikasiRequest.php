<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifikasiRequest extends FormRequest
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
        return [
            'status' => ['required', 'string', Rule::in(['approved', 'rejected'])],
            'catatan_verifikator' => ['nullable', 'string', 'max:1000', 'required_if:status,rejected'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Keputusan verifikasi wajib dipilih.',
            'status.in' => 'Status verifikasi harus approved atau rejected.',
            'catatan_verifikator.required_if' => 'Catatan verifikator wajib diisi jika pengajuan ditolak.',
            'catatan_verifikator.max' => 'Catatan verifikator maksimal 1000 karakter.',
        ];
    }
}
