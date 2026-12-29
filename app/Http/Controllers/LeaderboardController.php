<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\University;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(Request $request, ScoreService $scoreService): View
    {
        $scope = (string) $request->query('scope', 'prodi');
        if (! in_array($scope, ['prodi', 'fakultas', 'universitas'], true)) {
            $scope = 'prodi';
        }

        $universities = University::orderBy('nama')->get();
        $allFaculties = Faculty::with('university')->orderBy('nama')->get();
        $allProdis = Prodi::with('faculty.university')->orderBy('nama')->get();

        $userProdi = $request->user()?->prodi?->loadMissing('faculty.university');

        $reqUniId = $request->query('university_id');
        $reqFacId = $request->query('faculty_id');
        $reqProdiId = $request->query('prodi_id');

        // Tentukan seleksi prodi / fakultas / universitas secara konsisten
        $selectedProdiId = null;
        $selectedFacultyId = null;
        $selectedUniversityId = null;

        if ($reqProdiId !== null && $reqProdiId !== '') {
            $foundProdi = $allProdis->firstWhere('id', (int) $reqProdiId);
            if ($foundProdi) {
                $selectedProdiId = $foundProdi->id;
                $selectedFacultyId = $foundProdi->faculty_id;
                $selectedUniversityId = $foundProdi->faculty?->university_id;
            }
        }

        if ($selectedFacultyId === null && $reqFacId !== null && $reqFacId !== '') {
            $foundFac = $allFaculties->firstWhere('id', (int) $reqFacId);
            if ($foundFac) {
                $selectedFacultyId = $foundFac->id;
                $selectedUniversityId = $foundFac->university_id;
            }
        }

        if ($selectedUniversityId === null && $reqUniId !== null && $reqUniId !== '') {
            $foundUni = $universities->firstWhere('id', (int) $reqUniId);
            if ($foundUni) {
                $selectedUniversityId = $foundUni->id;
            }
        }

        // Default bila belum dipilih di query
        if ($selectedUniversityId === null) {
            $selectedUniversityId = $userProdi?->faculty?->university_id ?? $universities->first()?->id;
        }

        $faculties = $selectedUniversityId !== null
            ? $allFaculties->where('university_id', $selectedUniversityId)->values()
            : $allFaculties;

        if ($selectedFacultyId === null) {
            $selectedFacultyId = $userProdi?->faculty_id ?? $faculties->first()?->id;
        }

        $prodis = $allProdis
            ->when($selectedUniversityId !== null && $allProdis->contains(fn (Prodi $p) => $p->faculty_id !== null), function ($collection) use ($selectedUniversityId) {
                $scoped = $collection->filter(fn (Prodi $p) => $p->faculty?->university_id === $selectedUniversityId)->values();

                return $scoped->isNotEmpty() ? $scoped : $collection;
            })
            ->values();

        if ($selectedProdiId === null && $scope === 'prodi') {
            $selectedProdiId = ($userProdi && $prodis->contains('id', $userProdi->id))
                ? $userProdi->id
                : $prodis->first()?->id;
        }

        $selectedUniversity = $selectedUniversityId ? $universities->firstWhere('id', $selectedUniversityId) : null;
        $selectedFaculty = $selectedFacultyId ? $allFaculties->firstWhere('id', $selectedFacultyId) : null;
        $selectedProdi = $selectedProdiId ? $allProdis->firstWhere('id', $selectedProdiId) : null;

        $search = trim((string) $request->query('q', ''));
        $angkatanQuery = $request->query('angkatan');
        $angkatanFilter = ($angkatanQuery !== null && $angkatanQuery !== '') ? (int) $angkatanQuery : null;
        $tierFilter = (string) $request->query('tier', '');
        $validTiers = ['Diamond', 'Gold', 'Silver', 'Bronze'];
        if (! in_array($tierFilter, $validTiers, true)) {
            $tierFilter = '';
        }

        $sortBy = (string) $request->query('sort', 'total');
        $validSorts = ['total', 'akademik', 'progres', 'konsistensi', 'kontribusi'];
        if (! in_array($sortBy, $validSorts, true)) {
            $sortBy = 'total';
        }

        $studentsQuery = User::query()
            ->with(['prodi.faculty.university', 'semesters.courseGrades', 'contributions'])
            ->where('role', User::ROLE_MAHASISWA)
            ->where('tampil_publik', true);

        $hasScopeTarget = false;
        if ($scope === 'universitas' && $selectedUniversityId !== null) {
            $studentsQuery->whereHas('prodi.faculty', fn ($f) => $f->where('university_id', $selectedUniversityId));
            $hasScopeTarget = true;
        } elseif ($scope === 'fakultas' && $selectedFacultyId !== null) {
            $studentsQuery->whereHas('prodi', fn ($p) => $p->where('faculty_id', $selectedFacultyId));
            $hasScopeTarget = true;
        } elseif ($scope === 'prodi' && $selectedProdiId !== null) {
            $studentsQuery->where('prodi_id', $selectedProdiId);
            $hasScopeTarget = true;
        }

        $allRankings = collect();
        $availableAngkatans = collect();
        $prodiStats = [
            'total_students' => 0,
            'avg_score' => 0.0,
            'top_score' => 0.0,
            'tiers' => [
                'Diamond' => 0,
                'Gold' => 0,
                'Silver' => 0,
                'Bronze' => 0,
            ],
        ];
        $myRankEntry = null;

        if ($hasScopeTarget) {
            $students = $studentsQuery->get();

            $availableAngkatans = $students
                ->pluck('angkatan')
                ->filter()
                ->unique()
                ->sortDesc()
                ->values();

            $allRankings = $students
                ->map(fn (User $student) => [
                    'user' => $student,
                    'score' => $scoreService->hitung($student),
                ])
                ->sort(function (array $a, array $b) {
                    $totalCmp = $b['score']['total'] <=> $a['score']['total'];
                    if ($totalCmp !== 0) {
                        return $totalCmp;
                    }

                    $akademikCmp = $b['score']['akademik'] <=> $a['score']['akademik'];
                    if ($akademikCmp !== 0) {
                        return $akademikCmp;
                    }

                    return strcmp($a['user']->name, $b['user']->name);
                })
                ->values()
                ->map(function (array $entry, int $index) {
                    $entry['rank'] = $index + 1;

                    return $entry;
                });

            if ($allRankings->isNotEmpty()) {
                $tierCounts = ['Diamond' => 0, 'Gold' => 0, 'Silver' => 0, 'Bronze' => 0];
                foreach ($allRankings as $entry) {
                    $t = $entry['score']['tier'];
                    if (isset($tierCounts[$t])) {
                        $tierCounts[$t]++;
                    }
                }

                $prodiStats = [
                    'total_students' => $allRankings->count(),
                    'avg_score' => round((float) $allRankings->avg(fn (array $r) => $r['score']['total']), 2),
                    'top_score' => (float) $allRankings->first()['score']['total'],
                    'tiers' => $tierCounts,
                ];

                if ($request->user()) {
                    $myIndex = $allRankings->search(fn (array $r) => $r['user']->id === $request->user()->id);
                    if ($myIndex !== false) {
                        $mine = $allRankings->get($myIndex);
                        $above = $myIndex > 0 ? $allRankings->get($myIndex - 1) : null;
                        $myRankEntry = [
                            'rank' => $mine['rank'],
                            'total' => $mine['score']['total'],
                            'tier' => $mine['score']['tier'],
                            'total_students' => $allRankings->count(),
                            'gap_to_above' => $above
                                ? round(max(0.0, (float) $above['score']['total'] - (float) $mine['score']['total']), 2)
                                : null,
                        ];
                    }
                }
            }
        }

        $hasActiveFilter = $search !== '' || $angkatanFilter !== null || $tierFilter !== '' || $sortBy !== 'total';

        $rankings = $allRankings
            ->when($search !== '', fn ($c) => $c->filter(
                fn (array $r) => str_contains(mb_strtolower($r['user']->name), mb_strtolower($search))
            ))
            ->when($angkatanFilter !== null, fn ($c) => $c->filter(
                fn (array $r) => (int) $r['user']->angkatan === $angkatanFilter
            ))
            ->when($tierFilter !== '', fn ($c) => $c->filter(
                fn (array $r) => $r['score']['tier'] === $tierFilter
            ))
            ->sort(function (array $a, array $b) use ($sortBy) {
                $primary = $b['score'][$sortBy] <=> $a['score'][$sortBy];
                if ($primary !== 0) {
                    return $primary;
                }

                return $a['rank'] <=> $b['rank'];
            })
            ->values();

        // Ringkasan perbandingan antar-prodi (pada universitas terpilih atau global)
        $allPublicByProdi = User::query()
            ->with(['semesters.courseGrades', 'contributions'])
            ->where('role', User::ROLE_MAHASISWA)
            ->where('tampil_publik', true)
            ->whereNotNull('prodi_id')
            ->get()
            ->groupBy('prodi_id');

        $prodiComparison = $prodis
            ->map(function (Prodi $prodi) use ($allPublicByProdi, $scoreService) {
                $group = $allPublicByProdi->get($prodi->id, collect());
                if ($group->isEmpty()) {
                    return null;
                }

                $scores = $group->map(fn (User $u) => $scoreService->hitung($u)['total']);

                return [
                    'prodi' => $prodi,
                    'count' => $group->count(),
                    'avg' => round((float) $scores->avg(), 2),
                    'top' => round((float) $scores->max(), 2),
                ];
            })
            ->filter()
            ->sortByDesc('avg')
            ->values();

        $scopeTitle = match ($scope) {
            'universitas' => $selectedUniversity?->label ?? 'Universitas',
            'fakultas' => $selectedFaculty
                ? "{$selectedFaculty->nama} — ".($selectedFaculty->university?->singkatan ?? $selectedFaculty->university?->nama)
                : 'Fakultas',
            default => $selectedProdi?->full_label ?? 'Program Studi',
        };

        return view('leaderboard.index', [
            'scope' => $scope,
            'scopeTitle' => $scopeTitle,
            'universities' => $universities,
            'faculties' => $faculties,
            'prodis' => $prodis,
            'selectedUniversity' => $selectedUniversity,
            'selectedUniversityId' => $selectedUniversityId,
            'selectedFaculty' => $selectedFaculty,
            'selectedFacultyId' => $selectedFacultyId,
            'selectedProdi' => $selectedProdi,
            'selectedProdiId' => $selectedProdiId,
            'rankings' => $rankings,
            'podium' => $allRankings->take(3),
            'prodiStats' => $prodiStats,
            'prodiComparison' => $prodiComparison,
            'myRankEntry' => $myRankEntry,
            'availableAngkatans' => $availableAngkatans,
            'filters' => [
                'q' => $search,
                'angkatan' => $angkatanFilter,
                'tier' => $tierFilter,
                'sort' => $sortBy,
            ],
            'hasActiveFilter' => $hasActiveFilter,
        ]);
    }

    public function share(User $user, ScoreService $scoreService): View
    {
        if (
            $user->role !== User::ROLE_MAHASISWA
            || ! $user->tampil_publik
            || ! $user->prodi_id
        ) {
            abort(404);
        }

        $user->load(['prodi.faculty.university', 'semesters.courseGrades', 'contributions']);

        $students = User::query()
            ->with(['semesters.courseGrades', 'contributions'])
            ->where('role', User::ROLE_MAHASISWA)
            ->where('tampil_publik', true)
            ->where('prodi_id', $user->prodi_id)
            ->get();

        $ranked = $students
            ->map(fn (User $student) => [
                'user' => $student,
                'score' => $scoreService->hitung($student),
            ])
            ->sort(function (array $a, array $b) {
                $totalCmp = $b['score']['total'] <=> $a['score']['total'];
                if ($totalCmp !== 0) {
                    return $totalCmp;
                }

                $akademikCmp = $b['score']['akademik'] <=> $a['score']['akademik'];
                if ($akademikCmp !== 0) {
                    return $akademikCmp;
                }

                return strcmp($a['user']->name, $b['user']->name);
            })
            ->values();

        $index = $ranked->search(fn (array $entry) => $entry['user']->id === $user->id);
        abort_if($index === false, 404);

        $entry = $ranked->get($index);
        $rank = $index + 1;
        $totalStudents = $ranked->count();
        $percentile = (int) max(1, ceil(($rank / max(1, $totalStudents)) * 100));

        $approvedSemesters = $user->semesters->where('status', Semester::STATUS_APPROVED);
        $totalSks = 0;
        $totalBobot = 0.0;
        foreach ($approvedSemesters as $semester) {
            foreach ($semester->courseGrades as $grade) {
                $sks = (int) $grade->sks;
                if ($sks <= 0) {
                    continue;
                }
                $totalSks += $sks;
                $totalBobot += (ScoreService::GRADE_WEIGHTS[$grade->nilai] ?? 0.0) * $sks;
            }
        }

        $ipkApproved = $totalSks > 0 ? round($totalBobot / $totalSks, 2) : 0.0;
        $shareUrl = route('leaderboard.share', $user);
        $shareText = sprintf(
            'Peringkat #%d dari %d (Top %d%%) di %s — Skor Komposit %s (Tier %s) di GPA Rank!',
            $rank,
            $totalStudents,
            $percentile,
            $user->prodi->full_label,
            number_format((float) $entry['score']['total'], 2),
            $entry['score']['tier']
        );

        return view('leaderboard.share', [
            'student' => $user,
            'score' => $entry['score'],
            'rank' => $rank,
            'totalStudents' => $totalStudents,
            'percentile' => $percentile,
            'approvedSemestersCount' => $approvedSemesters->count(),
            'ipkApproved' => $ipkApproved,
            'shareUrl' => $shareUrl,
            'shareText' => $shareText,
        ]);
    }
}
