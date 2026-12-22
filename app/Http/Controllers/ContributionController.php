<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContributionRequest;
use App\Models\Contribution;
use App\Services\ScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContributionController extends Controller
{
    public function index(Request $request): View
    {
        $contributions = $request->user()
            ->contributions()
            ->latest()
            ->get();

        $approvedPoints = min(100, $contributions
            ->where('status', Contribution::STATUS_APPROVED)
            ->sum(fn (Contribution $c) => ScoreService::CONTRIBUTION_POINTS[$c->tingkat] ?? 0));

        return view('contributions.index', [
            'contributions' => $contributions,
            'approvedPoints' => $approvedPoints,
        ]);
    }

    public function create(): View
    {
        return view('contributions.create');
    }

    public function store(ContributionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $file = $request->file('bukti');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $filename = sprintf('%s.%s', Str::uuid(), $extension);
        $path = $file->storeAs("contributions/{$request->user()->id}", $filename, 'local');

        $contribution = $request->user()->contributions()->create([
            'judul' => $data['judul'],
            'kategori' => $data['kategori'],
            'tingkat' => $data['tingkat'],
            'bukti_path' => $path,
            'status' => Contribution::STATUS_PENDING,
            'catatan_verifikator' => null,
        ]);

        return redirect()
            ->route('contributions.show', $contribution)
            ->with('success', 'Kontribusi berhasil diajukan dan sedang menunggu verifikasi admin.');
    }

    public function show(Contribution $contribution): View
    {
        Gate::authorize('view', $contribution);

        return view('contributions.show', [
            'contribution' => $contribution,
            'canEdit' => Gate::allows('update', $contribution),
            'poin' => ScoreService::CONTRIBUTION_POINTS[$contribution->tingkat] ?? 0,
        ]);
    }

    public function edit(Contribution $contribution): View
    {
        Gate::authorize('update', $contribution);

        return view('contributions.edit', [
            'contribution' => $contribution,
        ]);
    }

    public function update(ContributionRequest $request, Contribution $contribution): RedirectResponse
    {
        Gate::authorize('update', $contribution);

        $data = $request->validated();
        $oldPath = $contribution->bukti_path;
        $newPath = $oldPath;

        if ($request->hasFile('bukti')) {
            $file = $request->file('bukti');
            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $filename = sprintf('%s.%s', Str::uuid(), $extension);
            $newPath = $file->storeAs("contributions/{$contribution->user_id}", $filename, 'local');
        }

        $updatePayload = [
            'judul' => $data['judul'],
            'kategori' => $data['kategori'],
            'tingkat' => $data['tingkat'],
            'bukti_path' => $newPath,
        ];

        if ($contribution->status === Contribution::STATUS_REJECTED) {
            $updatePayload['status'] = Contribution::STATUS_PENDING;
            $updatePayload['catatan_verifikator'] = null;
        }

        $contribution->update($updatePayload);

        if ($newPath !== $oldPath && $oldPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()
            ->route('contributions.show', $contribution)
            ->with('success', 'Data kontribusi berhasil diperbarui.');
    }

    public function destroy(Contribution $contribution): RedirectResponse
    {
        Gate::authorize('delete', $contribution);

        if ($contribution->bukti_path && Storage::disk('local')->exists($contribution->bukti_path)) {
            Storage::disk('local')->delete($contribution->bukti_path);
        }

        $contribution->delete();

        return redirect()
            ->route('contributions.index')
            ->with('success', 'Kontribusi berhasil dihapus.');
    }

    public function downloadBukti(Contribution $contribution): StreamedResponse
    {
        Gate::authorize('view', $contribution);

        if (blank($contribution->bukti_path) || ! Storage::disk('local')->exists($contribution->bukti_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($contribution->bukti_path);
    }
}
