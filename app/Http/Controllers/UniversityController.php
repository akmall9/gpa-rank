<?php

namespace App\Http\Controllers;

use App\Http\Requests\UniversityRequest;
use App\Models\University;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UniversityController extends Controller
{
    public function logo(University $university): Response|BinaryFileResponse|StreamedResponse
    {
        if (filled($university->logo_path) && Storage::disk('local')->exists($university->logo_path)) {
            return Storage::disk('local')->response($university->logo_path, null, [
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        $builtIn = $university->builtInLogoRelativePath();
        if ($builtIn !== null) {
            return response()->file(public_path($builtIn), [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        return response($university->generateFallbackSvg(), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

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
        $validated = $request->validated();
        $logoPath = null;

        if ($request->hasFile('logo')) {
            $logoPath = $this->storeLogo($request->file('logo'));
        }

        $university = University::create([
            'nama' => $validated['nama'],
            'singkatan' => $validated['singkatan'] ?? null,
            'logo_path' => $logoPath,
        ]);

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
        $validated = $request->validated();
        $logoPath = $university->logo_path;

        if ($request->hasFile('logo')) {
            $this->deleteLogo($logoPath);
            $logoPath = $this->storeLogo($request->file('logo'));
        } elseif ($request->boolean('remove_logo')) {
            $this->deleteLogo($logoPath);
            $logoPath = null;
        }

        $university->update([
            'nama' => $validated['nama'],
            'singkatan' => $validated['singkatan'] ?? null,
            'logo_path' => $logoPath,
        ]);

        return redirect()
            ->route('admin.universities.index')
            ->with('success', "Universitas \"{$university->nama}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, University $university): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $nama = $university->nama;
        $this->deleteLogo($university->logo_path);
        $university->delete();

        return redirect()
            ->route('admin.universities.index')
            ->with('success', "Universitas \"{$nama}\" berhasil dihapus.");
    }

    private function storeLogo(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $filename = Str::uuid().'.'.$ext;

        return $file->storeAs('universities/logos', $filename, 'local');
    }

    private function deleteLogo(?string $path): void
    {
        if (filled($path) && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
