<?php

namespace App\Http\Controllers;

use App\Http\Requests\UniversityRequest;
use App\Models\University;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UniversityController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $search = trim((string) $request->query('q', ''));

        $universities = University::query()
            ->withCount(['faculties', 'prodis'])
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%")->orWhere('singkatan', 'like', "%{$search}%"))
            ->orderBy('nama')
            ->get();

        return view('admin.universities.index', [
            'universities' => $universities,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return view('admin.universities.create');
    }

    public function store(UniversityRequest $request): RedirectResponse
    {
        $university = University::create($request->validated());

        return redirect()
            ->route('admin.universities.index')
            ->with('success', "Universitas \"{$university->nama}\" berhasil ditambahkan.");
    }

    public function edit(Request $request, University $university): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return view('admin.universities.edit', [
            'university' => $university,
        ]);
    }

    public function update(UniversityRequest $request, University $university): RedirectResponse
    {
        $university->update($request->validated());

        return redirect()
            ->route('admin.universities.index')
            ->with('success', "Universitas \"{$university->nama}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, University $university): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $nama = $university->nama;
        $university->delete();

        return redirect()
            ->route('admin.universities.index')
            ->with('success', "Universitas \"{$nama}\" berhasil dihapus.");
    }
}
