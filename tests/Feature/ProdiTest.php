<?php

namespace Tests\Feature;

use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_diarahkan_ke_login_dan_mahasiswa_mendapat_403(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $this->get(route('admin.prodis.index'))->assertRedirect(route('login'));
        $this->actingAs($mahasiswa)->get(route('admin.prodis.index'))->assertForbidden();
        $this->actingAs($mahasiswa)->post(route('admin.prodis.store'), ['nama' => 'Hukum'])->assertForbidden();
    }

    public function test_admin_dapat_melakukan_crud_prodi_dengan_validasi_unik(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // Create
        $this->actingAs($admin)
            ->post(route('admin.prodis.store'), ['nama' => 'Teknik Informatika'])
            ->assertRedirect(route('admin.prodis.index'));

        $prodi = Prodi::where('nama', 'Teknik Informatika')->firstOrFail();

        // Duplicate nama ditolak
        $this->actingAs($admin)
            ->post(route('admin.prodis.store'), ['nama' => 'Teknik Informatika'])
            ->assertSessionHasErrors('nama');

        // Index menampilkan prodi
        $this->actingAs($admin)
            ->get(route('admin.prodis.index'))
            ->assertOk()
            ->assertSee('Teknik Informatika');

        // Update
        $this->actingAs($admin)
            ->put(route('admin.prodis.update', $prodi), ['nama' => 'Informatika'])
            ->assertRedirect(route('admin.prodis.index'));

        $this->assertSame('Informatika', $prodi->fresh()->nama);

        // Delete (nullOnDelete pada user terkait)
        $mhs = User::factory()->create(['role' => User::ROLE_MAHASISWA, 'prodi_id' => $prodi->id]);

        $this->actingAs($admin)
            ->delete(route('admin.prodis.destroy', $prodi))
            ->assertRedirect(route('admin.prodis.index'));

        $this->assertDatabaseMissing('prodis', ['id' => $prodi->id]);
        $this->assertNull($mhs->fresh()->prodi_id);
    }

    public function test_admin_dapat_mencari_prodi_dan_melihat_analitik_prodi(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $ti = Prodi::create(['nama' => 'Teknik Informatika']);
        Prodi::create(['nama' => 'Hukum Bisnis']);

        User::factory()->create([
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => $ti->id,
            'tampil_publik' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.prodis.index', ['q' => 'Informatika']))
            ->assertOk()
            ->assertSee('Teknik Informatika')
            ->assertSee('Rata-Rata Skor')
            ->assertDontSee('Hukum Bisnis');
    }
}
