<?php

namespace Tests\Unit;

use App\Models\Contribution;
use App\Models\Semester;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScoreServiceTest extends TestCase
{
    use RefreshDatabase;

    private ScoreService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ScoreService();
    }

    public function test_hitung_ips_mengembalikan_nol_jika_tidak_ada_mata_kuliah(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $semester = $user->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_DRAFT,
        ]);

        $this->assertSame(0.0, $this->service->hitungIps($semester));
    }

    public function test_hitung_ips_berbobot_sks_berbagai_huruf_mutu(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $semester = $user->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_APPROVED,
        ]);

        // (4.0*3 + 3.5*2 + 3.0*3 + 2.5*2 + 2.0*2 + 1.0*1 + 0.0*1) / 14
        // = (12 + 7 + 9 + 5 + 4 + 1 + 0) / 14 = 38 / 14 = 2.714285... -> 2.71
        $grades = [
            ['nama_mk' => 'MK A', 'sks' => 3, 'nilai' => 'A'],
            ['nama_mk' => 'MK AB', 'sks' => 2, 'nilai' => 'AB'],
            ['nama_mk' => 'MK B', 'sks' => 3, 'nilai' => 'B'],
            ['nama_mk' => 'MK BC', 'sks' => 2, 'nilai' => 'BC'],
            ['nama_mk' => 'MK C', 'sks' => 2, 'nilai' => 'C'],
            ['nama_mk' => 'MK D', 'sks' => 1, 'nilai' => 'D'],
            ['nama_mk' => 'MK E', 'sks' => 1, 'nilai' => 'E'],
        ];

        $semester->courseGrades()->createMany($grades);

        $this->assertSame(2.71, $this->service->hitungIps($semester));
    }

    public function test_hitung_mengembalikan_enam_key_dan_nol_saat_tanpa_data_approved(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        // Data non-approved harus diabaikan
        $pending = $user->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_PENDING,
        ]);
        $pending->courseGrades()->create(['nama_mk' => 'Algoritma', 'sks' => 3, 'nilai' => 'A']);

        $rejected = $user->semesters()->create([
            'semester_ke' => 2,
            'status' => Semester::STATUS_REJECTED,
        ]);
        $rejected->courseGrades()->create(['nama_mk' => 'Basis Data', 'sks' => 3, 'nilai' => 'A']);

        $user->contributions()->create([
            'judul' => 'Lomba Nasional Pending',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_NASIONAL,
            'bukti_path' => 'contributions/1/test.pdf',
            'status' => Contribution::STATUS_PENDING,
        ]);

        $score = $this->service->hitung($user);

        $this->assertSame(
            ['total', 'tier', 'akademik', 'progres', 'konsistensi', 'kontribusi'],
            array_keys($score)
        );
        $this->assertSame(0.0, $score['akademik']);
        $this->assertSame(0.0, $score['progres']);
        $this->assertSame(0.0, $score['konsistensi']);
        $this->assertSame(0.0, $score['kontribusi']);
        $this->assertSame(0.0, $score['total']);
        $this->assertSame('Bronze', $score['tier']);
    }

    public function test_konsistensi_netral_untuk_satu_semester_approved(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $sem1 = $user->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_APPROVED,
        ]);
        $sem1->courseGrades()->create(['nama_mk' => 'Kalkulus', 'sks' => 4, 'nilai' => 'A']);

        $score = $this->service->hitung($user);

        // akademik=100, progres=12.5 (1/8), konsistensi=50, kontribusi=0
        // total = 40 + 3.125 + 7.5 + 0 = 50.625 -> 50.63 (Silver)
        $this->assertSame(100.0, $score['akademik']);
        $this->assertSame(12.5, $score['progres']);
        $this->assertSame(50.0, $score['konsistensi']);
        $this->assertSame(0.0, $score['kontribusi']);
        $this->assertSame(50.63, $score['total']);
        $this->assertSame('Silver', $score['tier']);
    }

    public function test_konsistensi_dua_semester_berbeda_dan_cap_kontribusi_100(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $sem1 = $user->semesters()->create([
            'semester_ke' => 1,
            'status' => Semester::STATUS_APPROVED,
        ]);
        $sem1->courseGrades()->create(['nama_mk' => 'MK 1', 'sks' => 3, 'nilai' => 'A']); // IPS 4.0

        $sem2 = $user->semesters()->create([
            'semester_ke' => 2,
            'status' => Semester::STATUS_APPROVED,
        ]);
        $sem2->courseGrades()->create(['nama_mk' => 'MK 2', 'sks' => 3, 'nilai' => 'B']); // IPS 3.0

        // Total poin = 50 + 50 + 25 + 10 = 135 -> cap 100
        foreach ([
            Contribution::TINGKAT_INTERNASIONAL,
            Contribution::TINGKAT_INTERNASIONAL,
            Contribution::TINGKAT_NASIONAL,
            Contribution::TINGKAT_KAMPUS,
        ] as $idx => $tingkat) {
            $user->contributions()->create([
                'judul' => "Kontribusi {$idx}",
                'kategori' => Contribution::KATEGORI_LOMBA,
                'tingkat' => $tingkat,
                'bukti_path' => "contributions/1/{$idx}.pdf",
                'status' => Contribution::STATUS_APPROVED,
            ]);
        }

        // IPK = 3.5 -> akademik = 87.5
        // progres = 2/8 * 100 = 25.0
        // mean IPS = 3.5, stdDev = 0.5 -> konsistensi = 100 - 50 = 50.0
        // kontribusi = 100.0
        // total = 0.4*87.5 + 0.25*25 + 0.15*50 + 0.2*100 = 35 + 6.25 + 7.5 + 20 = 68.75 (Silver)
        $score = $this->service->hitung($user);

        $this->assertSame(87.5, $score['akademik']);
        $this->assertSame(25.0, $score['progres']);
        $this->assertSame(50.0, $score['konsistensi']);
        $this->assertSame(100.0, $score['kontribusi']);
        $this->assertSame(68.75, $score['total']);
        $this->assertSame('Silver', $score['tier']);
    }

    public function test_ambang_tier_gold_dan_diamond(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        // 8 semester approved IPS 4.0 -> akademik=100, progres=100, konsistensi=100
        foreach (range(1, 8) as $ke) {
            $sem = $user->semesters()->create([
                'semester_ke' => $ke,
                'status' => Semester::STATUS_APPROVED,
            ]);
            $sem->courseGrades()->create(['nama_mk' => "MK {$ke}", 'sks' => 3, 'nilai' => 'A']);
        }

        // Tanpa kontribusi: total = 40 + 25 + 15 = 80.0 -> Gold
        $goldScore = $this->service->hitung($user);
        $this->assertSame(80.0, $goldScore['total']);
        $this->assertSame('Gold', $goldScore['tier']);

        // Tambah 1 internasional (50 poin): total = 80 + 0.2*50 = 90.0 -> Diamond
        $user->contributions()->create([
            'judul' => 'Juara Internasional',
            'kategori' => Contribution::KATEGORI_LOMBA,
            'tingkat' => Contribution::TINGKAT_INTERNASIONAL,
            'bukti_path' => 'contributions/1/intl.pdf',
            'status' => Contribution::STATUS_APPROVED,
        ]);

        $diamondScore = $this->service->hitung($user->fresh());
        $this->assertSame(90.0, $diamondScore['total']);
        $this->assertSame('Diamond', $diamondScore['tier']);
    }

    public function test_konsistensi_maksimum_100_jika_semua_ips_sama(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        foreach ([1, 2] as $ke) {
            $sem = $user->semesters()->create([
                'semester_ke' => $ke,
                'status' => Semester::STATUS_APPROVED,
            ]);
            $sem->courseGrades()->create(['nama_mk' => 'MK', 'sks' => 3, 'nilai' => 'AB']);
        }

        $score = $this->service->hitung($user);

        $this->assertSame(100.0, $score['konsistensi']);
    }
}
