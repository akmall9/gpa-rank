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

        $rankings = collect();

        if ($selectedProdiId !== null) {
            $students = User::query()
                ->with(['prodi', 'semesters.courseGrades', 'contributions'])
                ->where('role', User::ROLE_MAHASISWA)
                ->where('tampil_publik', true)
                ->where('prodi_id', $selectedProdiId)
                ->get();

            $rankings = $students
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
        }

        return view('leaderboard.index', [
            'prodis' => $prodis,
            'selectedProdi' => $selectedProdi,
            'selectedProdiId' => $selectedProdiId,
            'rankings' => $rankings,
        ]);
    }
}
