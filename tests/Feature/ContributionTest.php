<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_dapat_menambah_kontribusi_dan_bukti_tersimpan_di_disk_local(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $file = UploadedFile::fake()->create('sertifikat.pdf', 256, 'application/pdf');

        $response = $this->actingAs($mahasiswa)->post(route('contributions.store'), [
            'judul' => 'Juara 1 Gemastik',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_NASIONAL,
            'bukti' => $file,
        ]);

        $contribution = Contribution::firstOrFail();

        $response->assertRedirect(route('contributions.show', $contribution));
        $this->assertSame(Contribution::STATUS_PENDING, $contribution->status);
        $this->assertStringStartsWith("contributions/{$mahasiswa->id}/", $contribution->bukti_path);
        Storage::disk('local')->assertExists($contribution->bukti_path);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_edit_kontribusi_rejected_mereset_status_ke_pending_dan_hapus_catatan(): void
    {
        Storage::fake('local');

        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $oldPath = "contributions/{$mahasiswa->id}/lama.pdf";
        Storage::disk('local')->put($oldPath, 'old-content');

        $contribution = $mahasiswa->contributions()->create([
            'judul' => 'Judul Lama',
            'kategori' => Contribution::KATEGORI_SERTIFIKASI,
            'tingkat' => Contribution::TINGKAT_KAMPUS,
            'bukti_path' => $oldPath,
            'status' => Contribution::STATUS_REJECTED,
            'catatan_verifikator' => 'Bukti buram.',
        ]);

        $newFile = UploadedFile::fake()->create('baru.pdf', 120, 'application/pdf');

        $this->actingAs($mahasiswa)
            ->put(route('contributions.update', $contribution), [
                'judul' => 'Judul Baru',
                'kategori' => Contribution::KATEGORI_PUBLIKASI,
                'tingkat' => Contribution::TINGKAT_INTERNASIONAL,
                'bukti' => $newFile,
            ])
            ->assertRedirect(route('contributions.show', $contribution));

        $contribution->refresh();

        $this->assertSame('Judul Baru', $contribution->judul);
        $this->assertSame(Contribution::STATUS_PENDING, $contribution->status);
        $this->assertNull($contribution->catatan_verifikator);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($contribution->bukti_path);
    }

    public function test_mahasiswa_tidak_dapat_mengedit_atau_menghapus_kontribusi_approved_atau_milik_orang_lain(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $other = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $approved = $owner->contributions()->create([
            'judul' => 'Sudah Approved',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_NASIONAL,
            'bukti_path' => "contributions/{$owner->id}/a.pdf",
            'status' => Contribution::STATUS_APPROVED,
        ]);

        $pending = $owner->contributions()->create([
            'judul' => 'Milik Owner',
            'kategori' => Contribution::KATEGORI_ORGANISASI,
            'tingkat' => Contribution::TINGKAT_KAMPUS,
            'bukti_path' => "contributions/{$owner->id}/b.pdf",
            'status' => Contribution::STATUS_PENDING,
        ]);

        // Owner tidak boleh ubah/hapus yang sudah approved
        $this->actingAs($owner)
            ->put(route('contributions.update', $approved), [
                'judul' => 'Coba Ubah',
                'kategori' => Contribution::KATEGORI_LOMBA,
                'tingkat' => Contribution::TINGKAT_NASIONAL,
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('contributions.destroy', $approved))
            ->assertForbidden();

        // Mahasiswa lain tidak boleh lihat/ubah/hapus milik owner
        $this->actingAs($other)->get(route('contributions.show', $pending))->assertForbidden();
        $this->actingAs($other)->delete(route('contributions.destroy', $pending))->assertForbidden();
    }

    public function test_download_bukti_hanya_diizinkan_untuk_pemilik_dan_admin(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $other = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $path = "contributions/{$owner->id}/bukti.pdf";
        Storage::disk('local')->put($path, 'isi-bukti-rahasia');

        $contribution = $owner->contributions()->create([
            'judul' => 'Sertifikat Cloud',
            'kategori' => Contribution::KATEGORI_SERTIFIKASI,
            'tingkat' => Contribution::TINGKAT_NASIONAL,
            'bukti_path' => $path,
            'status' => Contribution::STATUS_PENDING,
        ]);

        $this->actingAs($owner)->get(route('contributions.bukti.download', $contribution))->assertOk();
        $this->actingAs($owner)->get(route('contributions.bukti.download', [$contribution, 'inline' => 1]))->assertOk();
        $this->actingAs($admin)->get(route('contributions.bukti.download', $contribution))->assertOk();
        $this->actingAs($other)->get(route('contributions.bukti.download', $contribution))->assertForbidden();
        $this->actingAs($other)->get(route('contributions.bukti.download', [$contribution, 'inline' => 1]))->assertForbidden();
    }

    public function test_mahasiswa_dapat_menghapus_kontribusi_pending_beserta_file_buktinya(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $path = "contributions/{$owner->id}/hapus.pdf";
        Storage::disk('local')->put($path, 'dummy');

        $contribution = $owner->contributions()->create([
            'judul' => 'Kontribusi Hapus',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_KAMPUS,
            'bukti_path' => $path,
            'status' => Contribution::STATUS_PENDING,
        ]);

        $this->actingAs($owner)
            ->delete(route('contributions.destroy', $contribution))
            ->assertRedirect(route('contributions.index'));

        $this->assertDatabaseMissing('contributions', ['id' => $contribution->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_mahasiswa_dapat_memfilter_dan_mencari_kontribusi_serta_melihat_potensi_poin(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $owner->contributions()->create([
            'judul' => 'Juara 1 Gemastik',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_NASIONAL,
            'bukti_path' => "contributions/{$owner->id}/gemastik.pdf",
            'status' => Contribution::STATUS_APPROVED,
        ]);

        $owner->contributions()->create([
            'judul' => 'Sertifikasi AWS Cloud',
            'kategori' => Contribution::KATEGORI_SERTIFIKASI,
            'tingkat' => Contribution::TINGKAT_INTERNASIONAL,
            'bukti_path' => "contributions/{$owner->id}/aws.pdf",
            'status' => Contribution::STATUS_PENDING,
        ]);

        $this->actingAs($owner)
            ->get(route('contributions.index'))
            ->assertOk()
            ->assertSee('Juara 1 Gemastik')
            ->assertSee('Sertifikasi AWS Cloud')
            ->assertSee('75 / 100');

        $this->actingAs($owner)
            ->get(route('contributions.index', ['kategori' => 'sertifikasi', 'q' => 'AWS']))
            ->assertOk()
            ->assertSee('Sertifikasi AWS Cloud')
            ->assertDontSee('Juara 1 Gemastik');
    }
}
