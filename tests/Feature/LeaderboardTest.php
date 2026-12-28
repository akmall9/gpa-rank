<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Faculty;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\University;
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

    public function test_sortir_komponen_kontribusi_dan_perbandingan_antar_prodi(): void
    {
        $ti = Prodi::create(['nama' => 'Teknik Informatika']);
        $si = Prodi::create(['nama' => 'Sistem Informasi']);

        // mhsAkademik unggul akademik, kontribusi 0
        $mhsAkademik = User::factory()->create([
            'name' => 'Raka Akademik',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $ti->id,
            'tampil_publik' => true,
        ]);
        $semA = $mhsAkademik->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_APPROVED]);
        $semA->courseGrades()->create(['nama_mk' => 'MK', 'sks' => 4, 'nilai' => 'A']);

        // mhsKontribusi unggul kontribusi (internasional = 50), akademik lebih rendah
        $mhsKontribusi = User::factory()->create([
            'name' => 'Nadia Kontribusi',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $ti->id,
            'tampil_publik' => true,
        ]);
        $semK = $mhsKontribusi->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_APPROVED]);
        $semK->courseGrades()->create(['nama_mk' => 'MK', 'sks' => 4, 'nilai' => 'C']);
        $mhsKontribusi->contributions()->create([
            'judul' => 'Juara Internasional',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_INTERNASIONAL,
            'bukti_path' => 'contributions/1/inter.pdf',
            'status' => Contribution::STATUS_APPROVED,
        ]);

        // Tambah 1 mahasiswa di SI agar perbandingan antar-prodi muncul
        User::factory()->create([
            'name' => 'Rina SI',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $si->id,
            'tampil_publik' => true,
        ]);

        // Sort berdasarkan kontribusi -> Nadia Kontribusi harus tampil lebih dulu
        $this->get(route('leaderboard.index', ['prodi_id' => $ti->id, 'sort' => 'kontribusi']))
            ->assertOk()
            ->assertSeeInOrder(['Nadia Kontribusi', 'Raka Akademik'])
            ->assertSee('Ringkasan Perbandingan Antar-Prodi');
    }

    public function test_halaman_share_kartu_rank_hanya_terbuka_untuk_mahasiswa_publik_berprodi(): void
    {
        $ti = Prodi::create(['nama' => 'Teknik Informatika']);

        $publik = User::factory()->create([
            'name' => 'Farhan Publik',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $ti->id,
            'angkatan' => 2024,
            'tampil_publik' => true,
        ]);
        $sem = $publik->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_APPROVED]);
        $sem->courseGrades()->create(['nama_mk' => 'Algoritma', 'sks' => 4, 'nilai' => 'A']);

        $privat = User::factory()->create([
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $ti->id,
            'tampil_publik' => false,
        ]);

        $tanpaProdi = User::factory()->create([
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => null,
            'tampil_publik' => true,
        ]);

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'prodi_id' => $ti->id,
            'tampil_publik' => true,
        ]);

        // Publik berprodi bisa diakses tamu lengkap dengan tombol ekspor PNG Story 9:16 & sosmed
        $this->get(route('leaderboard.share', $publik))
            ->assertOk()
            ->assertSee('Farhan Publik')
            ->assertSee('#1')
            ->assertSee('Ekspor Gambar PNG')
            ->assertSee('Instagram Story (9:16')
            ->assertSee('Instagram Feed (4:5')
            ->assertSee('Bagikan ke Sosial Media');

        // Privat, tanpa prodi, dan admin wajib 404 (privasi terjaga)
        $this->get(route('leaderboard.share', $privat))->assertNotFound();
        $this->get(route('leaderboard.share', $tanpaProdi))->assertNotFound();
        $this->get(route('leaderboard.share', $admin))->assertNotFound();
    }

    public function test_leaderboard_mendukung_cakupan_fakultas_dan_universitas_lintas_kampus(): void
    {
        $ums = University::create(['nama' => 'Universitas Muhammadiyah Surakarta', 'singkatan' => 'UMS']);
        $ugm = University::create(['nama' => 'Universitas Gadjah Mada', 'singkatan' => 'UGM']);

        $fkiUms = Faculty::create(['university_id' => $ums->id, 'nama' => 'FKI']);
        $febUms = Faculty::create(['university_id' => $ums->id, 'nama' => 'FEB']);
        $fmipaUgm = Faculty::create(['university_id' => $ugm->id, 'nama' => 'FMIPA']);

        $tiUms = Prodi::create(['faculty_id' => $fkiUms->id, 'nama' => 'Teknik Informatika']);
        $siUms = Prodi::create(['faculty_id' => $fkiUms->id, 'nama' => 'Sistem Informasi']);
        $mnjUms = Prodi::create(['faculty_id' => $febUms->id, 'nama' => 'Manajemen']);
        $tiUgm = Prodi::create(['faculty_id' => $fmipaUgm->id, 'nama' => 'Teknik Informatika']);

        User::factory()->create(['name' => 'Mhs TI UMS', 'role' => User::ROLE_MAHASISWA, 'prodi_id' => $tiUms->id, 'tampil_publik' => true]);
        User::factory()->create(['name' => 'Mhs SI UMS', 'role' => User::ROLE_MAHASISWA, 'prodi_id' => $siUms->id, 'tampil_publik' => true]);
        User::factory()->create(['name' => 'Mhs FEB UMS', 'role' => User::ROLE_MAHASISWA, 'prodi_id' => $mnjUms->id, 'tampil_publik' => true]);
        User::factory()->create(['name' => 'Mhs TI UGM', 'role' => User::ROLE_MAHASISWA, 'prodi_id' => $tiUgm->id, 'tampil_publik' => true]);

        // Scope fakultas FKI UMS -> tampilkan TI & SI UMS saja, bukan FEB UMS / TI UGM
        $this->get(route('leaderboard.index', ['scope' => 'fakultas', 'university_id' => $ums->id, 'faculty_id' => $fkiUms->id]))
            ->assertOk()
            ->assertSee('Mhs TI UMS')
            ->assertSee('Mhs SI UMS')
            ->assertDontSee('Mhs FEB UMS')
            ->assertDontSee('Mhs TI UGM');

        // Scope universitas UMS -> tampilkan semua fakultas UMS (FKI & FEB), bukan UGM
        $this->get(route('leaderboard.index', ['scope' => 'universitas', 'university_id' => $ums->id]))
            ->assertOk()
            ->assertSee('Mhs TI UMS')
            ->assertSee('Mhs SI UMS')
            ->assertSee('Mhs FEB UMS')
            ->assertDontSee('Mhs TI UGM');
    }
}
