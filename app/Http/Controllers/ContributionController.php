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
        $allContributions = $request->user()
            ->contributions()
            ->latest()
            ->get();

        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', '');
        $kategoriFilter = (string) $request->query('kategori', '');
        $tingkatFilter = (string) $request->query('tingkat', '');

        $validStatuses = [
            Contribution::STATUS_PENDING,
            Contribution::STATUS_APPROVED,
            Contribution::STATUS_REJECTED,
        ];
        $validKategoris = [
            Contribution::KATEGORI_LOMBA,
            Contribution::KATEGORI_SERTIFIKASI,
            Contribution::KATEGORI_ORGANISASI,
            Contribution::KATEGORI_PUBLIKASI,
        ];
        $validTingkats = [
            Contribution::TINGKAT_KAMPUS,
            Contribution::TINGKAT_NASIONAL,
            Contribution::TINGKAT_INTERNASIONAL,
        ];

        if (! in_array($statusFilter, $validStatuses, true)) {
            $statusFilter = '';
        }
        if (! in_array($kategoriFilter, $validKategoris, true)) {
            $kategoriFilter = '';
        }
        if (! in_array($tingkatFilter, $validTingkats, true)) {
            $tingkatFilter = '';
        }

        $contributions = $allContributions
            ->when($search !== '', fn ($c) => $c->filter(
                fn (Contribution $item) => str_contains(mb_strtolower($item->judul), mb_strtolower($search))
            ))
            ->when($statusFilter !== '', fn ($c) => $c->where('status', $statusFilter))
            ->when($kategoriFilter !== '', fn ($c) => $c->where('kategori', $kategoriFilter))
            ->when($tingkatFilter !== '', fn ($c) => $c->where('tingkat', $tingkatFilter))
            ->values();

        $approvedPoints = min(100, $allContributions
            ->where('status', Contribution::STATUS_APPROVED)
            ->sum(fn (Contribution $c) => ScoreService::CONTRIBUTION_POINTS[$c->tingkat] ?? 0));

        $pendingRawPoints = $allContributions
            ->where('status', Contribution::STATUS_PENDING)
            ->sum(fn (Contribution $c) => ScoreService::CONTRIBUTION_POINTS[$c->tingkat] ?? 0);

        $potentialPoints = min(100, $approvedPoints + $pendingRawPoints);
        $hasActiveFilter = $search !== '' || $statusFilter !== '' || $kategoriFilter !== '' || $tingkatFilter !== '';

        $categoryBreakdown = [];
        foreach ($validKategoris as $kat) {
            $items = $allContributions->where('kategori', $kat);
            $categoryBreakdown[$kat] = [
                'count' => $items->count(),
                'approved_points' => (int) $items
                    ->where('status', Contribution::STATUS_APPROVED)
                    ->sum(fn (Contribution $c) => ScoreService::CONTRIBUTION_POINTS[$c->tingkat] ?? 0),
            ];
        }

        return view('contributions.index', [
            'contributions' => $contributions,
            'totalCount' => $allContributions->count(),
            'approvedCount' => $allContributions->where('status', Contribution::STATUS_APPROVED)->count(),
            'pendingCount' => $allContributions->where('status', Contribution::STATUS_PENDING)->count(),
            'rejectedCount' => $allContributions->where('status', Contribution::STATUS_REJECTED)->count(),
            'approvedPoints' => $approvedPoints,
            'potentialPoints' => $potentialPoints,
            'categoryBreakdown' => $categoryBreakdown,
            'filters' => [
                'q' => $search,
                'status' => $statusFilter,
                'kategori' => $kategoriFilter,
                'tingkat' => $tingkatFilter,
            ],
            'hasActiveFilter' => $hasActiveFilter,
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

        $ext = strtolower(pathinfo((string) $contribution->bukti_path, PATHINFO_EXTENSION));
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png'], true);
        $isPdf = $ext === 'pdf';

        return view('contributions.show', [
            'contribution' => $contribution,
            'canEdit' => Gate::allows('update', $contribution),
            'poin' => ScoreService::CONTRIBUTION_POINTS[$contribution->tingkat] ?? 0,
            'isImage' => $isImage,
            'isPdf' => $isPdf,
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

    public function downloadBukti(Request $request, Contribution $contribution): StreamedResponse
    {
        Gate::authorize('view', $contribution);

        if (blank($contribution->bukti_path) || ! Storage::disk('local')->exists($contribution->bukti_path)) {
            abort(404);
        }

        if ($request->boolean('inline')) {
            return Storage::disk('local')->response($contribution->bukti_path);
        }

        return Storage::disk('local')->download($contribution->bukti_path);
    }
}
