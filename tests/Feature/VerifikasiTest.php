<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_ditolak_mengakses_panel_dan_aksi_verifikasi_admin(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $semester = $mahasiswa->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_PENDING]);
        $contribution = $mahasiswa->contributions()->create([
            'judul' => 'Lomba Kampus',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_KAMPUS,
            'bukti_path' => 'contributions/1/a.pdf',
            'status' => Contribution::STATUS_PENDING,
        ]);

        $this->actingAs($mahasiswa)->get(route('admin.verifikasi.index'))->assertForbidden();
        $this->actingAs($mahasiswa)
            ->patch(route('admin.verifikasi.semester', $semester), ['status' => 'approved'])
            ->assertForbidden();
        $this->actingAs($mahasiswa)
            ->patch(route('admin.verifikasi.contribution', $contribution), ['status' => 'approved'])
            ->assertForbidden();
    }

    public function test_admin_dapat_approve_dan_reject_semester_serta_kontribusi(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $semester = $mahasiswa->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_PENDING,
        ]);

        $contribution = $mahasiswa->contributions()->create([
            'judul' => 'Publikasi Jurnal',
            'kategori' => Contribution::KATEGORI_PUBLIKASI,
            'tingkat' => Contribution::TINGKAT_INTERNASIONAL,
            'bukti_path' => 'contributions/1/jurnal.pdf',
            'status' => Contribution::STATUS_PENDING,
        ]);

        // Approve semester
        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.semester', $semester), [
                'status' => 'approved',
                'catatan_verifikator' => 'Sesuai KHS asli.',
            ])
            ->assertRedirect(route('admin.verifikasi.index'));

        $semester->refresh();
        $this->assertSame(Semester::STATUS_APPROVED, $semester->status);
        $this->assertSame('Sesuai KHS asli.', $semester->catatan_verifikator);

        // Reject kontribusi tanpa catatan harus gagal validasi
        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.contribution', $contribution), [
                'status' => 'rejected',
                'catatan_verifikator' => '',
            ])
            ->assertSessionHasErrors('catatan_verifikator');

        // Reject kontribusi dengan catatan berhasil
        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.contribution', $contribution), [
                'status' => 'rejected',
                'catatan_verifikator' => 'Nama penulis tidak tercantum di bukti.',
            ])
            ->assertRedirect(route('admin.verifikasi.index'));

        $contribution->refresh();
        $this->assertSame(Contribution::STATUS_REJECTED, $contribution->status);
        $this->assertSame('Nama penulis tidak tercantum di bukti.', $contribution->catatan_verifikator);
    }

    public function test_flag_validasi_otomatis_muncul_untuk_anomali_sks_dan_file_hilang(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        // Semester 1 dengan IPS rendah (E = 0.00) untuk memicu lonjakan IPS di semester 2
        $sem1 = $mahasiswa->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_APPROVED,
        ]);
        $sem1->courseGrades()->create(['nama_mk' => 'MK Awal', 'sks' => 3, 'nilai' => 'D']);

        // Semester 2 pending tanpa KHS, SKS > 24 (25 SKS), dan lonjakan IPS ekstrem (4.00 - 1.00 = 3.00)
        $sem2 = $mahasiswa->semesters()->create([
            'semester_ke' => 2,
            'status' => Semester::STATUS_PENDING,
            'khs_path' => null,
        ]);
        for ($i = 1; $i <= 5; $i++) {
            $sem2->courseGrades()->create(['nama_mk' => "MK {$i}", 'sks' => 5, 'nilai' => 'A']);
        }

        // Kontribusi dengan file bukti hilang di disk local
        $mahasiswa->contributions()->create([
            'judul' => 'Kontribusi Tanpa File',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_KAMPUS,
            'bukti_path' => 'contributions/99/tidak-ada.pdf',
            'status' => Contribution::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.verifikasi.index'))
            ->assertOk()
            ->assertSee('KHS belum diunggah')
            ->assertSee('Total SKS tidak wajar (25 SKS)')
            ->assertSee('Lonjakan IPS ekstrem')
            ->assertSee('File bukti tidak ditemukan');
    }

    public function test_filter_status_verifikasi_dan_flag_belum_ada_mata_kuliah(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $semesterKosong = $mahasiswa->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_PENDING,
        ]);

        $mahasiswa->contributions()->create([
            'judul' => 'Sertifikasi Cloud Approved',
            'kategori' => Contribution::KATEGORI_SERTIFIKASI,
            'tingkat' => Contribution::TINGKAT_NASIONAL,
            'bukti_path' => 'contributions/1/cloud.pdf',
            'status' => Contribution::STATUS_APPROVED,
        ]);

        $mahasiswa->contributions()->create([
            'judul' => 'Lomba Ditolak',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_KAMPUS,
            'bukti_path' => 'contributions/1/lomba.pdf',
            'status' => Contribution::STATUS_REJECTED,
            'catatan_verifikator' => 'Dokumen tidak valid.',
        ]);

        // Reject semester tanpa catatan harus gagal validasi
        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.semester', $semesterKosong), [
                'status' => 'rejected',
                'catatan_verifikator' => '',
            ])
            ->assertSessionHasErrors('catatan_verifikator');

        // Filter pending menampilkan flag belum ada mata kuliah
        $this->actingAs($admin)
            ->get(route('admin.verifikasi.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Belum ada mata kuliah')
            ->assertDontSee('Sertifikasi Cloud Approved');

        // Filter approved hanya menampilkan data approved
        $this->actingAs($admin)
            ->get(route('admin.verifikasi.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Sertifikasi Cloud Approved')
            ->assertDontSee('Lomba Ditolak');

        // Filter rejected hanya menampilkan data rejected
        $this->actingAs($admin)
            ->get(route('admin.verifikasi.index', ['status' => 'rejected']))
            ->assertOk()
            ->assertSee('Lomba Ditolak')
            ->assertDontSee('Sertifikasi Cloud Approved');
    }
}
