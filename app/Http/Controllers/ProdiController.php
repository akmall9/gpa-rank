<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProdiRequest;
use App\Models\Prodi;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProdiController extends Controller
{
    public function index(): View
    {
        $prodis = Prodi::query()
            ->withCount('users')
            ->orderBy('nama')
            ->get();

        return view('admin.prodis.index', [
            'prodis' => $prodis,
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
