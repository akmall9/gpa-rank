<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProdiRequest;
use App\Models\Prodi;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProdiController extends Controller
{
    public function index(Request $request, ScoreService $scoreService): View
    {
        $search = trim((string) $request->query('q', ''));

        $prodis = Prodi::query()
            ->with(['users' => fn ($q) => $q->where('role', User::ROLE_MAHASISWA)->with(['semesters.courseGrades', 'contributions'])])
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%"))
            ->orderBy('nama')
            ->get()
            ->map(function (Prodi $prodi) use ($scoreService) {
                $students = $prodi->users;
                $scores = $students->map(fn (User $u) => $scoreService->hitung($u));

                $prodi->users_count = $students->count();
                $prodi->public_count = $students->where('tampil_publik', true)->count();
                $prodi->avg_score = $scores->isNotEmpty()
                    ? round((float) $scores->avg('total'), 2)
                    : 0.0;
                $prodi->high_tier_count = $scores
                    ->filter(fn (array $s) => in_array($s['tier'], ['Gold', 'Diamond'], true))
                    ->count();

                return $prodi;
            });

        return view('admin.prodis.index', [
            'prodis' => $prodis,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.prodis.create');
    }

    public function store(ProdiRequest $request): RedirectResponse
    {
        $prodi = Prodi::create($request->validated());

        return redirect()
            ->route('admin.prodis.index')
            ->with('success', "Program studi \"{$prodi->nama}\" berhasil ditambahkan.");
    }

    public function edit(Prodi $prodi): View
    {
        return view('admin.prodis.edit', [
            'prodi' => $prodi,
        ]);
    }

    public function update(ProdiRequest $request, Prodi $prodi): RedirectResponse
    {
        $prodi->update($request->validated());

        return redirect()
            ->route('admin.prodis.index')
            ->with('success', "Program studi \"{$prodi->nama}\" berhasil diperbarui.");
    }

    public function destroy(Prodi $prodi): RedirectResponse
    {
        $nama = $prodi->nama;
        $prodi->delete();

        return redirect()
            ->route('admin.prodis.index')
            ->with('success', "Program studi \"{$nama}\" berhasil dihapus.");
    }
}
