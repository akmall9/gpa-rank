<?php

namespace Tests\Feature;

use App\Models\Prodi;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_dapat_mengakses_leaderboard(): void
    {
        $prodi = Prodi::create(['nama' => 'Teknik Informatika']);

        $this->get(route('leaderboard.index', ['prodi_id' => $prodi->id]))
            ->assertOk()
            ->assertSee('Teknik Informatika');
    }

    public function test_filter_prodi_privasi_role_dan_urutan_skor_descending(): void
    {
        $ti = Prodi::create(['nama' => 'Teknik Informatika']);
        $si = Prodi::create(['nama' => 'Sistem Informasi']);

        // Admin di TI (tidak boleh tampil)
        User::factory()->create([
            'name' => 'Admin Tersembunyi',
            'role' => User::ROLE_ADMIN,
            'prodi_id' => $ti->id,
            'tampil_publik' => true,
        ]);

        // Mahasiswa privat di TI (tidak boleh tampil)
        User::factory()->create([
            'name' => 'Mahasiswa Privat',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $ti->id,
            'tampil_publik' => false,
        ]);

        // Mahasiswa di SI (tidak boleh tampil saat filter TI)
        User::factory()->create([
            'name' => 'Mahasiswa SI',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $si->id,
            'tampil_publik' => true,
        ]);

        // Mahasiswa skor rendah di TI
        $mhsRendah = User::factory()->create([
            'name' => 'Budi Skor Rendah',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $ti->id,
            'tampil_publik' => true,
            'angkatan' => 2023,
        ]);
        $semRendah = $mhsRendah->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_APPROVED]);
        $semRendah->courseGrades()->create(['nama_mk' => 'MK', 'sks' => 3, 'nilai' => 'C']);

        // Mahasiswa skor tinggi di TI
        $mhsTinggi = User::factory()->create([
            'name' => 'Citra Skor Tinggi',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $ti->id,
            'tampil_publik' => true,
            'angkatan' => 2024,
        ]);
        $semTinggi = $mhsTinggi->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_APPROVED]);
        $semTinggi->courseGrades()->create(['nama_mk' => 'MK', 'sks' => 3, 'nilai' => 'A']);

        $response = $this->get(route('leaderboard.index', ['prodi_id' => $ti->id]));

        $response->assertOk()
            ->assertSeeInOrder(['Citra Skor Tinggi', 'Budi Skor Rendah'])
            ->assertDontSee('Admin Tersembunyi')
            ->assertDontSee('Mahasiswa Privat')
            ->assertDontSee('Mahasiswa SI');
    }
}
