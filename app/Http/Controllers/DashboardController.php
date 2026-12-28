<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ScoreService $scoreService): View
    {
        $user = $request->user();

        if ($user->role === User::ROLE_ADMIN) {
            $user->load('university');
            $isCampusAdmin = $user->isCampusAdmin();
            $campusUniId = $isCampusAdmin ? (int) $user->university_id : null;

            $allMahasiswa = User::with(['semesters.courseGrades', 'contributions'])
                ->where('role', User::ROLE_MAHASISWA)
                ->when($campusUniId !== null, fn ($q) => $q->whereHas('prodi.faculty', fn ($f) => $f->where('university_id', $campusUniId)))
                ->get();

            $tierDistribution = [
                'Diamond' => 0,
                'Gold' => 0,
                'Silver' => 0,
                'Bronze' => 0,
            ];

            foreach ($allMahasiswa as $mhs) {
                $tier = $scoreService->hitung($mhs)['tier'];
                if (isset($tierDistribution[$tier])) {
                    $tierDistribution[$tier]++;
                }
            }

            return view('dashboard', [
                'isAdmin' => true,
                'adminScopeLabel' => $isCampusAdmin
                    ? 'Admin Kampus · '.($user->university?->label ?? 'Universitas')
                    : 'Super Admin · Semua Universitas',
                'adminStats' => [
                    'pending_semesters' => Semester::where('status', Semester::STATUS_PENDING)
                        ->when($campusUniId !== null, fn ($q) => $q->whereHas('user.prodi.faculty', fn ($f) => $f->where('university_id', $campusUniId)))
                        ->count(),
                    'pending_contributions' => Contribution::where('status', Contribution::STATUS_PENDING)
                        ->when($campusUniId !== null, fn ($q) => $q->whereHas('user.prodi.faculty', fn ($f) => $f->where('university_id', $campusUniId)))
                        ->count(),
                    'total_mahasiswa' => $allMahasiswa->count(),
                    'total_prodis' => Prodi::query()
                        ->when($campusUniId !== null, fn ($q) => $q->whereHas('faculty', fn ($f) => $f->where('university_id', $campusUniId)))
                        ->count(),
                    'approved_semesters' => Semester::where('status', Semester::STATUS_APPROVED)
                        ->when($campusUniId !== null, fn ($q) => $q->whereHas('user.prodi.faculty', fn ($f) => $f->where('university_id', $campusUniId)))
                        ->count(),
                    'approved_contributions' => Contribution::where('status', Contribution::STATUS_APPROVED)
                        ->when($campusUniId !== null, fn ($q) => $q->whereHas('user.prodi.faculty', fn ($f) => $f->where('university_id', $campusUniId)))
                        ->count(),
                ],
                'tierDistribution' => $tierDistribution,
                'recentPendingSemesters' => Semester::with(['user.prodi.faculty.university', 'courseGrades'])
                    ->where('status', Semester::STATUS_PENDING)
                    ->when($campusUniId !== null, fn ($q) => $q->whereHas('user.prodi.faculty', fn ($f) => $f->where('university_id', $campusUniId)))
                    ->latest('updated_at')
                    ->take(5)
                    ->get()
                    ->map(function (Semester $s) use ($scoreService) {
                        $s->ips = $scoreService->hitungIps($s);
                        $s->total_sks = (int) $s->courseGrades->sum('sks');

                        return $s;
                    }),
                'recentPendingContributions' => Contribution::with('user.prodi.faculty.university')
                    ->where('status', Contribution::STATUS_PENDING)
                    ->when($campusUniId !== null, fn ($q) => $q->whereHas('user.prodi.faculty', fn ($f) => $f->where('university_id', $campusUniId)))
                    ->latest('updated_at')
                    ->take(5)
                    ->get(),
            ]);
        }

        $user->load(['prodi.faculty.university', 'semesters.courseGrades', 'contributions']);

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

        $prodiRank = $this->computeProdiRank($user, $score, $scoreService);
        $nextTier = $this->buildNextTierInfo((float) $score['total'], (string) $score['tier']);
        $recommendations = $this->buildRecommendations(
            $user,
            $score,
            $semesterCounts,
            $contributionCounts,
            $nextTier
        );
        $simulatorSeed = $this->buildSimulatorSeed($approvedSemesters, $contributions, $score, $scoreService);
        $shareCard = $this->buildShareCard($user, $score, $prodiRank, $simulatorSeed);

        return view('dashboard', [
            'isAdmin' => false,
            'user' => $user,
            'score' => $score,
            'semesterCounts' => $semesterCounts,
            'contributionCounts' => $contributionCounts,
            'rejectedSemesters' => $rejectedSemesters,
            'rejectedContributions' => $rejectedContributions,
            'chartSeries' => $chartSeries,
            'prodiRank' => $prodiRank,
            'nextTier' => $nextTier,
            'recommendations' => $recommendations,
            'simulatorSeed' => $simulatorSeed,
            'shareCard' => $shareCard,
        ]);
    }

    /**
     * @param  array<string, mixed>  $score
     * @param  array<string, mixed>  $prodiRank
     * @param  array<string, mixed>  $simulatorSeed
     * @return array<string, mixed>
     */
    private function buildShareCard(
        User $user,
        array $score,
        array $prodiRank,
        array $simulatorSeed
    ): array {
        $ipk = $simulatorSeed['totalSks'] > 0
            ? round($simulatorSeed['totalBobot'] / $simulatorSeed['totalSks'], 2)
            : 0.0;

        $canPublicShare = (bool) ($user->tampil_publik && $user->prodi_id);
        $publicShareUrl = ($canPublicShare && Route::has('leaderboard.share'))
            ? route('leaderboard.share', $user)
            : null;
        $fallbackUrl = Route::has('leaderboard.index')
            ? route('leaderboard.index', array_filter(['prodi_id' => $user->prodi_id]))
            : url('/');

        $university = $user->prodi?->faculty?->university;
        $faculty = $user->prodi?->faculty;

        $rankLabel = $prodiRank['rank']
            ? sprintf('Peringkat #%d dari %d (Top %d%%) di %s', $prodiRank['rank'], $prodiRank['total_students'], $prodiRank['percentile'], $user->prodi?->full_label ?? 'Prodi')
            : 'Progres prestasi akademik';

        $shareText = sprintf(
            '%s — Skor Komposit %s (Tier %s) di GPA Rank!',
            $rankLabel,
            number_format((float) $score['total'], 2),
            $score['tier']
        );

        return [
            'name' => $user->name,
            'prodi' => $user->prodi?->full_label ?? 'GPA Rank Student',
            'prodiName' => $user->prodi?->nama ?? 'Prodi belum diatur',
            'facultyName' => $faculty?->nama,
            'universityName' => $university?->nama,
            'universityShort' => $university?->singkatan ?? $university?->monogram,
            'universityLogoUrl' => $university?->logo_url,
            'angkatan' => $user->angkatan ? 'Angkatan '.$user->angkatan : 'Mahasiswa Aktif',
            'rank' => $prodiRank['rank'],
            'totalStudents' => $prodiRank['total_students'],
            'percentile' => $prodiRank['percentile'],
            'total' => (float) $score['total'],
            'tier' => (string) $score['tier'],
            'akademik' => (float) $score['akademik'],
            'progres' => (float) $score['progres'],
            'konsistensi' => (float) $score['konsistensi'],
            'kontribusi' => (float) $score['kontribusi'],
            'ipk' => $ipk,
            'approvedSemesters' => (int) $simulatorSeed['approvedSemesters'],
            'canPublicShare' => $canPublicShare,
            'publicShareUrl' => $publicShareUrl,
            'shareUrl' => $publicShareUrl ?? $fallbackUrl,
            'shareText' => $shareText,
            'slug' => Str::slug($user->name),
        ];
    }

    /**
     * @param  array<string, mixed>  $userScore
     * @return array{rank: int|null, total_students: int, percentile: int|null, gap_to_above: float|null, above_name: string|null, is_public: bool}
     */
    private function computeProdiRank(User $user, array $userScore, ScoreService $scoreService): array
    {
        if (! $user->prodi_id) {
            return [
                'rank' => null,
                'total_students' => 0,
                'percentile' => null,
                'gap_to_above' => null,
                'above_name' => null,
                'is_public' => (bool) $user->tampil_publik,
            ];
        }

        $peers = User::query()
            ->with(['semesters.courseGrades', 'contributions'])
            ->where('role', User::ROLE_MAHASISWA)
            ->where('prodi_id', $user->prodi_id)
            ->where(function ($query) use ($user) {
                $query->where('tampil_publik', true)
                    ->orWhere('id', $user->id);
            })
            ->get();

        $ranked = $peers
            ->map(fn (User $peer) => [
                'user' => $peer,
                'score' => $peer->id === $user->id ? $userScore : $scoreService->hitung($peer),
            ])
            ->sort(function (array $a, array $b) {
                $totalCmp = $b['score']['total'] <=> $a['score']['total'];
                if ($totalCmp !== 0) {
                    return $totalCmp;
                }

                $akCmp = $b['score']['akademik'] <=> $a['score']['akademik'];
                if ($akCmp !== 0) {
                    return $akCmp;
                }

                return strcmp($a['user']->name, $b['user']->name);
            })
            ->values();

        $totalStudents = $ranked->count();
        $myIndex = $ranked->search(fn (array $entry) => $entry['user']->id === $user->id);

        if ($myIndex === false) {
            return [
                'rank' => null,
                'total_students' => $totalStudents,
                'percentile' => null,
                'gap_to_above' => null,
                'above_name' => null,
                'is_public' => (bool) $user->tampil_publik,
            ];
        }

        $rank = $myIndex + 1;
        $percentile = $totalStudents > 0 ? (int) max(1, ceil(($rank / $totalStudents) * 100)) : null;
        $above = $myIndex > 0 ? $ranked->get($myIndex - 1) : null;
        $gapToAbove = $above
            ? round(max(0.0, (float) $above['score']['total'] - (float) $userScore['total']), 2)
            : null;

        $prodiAverages = [];
        foreach (['total', 'akademik', 'progres', 'konsistensi', 'kontribusi'] as $key) {
            $avg = round((float) $ranked->avg(fn (array $entry) => (float) $entry['score'][$key]), 2);
            $prodiAverages[$key] = [
                'avg' => $avg,
                'diff' => round((float) $userScore[$key] - $avg, 2),
            ];
        }

        return [
            'rank' => $rank,
            'total_students' => $totalStudents,
            'percentile' => $percentile,
            'gap_to_above' => $gapToAbove,
            'above_name' => $above ? $above['user']->name : null,
            'is_public' => (bool) $user->tampil_publik,
            'averages' => $prodiAverages,
        ];
    }

    /**
     * @return array{current: string, next: string|null, floor: float, target: float, gap: float, progress: float, is_max: bool}
     */
    private function buildNextTierInfo(float $total, string $tier): array
    {
        $targets = [
            'Bronze' => ['next' => 'Silver', 'floor' => 0.0, 'target' => 50.0],
            'Silver' => ['next' => 'Gold', 'floor' => 50.0, 'target' => 70.0],
            'Gold' => ['next' => 'Diamond', 'floor' => 70.0, 'target' => 85.0],
        ];

        if (! isset($targets[$tier])) {
            return [
                'current' => $tier,
                'next' => null,
                'floor' => 85.0,
                'target' => 100.0,
                'gap' => 0.0,
                'progress' => 100.0,
                'is_max' => true,
            ];
        }

        $cfg = $targets[$tier];
        $span = max(1.0, $cfg['target'] - $cfg['floor']);
        $progress = round(max(0.0, min(100.0, (($total - $cfg['floor']) / $span) * 100.0)), 1);

        return [
            'current' => $tier,
            'next' => $cfg['next'],
            'floor' => $cfg['floor'],
            'target' => $cfg['target'],
            'gap' => round(max(0.0, $cfg['target'] - $total), 2),
            'progress' => $progress,
            'is_max' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $score
     * @param  array<string, int>  $semesterCounts
     * @param  array<string, int>  $contributionCounts
     * @param  array<string, mixed>  $nextTier
     * @return array<int, array{title: string, description: string, impact: string, url: string, cta: string}>
     */
    private function buildRecommendations(
        User $user,
        array $score,
        array $semesterCounts,
        array $contributionCounts,
        array $nextTier
    ): array {
        $items = [];

        if (! $user->prodi_id || ! $user->angkatan) {
            $items[] = [
                'title' => 'Lengkapi Prodi & Angkatan',
                'description' => 'Atur program studi dan angkatan di profil agar peringkatmu tampil akurat di leaderboard prodi.',
                'impact' => 'Wajib untuk Leaderboard',
                'url' => route('profile.edit'),
                'cta' => 'Atur Profil',
            ];
        }

        if ($semesterCounts['draft'] > 0) {
            $items[] = [
                'title' => "Ajukan {$semesterCounts['draft']} Semester Draft",
                'description' => 'Unggah dokumen KHS dan kirim pengajuan verifikasi agar nilai mata kuliahmu mulai dihitung ke skor.',
                'impact' => '+Progres & Akademik',
                'url' => route('semesters.index'),
                'cta' => 'Buka Semester',
            ];
        } elseif ($semesterCounts['approved'] < 8) {
            $remaining = 8 - $semesterCounts['approved'];
            $items[] = [
                'title' => 'Tambah Semester Terverifikasi',
                'description' => "Masih ada {$remaining} semester lagi menuju skor Progres 100%. Setiap semester approved menambah +3.13 poin total.",
                'impact' => '+3.13 Poin / Sem',
                'url' => route('semesters.create'),
                'cta' => 'Tambah Semester',
            ];
        }

        if ((float) $score['kontribusi'] < 100.0) {
            $sisaPoin = (int) round(100.0 - (float) $score['kontribusi']);
            $items[] = [
                'title' => 'Kejar Poin Kontribusi & Prestasi',
                'description' => "Masih tersedia ruang {$sisaPoin} poin kontribusi. 1 prestasi Nasional (+25) menaikkan skor akhir hingga +5.00 poin.",
                'impact' => '+5.00 s/d +10.00 Poin',
                'url' => route('contributions.create'),
                'cta' => 'Tambah Kontribusi',
            ];
        }

        if ($semesterCounts['approved'] === 1) {
            $items[] = [
                'title' => 'Buka Perhitungan Konsistensi Penuh',
                'description' => 'Dengan 1 semester approved, Konsistensi masih netral (50). Verifikasi semester ke-2 dengan IPS stabil bisa melompat hingga 100.',
                'impact' => 'Hingga +7.50 Poin',
                'url' => route('semesters.index'),
                'cta' => 'Lihat Semester',
            ];
        }

        if ($contributionCounts['pending'] > 0 || $semesterCounts['pending'] > 0) {
            $totalPending = $contributionCounts['pending'] + $semesterCounts['pending'];
            $items[] = [
                'title' => "{$totalPending} Pengajuan Sedang Diverifikasi",
                'description' => 'Pengajuanmu sudah masuk antrean admin. Skor komposit otomatis naik begitu disetujui.',
                'impact' => 'Menunggu Admin',
                'url' => route('contributions.index'),
                'cta' => 'Cek Status',
            ];
        }

        if (empty($items) && ! $nextTier['is_max']) {
            $items[] = [
                'title' => "Kejar Tier {$nextTier['next']}",
                'description' => "Tinggal {$nextTier['gap']} poin lagi untuk naik ke tier {$nextTier['next']}.",
                'impact' => "Target {$nextTier['target']}",
                'url' => route('leaderboard.index'),
                'cta' => 'Lihat Leaderboard',
            ];
        }

        return array_slice($items, 0, 4);
    }

    /**
     * @param  Collection<int, Semester>  $approvedSemesters
     * @param  Collection<int, Contribution>  $contributions
     * @param  array<string, mixed>  $score
     * @return array<string, mixed>
     */
    private function buildSimulatorSeed(
        Collection $approvedSemesters,
        Collection $contributions,
        array $score,
        ScoreService $scoreService
    ): array {
        $totalSks = 0;
        $totalBobot = 0.0;
        $ipsList = [];

        foreach ($approvedSemesters as $semester) {
            foreach ($semester->courseGrades as $grade) {
                $sks = (int) $grade->sks;
                if ($sks <= 0) {
                    continue;
                }
                $totalSks += $sks;
                $totalBobot += (ScoreService::GRADE_WEIGHTS[$grade->nilai] ?? 0.0) * $sks;
            }
            $ipsList[] = $scoreService->hitungIps($semester);
        }

        $approvedContribRaw = $contributions
            ->where('status', Contribution::STATUS_APPROVED)
            ->sum(fn (Contribution $c) => ScoreService::CONTRIBUTION_POINTS[$c->tingkat] ?? 0);

        return [
            'totalSks' => $totalSks,
            'totalBobot' => round($totalBobot, 4),
            'ipsList' => $ipsList,
            'approvedSemesters' => $approvedSemesters->count(),
            'approvedContribRaw' => (int) $approvedContribRaw,
            'currentTotal' => (float) $score['total'],
            'currentTier' => (string) $score['tier'],
        ];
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
