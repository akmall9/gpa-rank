<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SemesterTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_dapat_crud_semester_dan_unik_per_user(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $this->actingAs($mahasiswa)
            ->get(route('semesters.index'))
            ->assertOk();

        $this->actingAs($mahasiswa)
            ->post(route('semesters.store'), ['semester_ke' => 1])
            ->assertRedirect();

        $semester = Semester::where('user_id', $mahasiswa->id)->where('semester_ke', 1)->firstOrFail();
        $this->assertSame(Semester::STATUS_DRAFT, $semester->status);

        // Duplikat semester_ke untuk user yang sama ditolak
        $this->actingAs($mahasiswa)
            ->post(route('semesters.store'), ['semester_ke' => 1])
            ->assertSessionHasErrors('semester_ke');

        // User lain boleh memiliki semester_ke yang sama
        $mahasiswaLain = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $this->actingAs($mahasiswaLain)
            ->post(route('semesters.store'), ['semester_ke' => 1])
            ->assertRedirect();

        // Update semester_ke milik sendiri saat draft
        $this->actingAs($mahasiswa)
            ->put(route('semesters.update', $semester), ['semester_ke' => 2])
            ->assertRedirect(route('semesters.show', $semester));

        $this->assertSame(2, $semester->refresh()->semester_ke);

        // Hapus semester milik sendiri saat draft
        $this->actingAs($mahasiswa)
            ->delete(route('semesters.destroy', $semester))
            ->assertRedirect(route('semesters.index'));

        $this->assertDatabaseMissing('semesters', ['id' => $semester->id]);
    }

    public function test_mahasiswa_lain_ditolak_mengakses_atau_mengubah_semester(): void
    {
        $pemilik = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $orangLain = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $semester = $pemilik->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_DRAFT,
        ]);

        $this->actingAs($orangLain)->get(route('semesters.show', $semester))->assertForbidden();
        $this->actingAs($orangLain)->get(route('semesters.edit', $semester))->assertForbidden();
        $this->actingAs($orangLain)->put(route('semesters.update', $semester), ['semester_ke' => 3])->assertForbidden();
        $this->actingAs($orangLain)->delete(route('semesters.destroy', $semester))->assertForbidden();
        $this->actingAs($orangLain)->post(route('semesters.submit', $semester))->assertForbidden();
    }

    public function test_upload_dan_download_khs_private_terotorisasi(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $pemilik = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $orangLain = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $semester = $pemilik->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_DRAFT,
        ]);

        $file1 = UploadedFile::fake()->create('khs-awal.pdf', 150, 'application/pdf');
        $this->actingAs($pemilik)
            ->post(route('semesters.khs.upload', $semester), ['khs' => $file1])
            ->assertRedirect(route('semesters.show', $semester));

        $oldPath = $semester->refresh()->khs_path;
        $this->assertNotNull($oldPath);
        $this->assertStringStartsWith("khs/{$pemilik->id}/semester-1-", $oldPath);
        Storage::disk('local')->assertExists($oldPath);
        $this->assertEmpty(Storage::disk('public')->allFiles());

        // Ganti KHS harus menghapus file lama
        $file2 = UploadedFile::fake()->create('khs-baru.pdf', 200, 'application/pdf');
        $this->actingAs($pemilik)
            ->post(route('semesters.khs.upload', $semester), ['khs' => $file2])
            ->assertRedirect(route('semesters.show', $semester));

        $newPath = $semester->refresh()->khs_path;
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($newPath);

        // Pemilik dan admin boleh download; mahasiswa lain 403
        $this->actingAs($pemilik)->get(route('semesters.khs.download', $semester))->assertOk();
        $this->actingAs($admin)->get(route('semesters.khs.download', $semester))->assertOk();
        $this->actingAs($orangLain)->get(route('semesters.khs.download', $semester))->assertForbidden();
    }

    public function test_download_khs_mengembalikan_404_jika_belum_diunggah(): void
    {
        Storage::fake('local');

        $pemilik = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $semester = $pemilik->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_DRAFT,
        ]);

        $this->actingAs($pemilik)
            ->get(route('semesters.khs.download', $semester))
            ->assertNotFound();
    }

    public function test_submit_verifikasi_wajib_mk_dan_khs_serta_reset_catatan(): void
    {
        Storage::fake('local');

        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $semester = $mahasiswa->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_REJECTED,
            'catatan_verifikator' => 'KHS buram',
        ]);

        // Gagal tanpa MK
        $this->actingAs($mahasiswa)
            ->post(route('semesters.submit', $semester))
            ->assertSessionHas('error');
        $this->assertSame(Semester::STATUS_REJECTED, $semester->refresh()->status);

        // Tambah MK, masih gagal tanpa KHS
        $semester->courseGrades()->create(['nama_mk' => 'Basis Data', 'sks' => 3, 'nilai' => 'A']);
        $this->actingAs($mahasiswa)
            ->post(route('semesters.submit', $semester))
            ->assertSessionHas('error');
        $this->assertSame(Semester::STATUS_REJECTED, $semester->refresh()->status);

        // Upload KHS lalu ajukan ulang -> pending dan catatan dikosongkan
        $file = UploadedFile::fake()->create('khs.pdf', 120, 'application/pdf');
        $this->actingAs($mahasiswa)
            ->post(route('semesters.khs.upload', $semester), ['khs' => $file]);

        $this->actingAs($mahasiswa)
            ->post(route('semesters.submit', $semester))
            ->assertSessionHas('success');

        $semester->refresh();
        $this->assertSame(Semester::STATUS_PENDING, $semester->status);
        $this->assertNull($semester->catatan_verifikator);
    }

    public function test_tidak_bisa_edit_upload_atau_hapus_saat_pending_atau_approved(): void
    {
        Storage::fake('local');

        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $file = UploadedFile::fake()->create('khs.pdf', 120, 'application/pdf');

        foreach ([Semester::STATUS_PENDING, Semester::STATUS_APPROVED] as $idx => $status) {
            $semester = $mahasiswa->semesters()->create([
                'semester_ke' => $idx + 1,
                'status' => $status,
            ]);

            $this->actingAs($mahasiswa)->put(route('semesters.update', $semester), ['semester_ke' => 10])->assertForbidden();
            $this->actingAs($mahasiswa)->delete(route('semesters.destroy', $semester))->assertForbidden();
            $this->actingAs($mahasiswa)->post(route('semesters.khs.upload', $semester), ['khs' => $file])->assertForbidden();
            $this->actingAs($mahasiswa)->post(route('semesters.submit', $semester))->assertForbidden();
        }
    }

    public function test_admin_ditolak_mengakses_route_khusus_mahasiswa(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('semesters.index'))->assertForbidden();
    }

    public function test_ringkasan_ipk_kumulatif_dan_checklist_kesiapan_verifikasi_tampil(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $sem1 = $mahasiswa->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_APPROVED,
        ]);
        $sem1->courseGrades()->create(['nama_mk' => 'Algoritma', 'sks' => 4, 'nilai' => 'A']);

        $sem2 = $mahasiswa->semesters()->create([
            'semester_ke' => 2,
            'status' => Semester::STATUS_DRAFT,
        ]);
        $sem2->courseGrades()->create(['nama_mk' => 'Jaringan', 'sks' => 3, 'nilai' => 'AB']);

        $this->actingAs($mahasiswa)
            ->get(route('semesters.index'))
            ->assertOk()
            ->assertSee('IPK Kumulatif (Approved)')
            ->assertSee('4.00');

        $this->actingAs($mahasiswa)
            ->get(route('semesters.show', $sem2))
            ->assertOk()
            ->assertSee('Minimal 1 mata kuliah tercatat')
            ->assertSee('Dokumen KHS sudah diunggah');

        // Transkrip cetak hanya menampilkan semester approved (sem1), bukan draft (sem2)
        $this->actingAs($mahasiswa)
            ->get(route('semesters.transcript'))
            ->assertOk()
            ->assertSee('Transkrip Akademik Terverifikasi')
            ->assertSee('Algoritma')
            ->assertDontSee('Jaringan');
    }

    public function test_khs_dapat_dipratinjau_inline_hanya_oleh_pemilik_dan_admin(): void
    {
        Storage::fake('local');

        $pemilik = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $orangLain = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $path = "khs/{$pemilik->id}/semester-1-test.pdf";
        Storage::disk('local')->put($path, 'isi-khs');

        $semester = $pemilik->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_DRAFT,
            'khs_path' => $path,
        ]);

        $this->actingAs($pemilik)->get(route('semesters.khs.download', [$semester, 'inline' => 1]))->assertOk();
        $this->actingAs($admin)->get(route('semesters.khs.download', [$semester, 'inline' => 1]))->assertOk();
        $this->actingAs($orangLain)->get(route('semesters.khs.download', [$semester, 'inline' => 1]))->assertForbidden();
    }

    public function test_admin_kampus_hanya_dapat_mengunduh_khs_mahasiswa_kampusnya_sendiri(): void
    {
        Storage::fake('local');

        $ums = University::create(['nama' => 'Universitas Muhammadiyah Surakarta', 'singkatan' => 'UMS']);
        $ugm = University::create(['nama' => 'Universitas Gadjah Mada', 'singkatan' => 'UGM']);

        $fkiUms = Faculty::create(['university_id' => $ums->id, 'nama' => 'FKI']);
        $fmipaUgm = Faculty::create(['university_id' => $ugm->id, 'nama' => 'FMIPA']);

        $prodiUms = Prodi::create(['faculty_id' => $fkiUms->id, 'nama' => 'Teknik Informatika']);
        $prodiUgm = Prodi::create(['faculty_id' => $fmipaUgm->id, 'nama' => 'Teknik Informatika']);

        $adminUms = User::factory()->create(['role' => User::ROLE_ADMIN, 'university_id' => $ums->id]);
        $mhsUms = User::factory()->create(['role' => User::ROLE_MAHASISWA, 'prodi_id' => $prodiUms->id]);
        $mhsUgm = User::factory()->create(['role' => User::ROLE_MAHASISWA, 'prodi_id' => $prodiUgm->id]);

        $khsUms = "khs/{$mhsUms->id}/sem1.pdf";
        $khsUgm = "khs/{$mhsUgm->id}/sem1.pdf";
        Storage::disk('local')->put($khsUms, 'khs-ums');
        Storage::disk('local')->put($khsUgm, 'khs-ugm');

        $semUms = $mhsUms->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_PENDING, 'khs_path' => $khsUms]);
        $semUgm = $mhsUgm->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_PENDING, 'khs_path' => $khsUgm]);

        $this->actingAs($adminUms)->get(route('semesters.khs.download', $semUms))->assertOk();
        $this->actingAs($adminUms)->get(route('semesters.khs.download', $semUgm))->assertForbidden();
    }
}
