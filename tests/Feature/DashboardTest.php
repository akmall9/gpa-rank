<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_mahasiswa_melihat_skor_komposit_tier_dan_ringkasan_verifikasi(): void
    {
        $prodi = Prodi::create(['nama' => 'Teknik Informatika']);
        $mahasiswa = User::factory()->create([
            'name' => 'Ahsanu Mahasiswa',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $prodi->id,
            'angkatan' => 2024,
        ]);

        $sem1 = $mahasiswa->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_APPROVED,
        ]);
        $sem1->courseGrades()->create(['nama_mk' => 'Algoritma', 'sks' => 4, 'nilai' => 'A']);

        $mahasiswa->semesters()->create([
            'semester_ke' => 2,
            'status' => Semester::STATUS_REJECTED,
            'catatan_verifikator' => 'KHS belum terbaca jelas.',
        ]);

        $mahasiswa->contributions()->create([
            'judul' => 'Juara Nasional',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_NASIONAL,
            'bukti_path' => 'contributions/1/sertif.pdf',
            'status' => Contribution::STATUS_APPROVED,
        ]);

        // Akademik=100, Progres=12.5, Konsistensi=50, Kontribusi=25 => Total = 40 + 3.125 + 7.5 + 5 = 55.63 (Silver)
        $this->actingAs($mahasiswa)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ahsanu Mahasiswa')
            ->assertSee('55.63')
            ->assertSee('Silver')
            ->assertSee('#1')
            ->assertSee('Menuju')
            ->assertSee('Gold')
            ->assertSee('Simulator What-If Skor')
            ->assertSee('Perbandingan vs Rata-Rata Prodi')
            ->assertSee('Bagikan & Ekspor Rank ke Sosial Media', false)
            ->assertSee('PNG IG Story (9:16)')
            ->assertSee('PNG IG Feed (4:5)')
            ->assertSee('KHS belum terbaca jelas.');
    }

    public function test_admin_melihat_ringkasan_antrean_pending(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $mahasiswa->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_PENDING,
        ]);

        $mahasiswa->contributions()->create([
            'judul' => 'Menunggu Verifikasi',
            'kategori' => Contribution::KATEGORI_SERTIFIKASI,
            'tingkat' => Contribution::TINGKAT_KAMPUS,
            'bukti_path' => 'contributions/1/a.pdf',
            'status' => Contribution::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Distribusi Tier Mahasiswa')
            ->assertSee('Semester Pending')
            ->assertSee('Kontribusi Pending')
            ->assertSee('Menunggu Verifikasi');
    }
}
