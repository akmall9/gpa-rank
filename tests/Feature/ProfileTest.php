<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\Prodi;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_profile_can_update_prodi_angkatan_dan_tampil_publik(): void
    {
        $prodi = Prodi::create(['nama' => 'Teknik Informatika']);
        $user = User::factory()->create([
            'role' => User::ROLE_MAHASISWA,
            'tampil_publik' => true,
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Gandhi',
                'email' => $user->email,
                'prodi_id' => $prodi->id,
                'angkatan' => 2024,
                'tampil_publik' => '0',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame($prodi->id, $user->prodi_id);
        $this->assertSame(2024, $user->angkatan);
        $this->assertFalse($user->tampil_publik);
    }

    public function test_role_cannot_be_changed_via_profile_update(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_MAHASISWA,
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Mahasiswa Biasa',
                'email' => $user->email,
                'role' => User::ROLE_ADMIN,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame(User::ROLE_MAHASISWA, $user->refresh()->role);
    }

    public function test_profil_menampilkan_indikator_status_visibilitas_leaderboard(): void
    {
        $ums = University::create(['nama' => 'Universitas Muhammadiyah Surakarta', 'singkatan' => 'UMS']);
        $fki = Faculty::create(['university_id' => $ums->id, 'nama' => 'FKI']);
        $prodi = Prodi::create(['faculty_id' => $fki->id, 'nama' => 'Teknik Informatika']);
        $tanpaProdi = User::factory()->create([
            'role' => User::ROLE_MAHASISWA,
            'prodi_id' => null,
            'tampil_publik' => true,
        ]);

        $this->actingAs($tanpaProdi)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Program Studi belum dipilih')
            ->assertSee('UMS — FKI');

        $tanpaProdi->update(['prodi_id' => $prodi->id]);

        $this->actingAs($tanpaProdi->fresh())
            ->get('/profile')
            ->assertOk()
            ->assertSee('Tampil Publik')
            ->assertSee('Teknik Informatika — FKI (UMS)');
    }
}
