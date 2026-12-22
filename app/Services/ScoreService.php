<?php

namespace App\Services;

use App\Models\Contribution;
use App\Models\Semester;
use App\Models\User;

class ScoreService
{
    /**
     * Bobot huruf mutu sesuai kontrak GPA Rank.
     *
     * @var array<string, float>
     */
    public const GRADE_WEIGHTS = [
        'A' => 4.0,
        'AB' => 3.5,
        'B' => 3.0,
        'BC' => 2.5,
        'C' => 2.0,
        'D' => 1.0,
        'E' => 0.0,
    ];

    /**
     * Poin kontribusi berdasarkan tingkat pencapaian.
     *
     * @var array<string, int>
     */
    public const CONTRIBUTION_POINTS = [
        Contribution::TINGKAT_KAMPUS => 10,
        Contribution::TINGKAT_NASIONAL => 25,
        Contribution::TINGKAT_INTERNASIONAL => 50,
    ];

    /**
     * Hitung IPS berbobot SKS untuk satu semester.
     */
    public function hitungIps(Semester $semester): float
    {
        $grades = $semester->relationLoaded('courseGrades')
            ? $semester->courseGrades
            : $semester->courseGrades()->get();

        $totalSks = 0;
        $totalBobot = 0.0;

        foreach ($grades as $grade) {
            $sks = (int) $grade->sks;
            if ($sks <= 0) {
                continue;
            }

            $weight = self::GRADE_WEIGHTS[$grade->nilai] ?? 0.0;
            $totalSks += $sks;
            $totalBobot += $weight * $sks;
        }

        if ($totalSks === 0) {
            return 0.0;
        }

        return round($totalBobot / $totalSks, 2);
    }

    /**
     * Hitung skor komposit dan tier seorang mahasiswa berdasarkan data approved.
     *
     * @return array{
     *     total: float,
     *     tier: string,
     *     akademik: float,
     *     progres: float,
     *     konsistensi: float,
     *     kontribusi: float
     * }
     */
    public function hitung(User $user): array
    {
        $semesters = ($user->relationLoaded('semesters')
            ? $user->semesters
            : $user->semesters()->with('courseGrades')->get())
            ->where('status', Semester::STATUS_APPROVED)
            ->values();

        $contributions = ($user->relationLoaded('contributions')
            ? $user->contributions
            : $user->contributions()->get())
            ->where('status', Contribution::STATUS_APPROVED);

        // Akademik: IPK berbobot SKS dari seluruh course_grades pada semester approved
        $totalSks = 0;
        $totalBobot = 0.0;
        $ipsList = [];

        foreach ($semesters as $semester) {
            $grades = $semester->relationLoaded('courseGrades')
                ? $semester->courseGrades
                : $semester->courseGrades()->get();

            foreach ($grades as $grade) {
                $sks = (int) $grade->sks;
                if ($sks <= 0) {
                    continue;
                }

                $weight = self::GRADE_WEIGHTS[$grade->nilai] ?? 0.0;
                $totalSks += $sks;
                $totalBobot += $weight * $sks;
            }

            $ipsList[] = $this->hitungIps($semester);
        }

        $ipkApproved = $totalSks > 0 ? ($totalBobot / $totalSks) : 0.0;
        $akademik = round(($ipkApproved / 4.0) * 100.0, 2);

        // Progres: ketercapaian terhadap target 8 semester approved
        $jumlahSemesterApproved = $semesters->count();
        $progres = round(min($jumlahSemesterApproved / 8, 1.0) * 100.0, 2);

        // Konsistensi: standar deviasi populasi IPS antarsemester approved
        $konsistensi = $this->hitungKonsistensi($ipsList);

        // Kontribusi: jumlah poin kontribusi approved, dibatasi maksimal 100
        $totalPoin = 0;
        foreach ($contributions as $contribution) {
            $totalPoin += self::CONTRIBUTION_POINTS[$contribution->tingkat] ?? 0;
        }
        $kontribusi = round(min((float) $totalPoin, 100.0), 2);

        // Skor komposit akhir (Akademik 40%, Progres 25%, Konsistensi 15%, Kontribusi 20%)
        $total = round(
            0.40 * $akademik
            + 0.25 * $progres
            + 0.15 * $konsistensi
            + 0.20 * $kontribusi,
            2
        );

        return [
            'total' => $total,
            'tier' => $this->tentukanTier($total),
            'akademik' => $akademik,
            'progres' => $progres,
            'konsistensi' => $konsistensi,
            'kontribusi' => $kontribusi,
        ];
    }

    /**
     * @param  array<int, float>  $ipsList
     */
    private function hitungKonsistensi(array $ipsList): float
    {
        $n = count($ipsList);

        if ($n === 0) {
            return 0.0;
        }

        if ($n === 1) {
            return 50.0;
        }

        $mean = array_sum($ipsList) / $n;
        $sumSquaredDiff = 0.0;

        foreach ($ipsList as $ips) {
            $diff = $ips - $mean;
            $sumSquaredDiff += $diff * $diff;
        }

        $stdDev = sqrt($sumSquaredDiff / $n);

        return round(max(0.0, min(100.0, 100.0 - ($stdDev * 100.0))), 2);
    }

    private function tentukanTier(float $total): string
    {
        return match (true) {
            $total >= 85.0 => 'Diamond',
            $total >= 70.0 => 'Gold',
            $total >= 50.0 => 'Silver',
            default => 'Bronze',
        };
    }
}
