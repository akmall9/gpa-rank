<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ScoreService $scoreService): View
    {
        $user = $request->user();

        if ($user->role === User::ROLE_ADMIN) {
            return view('dashboard', [
                'isAdmin' => true,
                'adminStats' => [
                    'pending_semesters' => Semester::where('status', Semester::STATUS_PENDING)->count(),
                    'pending_contributions' => Contribution::where('status', Contribution::STATUS_PENDING)->count(),
                    'total_mahasiswa' => User::where('role', User::ROLE_MAHASISWA)->count(),
                    'total_prodis' => Prodi::count(),
                ],
                'recentPendingSemesters' => Semester::with(['user.prodi', 'courseGrades'])
                    ->where('status', Semester::STATUS_PENDING)
                    ->latest('updated_at')
                    ->take(5)
                    ->get()
                    ->map(function (Semester $s) use ($scoreService) {
                        $s->ips = $scoreService->hitungIps($s);
                        $s->total_sks = (int) $s->courseGrades->sum('sks');

                        return $s;
                    }),
                'recentPendingContributions' => Contribution::with('user.prodi')
                    ->where('status', Contribution::STATUS_PENDING)
                    ->latest('updated_at')
                    ->take(5)
                    ->get(),
            ]);
        }

        $user->load(['prodi', 'semesters.courseGrades', 'contributions']);

        $score = $scoreService->hitung($user);
        $semesters = $user->semesters;
        $contributions = $user->contributions;

        $semesterCounts = [
            'draft' => $semesters->where('status', Semester::STATUS_DRAFT)->count(),
            'pending' => $semesters->where('status', Semester::STATUS_PENDING)->count(),
            'approved' => $semesters->where('status', Semester::STATUS_APPROVED)->count(),
            'rejected' => $semesters->where('status', Semester::STATUS_REJECTED)->count(),
        ];

        $contributionCounts = [
            'pending' => $contributions->where('status', Contribution::STATUS_PENDING)->count(),
            'approved' => $contributions->where('status', Contribution::STATUS_APPROVED)->count(),
            'rejected' => $contributions->where('status', Contribution::STATUS_REJECTED)->count(),
        ];

        $rejectedSemesters = $semesters
            ->where('status', Semester::STATUS_REJECTED)
            ->sortByDesc('updated_at')
            ->values();

        $rejectedContributions = $contributions
            ->where('status', Contribution::STATUS_REJECTED)
            ->sortByDesc('updated_at')
            ->values();

        $approvedSemesters = $semesters
            ->where('status', Semester::STATUS_APPROVED)
            ->sortBy('semester_ke')
            ->values();

        $chartSeries = $this->buildTrendChartSeries(
            $approvedSemesters,
            (float) $score['kontribusi'],
            $scoreService
        );

        return view('dashboard', [
            'isAdmin' => false,
            'user' => $user,
            'score' => $score,
            'semesterCounts' => $semesterCounts,
            'contributionCounts' => $contributionCounts,
            'rejectedSemesters' => $rejectedSemesters,
            'rejectedContributions' => $rejectedContributions,
            'chartSeries' => $chartSeries,
        ]);
    }

    /**
     * @param  Collection<int, Semester>  $approvedSemesters
     * @return array<string, array<string, mixed>>
     */
    private function buildTrendChartSeries(
        Collection $approvedSemesters,
        float $kontribusiScore,
        ScoreService $scoreService
    ): array {
        if ($approvedSemesters->isEmpty()) {
            return [];
        }

        $ipsPoints = [];
        $skorPoints = [];

        $cumSks = 0;
        $cumBobot = 0.0;
        $ipsHistory = [];

        foreach ($approvedSemesters as $index => $semester) {
            $ips = $scoreService->hitungIps($semester);
            $sksSem = (int) $semester->courseGrades->sum('sks');
            $mkCount = $semester->courseGrades->count();

            $ipsPoints[] = [
                'label' => "Sem {$semester->semester_ke}",
                'val' => $ips,
                'sub' => "{$sksSem} SKS · {$mkCount} MK",
                'badge' => 'Approved',
            ];

            foreach ($semester->courseGrades as $grade) {
                $sks = (int) $grade->sks;
                if ($sks <= 0) {
                    continue;
                }
                $weight = ScoreService::GRADE_WEIGHTS[$grade->nilai] ?? 0.0;
                $cumSks += $sks;
                $cumBobot += $weight * $sks;
            }

            $ipsHistory[] = $ips;
            $ipkSoFar = $cumSks > 0 ? ($cumBobot / $cumSks) : 0.0;
            $ak = round(($ipkSoFar / 4.0) * 100.0, 2);
            $pr = round(min(($index + 1) / 8, 1.0) * 100.0, 2);

            $n = count($ipsHistory);
            if ($n === 1) {
                $ko = 50.0;
            } else {
                $mean = array_sum($ipsHistory) / $n;
                $sumSq = 0.0;
                foreach ($ipsHistory as $val) {
                    $sumSq += ($val - $mean) * ($val - $mean);
                }
                $stdDev = sqrt($sumSq / $n);
                $ko = round(max(0.0, min(100.0, 100.0 - ($stdDev * 100.0))), 2);
            }

            $total = round(0.40 * $ak + 0.25 * $pr + 0.15 * $ko + 0.20 * $kontribusiScore, 2);
            $tier = match (true) {
                $total >= 85.0 => 'Diamond',
                $total >= 70.0 => 'Gold',
                $total >= 50.0 => 'Silver',
                default => 'Bronze',
            };

            $skorPoints[] = [
                'label' => "Sem {$semester->semester_ke}",
                'val' => $total,
                'sub' => "Tier {$tier}",
                'badge' => 'Approved',
            ];
        }

        $minIps = min(array_column($ipsPoints, 'val'));
        $chartMinIps = $minIps < 2.5 ? 0.0 : 2.5;
        $ipsTicks = $chartMinIps === 0.0 ? [4.0, 3.0, 2.0, 1.0, 0.0] : [4.0, 3.5, 3.0, 2.5];

        return [
            'ips' => [
                'label' => 'Tren IPS',
                'title' => 'Tren IPS Semester Approved',
                'unit' => 'IPS',
                'min' => $chartMinIps,
                'max' => 4.0,
                'decimals' => 1,
                'ticks' => $ipsTicks,
                'target' => ['val' => 3.50, 'label' => 'Cum Laude · 3.50'],
                'points' => $ipsPoints,
            ],
            'skor' => [
                'label' => 'Skor Komposit',
                'title' => 'Kurva Perkembangan Skor Komposit',
                'unit' => 'Skor',
                'min' => 0,
                'max' => 100,
                'decimals' => 0,
                'ticks' => [100, 85, 70, 50, 25, 0],
                'target' => ['val' => 85.0, 'label' => 'Target Diamond · 85.00'],
                'points' => $skorPoints,
            ],
        ];
    }
}
