<?php

namespace Database\Seeders;

use App\Models\Contribution;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ContributionSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            1 => [
                ['judul' => 'Juara 1 Gemastik Nasional', 'kategori' => Contribution::KATEGORI_LOMBA, 'tingkat' => Contribution::TINGKAT_NASIONAL, 'status' => Contribution::STATUS_APPROVED, 'catatan' => null],
                ['judul' => 'Publikasi Konferensi IEEE', 'kategori' => Contribution::KATEGORI_PUBLIKASI, 'tingkat' => Contribution::TINGKAT_INTERNASIONAL, 'status' => Contribution::STATUS_APPROVED, 'catatan' => null],
            ],
            2 => [
                ['judul' => 'Sertifikasi AWS Cloud Practitioner', 'kategori' => Contribution::KATEGORI_SERTIFIKASI, 'tingkat' => Contribution::TINGKAT_INTERNASIONAL, 'status' => Contribution::STATUS_APPROVED, 'catatan' => null],
                ['judul' => 'Pengurus HIMATIF Bidang Riset', 'kategori' => Contribution::KATEGORI_ORGANISASI, 'tingkat' => Contribution::TINGKAT_KAMPUS, 'status' => Contribution::STATUS_PENDING, 'catatan' => null],
            ],
            3 => [
                ['judul' => 'Finalis Hackathon Kampus', 'kategori' => Contribution::KATEGORI_LOMBA, 'tingkat' => Contribution::TINGKAT_KAMPUS, 'status' => Contribution::STATUS_APPROVED, 'catatan' => null],
                ['judul' => 'Sertifikasi UI/UX Nasional', 'kategori' => Contribution::KATEGORI_SERTIFIKASI, 'tingkat' => Contribution::TINGKAT_NASIONAL, 'status' => Contribution::STATUS_PENDING, 'catatan' => null],
            ],
            4 => [
                ['judul' => 'Panitia Seminar Nasional TI', 'kategori' => Contribution::KATEGORI_ORGANISASI, 'tingkat' => Contribution::TINGKAT_NASIONAL, 'status' => Contribution::STATUS_APPROVED, 'catatan' => null],
            ],
            5 => [
                ['judul' => 'Lomba Esai Mahasiswa', 'kategori' => Contribution::KATEGORI_LOMBA, 'tingkat' => Contribution::TINGKAT_KAMPUS, 'status' => Contribution::STATUS_REJECTED, 'catatan' => 'Sertifikat tidak menampilkan nama peserta secara jelas.'],
            ],
        ];

        foreach ($samples as $index => $items) {
            $user = User::where('email', "mhs{$index}@test.com")->first();
            if (! $user) {
                continue;
            }

            foreach ($items as $itemIdx => $item) {
                $path = "contributions/{$user->id}/seed-bukti-{$itemIdx}.pdf";

                if (! Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->put($path, "%PDF-1.4\n% Seed bukti kontribusi GPA Rank\n");
                }

                $user->contributions()->firstOrCreate(
                    ['judul' => $item['judul']],
                    [
                        'kategori' => $item['kategori'],
                        'tingkat' => $item['tingkat'],
                        'bukti_path' => $path,
                        'status' => $item['status'],
                        'catatan_verifikator' => $item['catatan'],
                    ]
                );
            }
        }
    }
}
