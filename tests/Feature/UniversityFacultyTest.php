<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\Prodi;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UniversityFacultyTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_dapat_crud_universitas_dan_admin_kampus_ditolak(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_ADMIN, 'university_id' => null]);
        $ums = University::create(['nama' => 'Universitas Muhammadiyah Surakarta', 'singkatan' => 'UMS']);
        $campusAdmin = User::factory()->create(['role' => User::ROLE_ADMIN, 'university_id' => $ums->id]);

        // Campus admin ditolak mengelola master universitas
        $this->actingAs($campusAdmin)->get(route('admin.universities.index'))->assertForbidden();
        $this->actingAs($campusAdmin)->post(route('admin.universities.store'), ['nama' => 'Kampus Baru'])->assertForbidden();

        // Super admin dapat CRUD universitas
        $this->actingAs($superAdmin)
            ->post(route('admin.universities.store'), ['nama' => 'Universitas Gadjah Mada', 'singkatan' => 'UGM'])
            ->assertRedirect(route('admin.universities.index'));

        $ugm = University::where('nama', 'Universitas Gadjah Mada')->firstOrFail();
        $this->assertSame('UGM', $ugm->singkatan);

        $this->actingAs($superAdmin)
            ->put(route('admin.universities.update', $ugm), ['nama' => 'Universitas Gadjah Mada Yogyakarta', 'singkatan' => 'UGM'])
            ->assertRedirect(route('admin.universities.index'));

        $this->assertSame('Universitas Gadjah Mada Yogyakarta', $ugm->fresh()->nama);
    }

    public function test_prodi_bernama_sama_di_universitas_berbeda_diizinkan_dan_admin_kampus_terisolasi(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_ADMIN, 'university_id' => null]);
        $ums = University::create(['nama' => 'Universitas Muhammadiyah Surakarta', 'singkatan' => 'UMS']);
        $ugm = University::create(['nama' => 'Universitas Gadjah Mada', 'singkatan' => 'UGM']);

        $fkiUms = Faculty::create(['university_id' => $ums->id, 'nama' => 'FKI']);
        $fmipaUgm = Faculty::create(['university_id' => $ugm->id, 'nama' => 'FMIPA']);

        $campusAdminUms = User::factory()->create(['role' => User::ROLE_ADMIN, 'university_id' => $ums->id]);

        // Prodi "Teknik Informatika" di UMS dan UGM sama-sama valid (unik per fakultas)
        $this->actingAs($superAdmin)
            ->post(route('admin.prodis.store'), ['faculty_id' => $fkiUms->id, 'nama' => 'Teknik Informatika'])
            ->assertRedirect(route('admin.prodis.index'));

        $this->actingAs($superAdmin)
            ->post(route('admin.prodis.store'), ['faculty_id' => $fmipaUgm->id, 'nama' => 'Teknik Informatika'])
            ->assertRedirect(route('admin.prodis.index'));

        $this->assertSame(2, Prodi::where('nama', 'Teknik Informatika')->count());

        // Campus admin UMS boleh buat fakultas di UMS, ditolak di UGM
        $this->actingAs($campusAdminUms)
            ->post(route('admin.faculties.store'), ['university_id' => $ums->id, 'nama' => 'Fakultas Teknik'])
            ->assertRedirect(route('admin.faculties.index'));

        $this->actingAs($campusAdminUms)
            ->post(route('admin.faculties.store'), ['university_id' => $ugm->id, 'nama' => 'Fakultas Ilegal'])
            ->assertForbidden();

        // Campus admin UMS ditolak mengubah/menghapus prodi milik UGM
        $prodiUgm = Prodi::where('faculty_id', $fmipaUgm->id)->firstOrFail();
        $this->actingAs($campusAdminUms)
            ->delete(route('admin.prodis.destroy', $prodiUgm))
            ->assertForbidden();
    }

    public function test_logo_resmi_universitas_bawaan_dan_upload_kustom(): void
    {
        Storage::fake('local');

        $superAdmin = User::factory()->create(['role' => User::ROLE_ADMIN, 'university_id' => null]);
        $ums = University::create(['nama' => 'Universitas Muhammadiyah Surakarta', 'singkatan' => 'UMS']);

        // Default built-in emblem SVG untuk UMS dapat diakses publik
        $this->get(route('universities.logo', $ums))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');

        // Upload logo resmi PNG kustom oleh Super Admin
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $logoFile = UploadedFile::fake()->createWithContent('ums-resmi.png', $pngBytes);

        $this->actingAs($superAdmin)
            ->put(route('admin.universities.update', $ums), [
                'nama' => $ums->nama,
                'singkatan' => $ums->singkatan,
                'logo' => $logoFile,
            ])
            ->assertRedirect(route('admin.universities.index'));

        $ums->refresh();
        $this->assertNotNull($ums->logo_path);
        Storage::disk('local')->assertExists($ums->logo_path);

        $this->get(route('universities.logo', $ums))
            ->assertOk();

        // Hapus logo kustom kembali ke emblem bawaan
        $oldPath = $ums->logo_path;
        $this->actingAs($superAdmin)
            ->put(route('admin.universities.update', $ums), [
                'nama' => $ums->nama,
                'singkatan' => $ums->singkatan,
                'remove_logo' => true,
            ])
            ->assertRedirect(route('admin.universities.index'));

        $this->assertNull($ums->fresh()->logo_path);
        Storage::disk('local')->assertMissing($oldPath);
    }
}
