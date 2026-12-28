<?php

namespace Tests\Feature;

use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseGradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_dapat_crud_mata_kuliah_pada_status_draft_dan_rejected(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $semester = $mahasiswa->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_DRAFT,
        ]);

        // Create
        $this->actingAs($mahasiswa)
            ->post(route('semesters.grades.store', $semester), [
                'nama_mk' => 'Struktur Data',
                'sks' => 3,
                'nilai' => 'AB',
            ])
            ->assertRedirect(route('semesters.show', $semester));

        $grade = $semester->courseGrades()->firstOrFail();
        $this->assertSame('Struktur Data', $grade->nama_mk);

        // Update saat rejected juga diperbolehkan
        $semester->update(['status' => Semester::STATUS_REJECTED]);

        $this->actingAs($mahasiswa)
            ->put(route('semesters.grades.update', [$semester, $grade]), [
                'nama_mk' => 'Struktur Data Lanjut',
                'sks' => 4,
                'nilai' => 'A',
            ])
            ->assertRedirect(route('semesters.show', $semester));

        $grade->refresh();
        $this->assertSame('Struktur Data Lanjut', $grade->nama_mk);
        $this->assertSame(4, $grade->sks);
        $this->assertSame('A', $grade->nilai);

        // Delete
        $this->actingAs($mahasiswa)
            ->delete(route('semesters.grades.destroy', [$semester, $grade]))
            ->assertRedirect(route('semesters.show', $semester));

        $this->assertDatabaseMissing('course_grades', ['id' => $grade->id]);
    }

    public function test_ditolak_saat_semester_pending_approved_atau_bukan_pemilik(): void
    {
        $pemilik = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $orangLain = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $semPending = $pemilik->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_PENDING]);
        $gradePending = $semPending->courseGrades()->create(['nama_mk' => 'MK 1', 'sks' => 3, 'nilai' => 'B']);

        $semApproved = $pemilik->semesters()->create(['semester_ke' => 2, 'status' => Semester::STATUS_APPROVED]);
        $gradeApproved = $semApproved->courseGrades()->create(['nama_mk' => 'MK 2', 'sks' => 3, 'nilai' => 'A']);

        $semDraft = $pemilik->semesters()->create(['semester_ke' => 3, 'status' => Semester::STATUS_DRAFT]);
        $gradeDraft = $semDraft->courseGrades()->create(['nama_mk' => 'MK 3', 'sks' => 3, 'nilai' => 'C']);

        foreach ([[$semPending, $gradePending], [$semApproved, $gradeApproved]] as [$sem, $grade]) {
            $this->actingAs($pemilik)->post(route('semesters.grades.store', $sem), ['nama_mk' => 'Baru', 'sks' => 2, 'nilai' => 'A'])->assertForbidden();
            $this->actingAs($pemilik)->put(route('semesters.grades.update', [$sem, $grade]), ['nama_mk' => 'Ubah', 'sks' => 2, 'nilai' => 'A'])->assertForbidden();
            $this->actingAs($pemilik)->delete(route('semesters.grades.destroy', [$sem, $grade]))->assertForbidden();
        }

        // Mahasiswa lain ditolak pada semester draft
        $this->actingAs($orangLain)->post(route('semesters.grades.store', $semDraft), ['nama_mk' => 'Hack', 'sks' => 2, 'nilai' => 'A'])->assertForbidden();
        $this->actingAs($orangLain)->put(route('semesters.grades.update', [$semDraft, $gradeDraft]), ['nama_mk' => 'Hack', 'sks' => 2, 'nilai' => 'A'])->assertForbidden();
        $this->actingAs($orangLain)->delete(route('semesters.grades.destroy', [$semDraft, $gradeDraft]))->assertForbidden();
    }

    public function test_update_atau_hapus_grade_lintas_semester_mengembalikan_404(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $sem1 = $mahasiswa->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_DRAFT]);
        $sem2 = $mahasiswa->semesters()->create(['semester_ke' => 2, 'status' => Semester::STATUS_DRAFT]);
        $gradeSem2 = $sem2->courseGrades()->create(['nama_mk' => 'Kalkulus', 'sks' => 3, 'nilai' => 'B']);

        $this->actingAs($mahasiswa)
            ->put(route('semesters.grades.update', [$sem1, $gradeSem2]), ['nama_mk' => 'Salah', 'sks' => 3, 'nilai' => 'A'])
            ->assertNotFound();

        $this->actingAs($mahasiswa)
            ->delete(route('semesters.grades.destroy', [$sem1, $gradeSem2]))
            ->assertNotFound();
    }

    public function test_validasi_huruf_mutu_dan_sks(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $semester = $mahasiswa->semesters()->create(['semester_ke' => 1, 'status' => Semester::STATUS_DRAFT]);

        $this->actingAs($mahasiswa)
            ->post(route('semesters.grades.store', $semester), [
                'nama_mk' => 'Algoritma',
                'sks' => 0,
                'nilai' => 'Z',
            ])
            ->assertSessionHasErrors(['sks', 'nilai']);

        $this->actingAs($mahasiswa)
            ->post(route('semesters.grades.store', $semester), [
                'nama_mk' => 'Algoritma',
                'sks' => 7,
                'nilai' => 'A+',
            ])
            ->assertSessionHasErrors(['sks', 'nilai']);
    }

    public function test_mahasiswa_dapat_input_banyak_mata_kuliah_sekaligus(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $semester = $mahasiswa->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_DRAFT,
        ]);

        $this->actingAs($mahasiswa)
            ->post(route('semesters.grades.bulk', $semester), [
                'grades' => [
                    ['nama_mk' => 'Pemrograman Web', 'sks' => 3, 'nilai' => 'A'],
                    ['nama_mk' => 'Basis Data', 'sks' => 3, 'nilai' => 'AB'],
                    ['nama_mk' => 'Jaringan Komputer', 'sks' => 2, 'nilai' => 'B'],
                ],
            ])
            ->assertRedirect(route('semesters.show', $semester))
            ->assertSessionHas('success');

        $this->assertSame(3, $semester->courseGrades()->count());
    }
}
