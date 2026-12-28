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

    public function test_pencarian_filter_angkatan_tier_dan_posisi_kamu_pada_leaderboard(): void
    {
        $ti = Prodi::create(['nama' => 'Teknik Informatika']);

        $mhs1 = User::factory()->create([
            'name' => 'Andi Angkatan 2024',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $ti->id,
            'tampil_publik' => true,
            'angkatan' => 2024,
        ]);
        $sem1 = $mhs1->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_APPROVED]);
        $sem1->courseGrades()->create(['nama_mk' => 'MK', 'sks' => 4, 'nilai' => 'A']);

        $mhs2 = User::factory()->create([
            'name' => 'Dewi Angkatan 2023',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $ti->id,
            'tampil_publik' => true,
            'angkatan' => 2023,
        ]);
        $sem2 = $mhs2->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_APPROVED]);
        $sem2->courseGrades()->create(['nama_mk' => 'MK', 'sks' => 4, 'nilai' => 'C']);

        // Filter angkatan 2024 + pencarian
        $this->get(route('leaderboard.index', ['prodi_id' => $ti->id, 'angkatan' => 2024, 'q' => 'Andi']))
            ->assertOk()
            ->assertSee('Andi Angkatan 2024')
            ->assertDontSee('Dewi Angkatan 2023');

        // Login sebagai mhs2 -> melihat kartu posisi #2 dan selisih poin ke #1
        $this->actingAs($mhs2)
            ->get(route('leaderboard.index', ['prodi_id' => $ti->id]))
            ->assertOk()
            ->assertSee('Posisi Kamu')
            ->assertSee('#2')
            ->assertSee('Selisih +');
    }
}
