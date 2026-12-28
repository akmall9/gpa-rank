<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\Prodi;
use App\Models\University;
use Illuminate\Database\Seeder;

class ProdiSeeder extends Seeder
{
    public function run(): void
    {
        $ums = University::firstOrCreate(
            ['nama' => 'Universitas Muhammadiyah Surakarta'],
            ['singkatan' => 'UMS']
        );

        $fkiUms = Faculty::firstOrCreate([
            'university_id' => $ums->id,
            'nama' => 'Fakultas Komunikasi dan Informatika',
        ]);

        $febUms = Faculty::firstOrCreate([
            'university_id' => $ums->id,
            'nama' => 'Fakultas Ekonomi dan Bisnis',
        ]);

        // Pertahankan 3 prodi awal UMS sebagai entri pertama untuk kompatibilitas UserSeeder
        $this->seedProdi($fkiUms, 'Teknik Informatika');
        $this->seedProdi($fkiUms, 'Sistem Informasi');
        $this->seedProdi($febUms, 'Manajemen');

        // Contoh lintas universitas & lintas fakultas
        $ugm = University::firstOrCreate(
            ['nama' => 'Universitas Gadjah Mada'],
            ['singkatan' => 'UGM']
        );

        $fmipaUgm = Faculty::firstOrCreate([
            'university_id' => $ugm->id,
            'nama' => 'Fakultas MIPA',
        ]);

        $this->seedProdi($fmipaUgm, 'Ilmu Komputer');
        $this->seedProdi($fmipaUgm, 'Teknik Informatika');

        $uns = University::firstOrCreate(
            ['nama' => 'Universitas Sebelas Maret'],
            ['singkatan' => 'UNS']
        );

        $fatisdaUns = Faculty::firstOrCreate([
            'university_id' => $uns->id,
            'nama' => 'Fakultas Teknologi Informasi dan Sains Data',
        ]);

        $this->seedProdi($fatisdaUns, 'Informatika');
        $this->seedProdi($fatisdaUns, 'Sains Data');
    }

    private function seedProdi(Faculty $faculty, string $nama): void
    {
        $existingUnassigned = Prodi::whereNull('faculty_id')
            ->where('nama', $nama)
            ->first();

        if ($existingUnassigned) {
            $existingUnassigned->update(['faculty_id' => $faculty->id]);

            return;
        }

        Prodi::firstOrCreate([
            'faculty_id' => $faculty->id,
            'nama' => $nama,
        ]);
    }
}
