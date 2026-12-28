<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Faculty;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\University;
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

    public function test_admin_dapat_filter_prodi_cari_flagged_dan_export_csv_rekap(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $prodiA = Prodi::create(['nama' => 'Teknik Informatika']);
        $prodiB = Prodi::create(['nama' => 'Sistem Informasi']);

        $mhsA = User::factory()->create([
            'name' => 'Budi Informatika',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $prodiA->id,
            'angkatan' => 2024,
        ]);
        $mhsB = User::factory()->create([
            'name' => 'Siti Sistem',
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $prodiB->id,
            'angkatan' => 2023,
        ]);

        // mhsA punya kontribusi valid (tanpa flag)
        $validPath = "contributions/{$mhsA->id}/ok.pdf";
        Storage::disk('local')->put($validPath, 'ok');
        $mhsA->contributions()->create([
            'judul' => 'Hackathon Nasional',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_NASIONAL,
            'bukti_path' => $validPath,
            'status' => Contribution::STATUS_PENDING,
        ]);

        // mhsB punya kontribusi dengan file hilang (punya flag)
        $mhsB->contributions()->create([
            'judul' => 'Sertifikat Hilang',
            'kategori' => Contribution::KATEGORI_SERTIFIKASI,
            'tingkat' => Contribution::TINGKAT_KAMPUS,
            'bukti_path' => "contributions/{$mhsB->id}/missing.pdf",
            'status' => Contribution::STATUS_PENDING,
        ]);

        // Filter berdasarkan prodi
        $this->actingAs($admin)
            ->get(route('admin.verifikasi.index', ['prodi_id' => $prodiA->id]))
            ->assertOk()
            ->assertSee('Hackathon Nasional')
            ->assertDontSee('Sertifikat Hilang');

        // Filter flagged=1 hanya menampilkan pengajuan yang punya flag
        $this->actingAs($admin)
            ->get(route('admin.verifikasi.index', ['flagged' => 1]))
            ->assertOk()
            ->assertSee('Sertifikat Hilang')
            ->assertDontSee('Hackathon Nasional');

        // Export CSV hanya boleh untuk admin
        $this->actingAs($mhsA)->get(route('admin.verifikasi.export'))->assertForbidden();

        $csvResponse = $this->actingAs($admin)->get(route('admin.verifikasi.export'));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('Budi Informatika', $csvContent);
        $this->assertStringContainsString('Siti Sistem', $csvContent);
        $this->assertStringContainsString('Skor Total', $csvContent);
    }

    public function test_bulk_approve_hanya_menyetujui_pengajuan_pending_tanpa_flag(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        // Semester bersih (punya KHS valid + MK + SKS normal)
        $khsPath = "khs/{$mahasiswa->id}/sem1.pdf";
        Storage::disk('local')->put($khsPath, 'khs-valid');
        $cleanSem = $mahasiswa->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_PENDING,
            'khs_path' => $khsPath,
        ]);
        $cleanSem->courseGrades()->create(['nama_mk' => 'Algoritma', 'sks' => 3, 'nilai' => 'A']);

        // Semester bermasalah (tanpa KHS & tanpa MK)
        $flaggedSem = $mahasiswa->semesters()->create([
            'semester_ke' => 2,
            'status' => Semester::STATUS_PENDING,
            'khs_path' => null,
        ]);

        // Kontribusi bersih
        $buktiPath = "contributions/{$mahasiswa->id}/clean.pdf";
        Storage::disk('local')->put($buktiPath, 'bukti-valid');
        $cleanContrib = $mahasiswa->contributions()->create([
            'judul' => 'Kontribusi Bersih',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_KAMPUS,
            'bukti_path' => $buktiPath,
            'status' => Contribution::STATUS_PENDING,
        ]);

        // Kontribusi file hilang
        $flaggedContrib = $mahasiswa->contributions()->create([
            'judul' => 'Kontribusi Bermasalah',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_KAMPUS,
            'bukti_path' => "contributions/{$mahasiswa->id}/missing.pdf",
            'status' => Contribution::STATUS_PENDING,
        ]);

        // Mahasiswa ditolak
        $this->actingAs($mahasiswa)->post(route('admin.verifikasi.bulk-approve'))->assertForbidden();

        // Admin bulk approve -> hanya yang bersih menjadi approved
        $this->actingAs($admin)
            ->post(route('admin.verifikasi.bulk-approve'))
            ->assertRedirect(route('admin.verifikasi.index'))
            ->assertSessionHas('success');

        $this->assertSame(Semester::STATUS_APPROVED, $cleanSem->fresh()->status);
        $this->assertSame(Semester::STATUS_PENDING, $flaggedSem->fresh()->status);
        $this->assertSame(Contribution::STATUS_APPROVED, $cleanContrib->fresh()->status);
        $this->assertSame(Contribution::STATUS_PENDING, $flaggedContrib->fresh()->status);
    }

    public function test_admin_kampus_hanya_dapat_memverifikasi_dan_melihat_bukti_kampusnya_sendiri(): void
    {
        Storage::fake('local');

        $ums = University::create(['nama' => 'Universitas Muhammadiyah Surakarta', 'singkatan' => 'UMS']);
        $ugm = University::create(['nama' => 'Universitas Gadjah Mada', 'singkatan' => 'UGM']);

        $fkiUms = Faculty::create(['university_id' => $ums->id, 'nama' => 'FKI']);
        $fmipaUgm = Faculty::create(['university_id' => $ugm->id, 'nama' => 'FMIPA']);

        $prodiUms = Prodi::create(['faculty_id' => $fkiUms->id, 'nama' => 'Teknik Informatika']);
        $prodiUgm = Prodi::create(['faculty_id' => $fmipaUgm->id, 'nama' => 'Teknik Informatika']);

        $adminUms = User::factory()->create(['role' => User::ROLE_ADMIN, 'university_id' => $ums->id]);
        $mhsUms = User::factory()->create(['name' => 'Mahasiswa UMS', 'role' => User::ROLE_MAHASISWA, 'prodi_id' => $prodiUms->id]);
        $mhsUgm = User::factory()->create(['name' => 'Mahasiswa UGM', 'role' => User::ROLE_MAHASISWA, 'prodi_id' => $prodiUgm->id]);

        $semUms = $mhsUms->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_PENDING]);
        $semUgm = $mhsUgm->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_PENDING]);

        $buktiUmsPath = "contributions/{$mhsUms->id}/ums.pdf";
        $buktiUgmPath = "contributions/{$mhsUgm->id}/ugm.pdf";
        Storage::disk('local')->put($buktiUmsPath, 'ums');
        Storage::disk('local')->put($buktiUgmPath, 'ugm');

        $ktrUms = $mhsUms->contributions()->create([
            'judul' => 'Prestasi UMS',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_NASIONAL,
            'bukti_path' => $buktiUmsPath,
            'status' => Contribution::STATUS_PENDING,
        ]);

        $ktrUgm = $mhsUgm->contributions()->create([
            'judul' => 'Prestasi UGM',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_NASIONAL,
            'bukti_path' => $buktiUgmPath,
            'status' => Contribution::STATUS_PENDING,
        ]);

        // Admin UMS hanya melihat antrean UMS
        $this->actingAs($adminUms)
            ->get(route('admin.verifikasi.index'))
            ->assertOk()
            ->assertSee('Mahasiswa UMS')
            ->assertSee('Prestasi UMS')
            ->assertDontSee('Mahasiswa UGM')
            ->assertDontSee('Prestasi UGM');

        // Admin UMS boleh approve & download bukti UMS
        $this->actingAs($adminUms)->get(route('contributions.bukti.download', $ktrUms))->assertOk();
        $this->actingAs($adminUms)
            ->patch(route('admin.verifikasi.semester', $semUms), ['status' => 'approved'])
            ->assertRedirect(route('admin.verifikasi.index'));

        // Admin UMS ditolak (403) memverifikasi atau mengunduh bukti milik UGM
        $this->actingAs($adminUms)->get(route('contributions.bukti.download', $ktrUgm))->assertForbidden();
        $this->actingAs($adminUms)
            ->patch(route('admin.verifikasi.semester', $semUgm), ['status' => 'approved'])
            ->assertForbidden();
        $this->actingAs($adminUms)
            ->patch(route('admin.verifikasi.contribution', $ktrUgm), ['status' => 'approved'])
            ->assertForbidden();
    }
}
