<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(Request $request, ScoreService $scoreService): View
    {
        $prodis = Prodi::orderBy('nama')->get();

        $requestedProdiId = $request->query('prodi_id');
        $selectedProdiId = null;

        if ($requestedProdiId !== null && $requestedProdiId !== '') {
            $selected = $prodis->firstWhere('id', (int) $requestedProdiId);
            $selectedProdiId = $selected?->id;
        } elseif ($request->user()?->prodi_id) {
            $selectedProdiId = $request->user()->prodi_id;
        } else {
            $selectedProdiId = $prodis->first()?->id;
        }

        $selectedProdi = $selectedProdiId ? $prodis->firstWhere('id', $selectedProdiId) : null;

        $search = trim((string) $request->query('q', ''));
        $angkatanQuery = $request->query('angkatan');
        $angkatanFilter = ($angkatanQuery !== null && $angkatanQuery !== '') ? (int) $angkatanQuery : null;
        $tierFilter = (string) $request->query('tier', '');
        $validTiers = ['Diamond', 'Gold', 'Silver', 'Bronze'];
        if (! in_array($tierFilter, $validTiers, true)) {
            $tierFilter = '';
        }

        $allRankings = collect();
        $availableAngkatans = collect();
        $prodiStats = [
            'total_students' => 0,
            'avg_score' => 0.0,
            'top_score' => 0.0,
        ];
        $myRankEntry = null;

        if ($selectedProdiId !== null) {
            $students = User::query()
                ->with(['prodi', 'semesters.courseGrades', 'contributions'])
                ->where('role', User::ROLE_MAHASISWA)
                ->where('tampil_publik', true)
                ->where('prodi_id', $selectedProdiId)
                ->get();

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
                $prodiStats = [
                    'total_students' => $allRankings->count(),
                    'avg_score' => round((float) $allRankings->avg(fn (array $r) => $r['score']['total']), 2),
                    'top_score' => (float) $allRankings->first()['score']['total'],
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

        $hasActiveFilter = $search !== '' || $angkatanFilter !== null || $tierFilter !== '';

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
            ->values();

        return view('leaderboard.index', [
            'prodis' => $prodis,
            'selectedProdi' => $selectedProdi,
            'selectedProdiId' => $selectedProdiId,
            'rankings' => $rankings,
            'podium' => $allRankings->take(3),
            'prodiStats' => $prodiStats,
            'myRankEntry' => $myRankEntry,
            'availableAngkatans' => $availableAngkatans,
            'filters' => [
                'q' => $search,
                'angkatan' => $angkatanFilter,
                'tier' => $tierFilter,
            ],
            'hasActiveFilter' => $hasActiveFilter,
        ]);
    }
}
