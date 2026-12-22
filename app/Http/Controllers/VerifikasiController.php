<?php

namespace App\Http\Controllers;

use App\Http\Requests\VerifikasiRequest;
use App\Models\Contribution;
use App\Models\Semester;
use App\Services\ScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    public function index(Request $request, ScoreService $scoreService): View
    {
        $allowedStatuses = ['pending', 'approved', 'rejected'];
        $statusFilter = $request->query('status', 'pending');
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'pending';
        }

        $semesters = Semester::query()
            ->with(['user.prodi', 'courseGrades', 'user.semesters.courseGrades'])
            ->where('status', $statusFilter)
            ->latest('updated_at')
            ->get()
            ->map(function (Semester $semester) use ($scoreService) {
                $ips = $scoreService->hitungIps($semester);
                $totalSks = (int) $semester->courseGrades->sum('sks');

                $semester->ips = $ips;
                $semester->total_sks = $totalSks;
                $semester->flags = $this->buildSemesterFlags($semester, $ips, $totalSks, $scoreService);

                return $semester;
            });

        $contributions = Contribution::query()
            ->with('user.prodi')
            ->where('status', $statusFilter)
            ->latest('updated_at')
            ->get()
            ->map(function (Contribution $contribution) {
                $contribution->poin = ScoreService::CONTRIBUTION_POINTS[$contribution->tingkat] ?? 0;
                $contribution->flags = $this->buildContributionFlags($contribution);

                return $contribution;
            });

        return view('admin.verifikasi.index', [
            'statusFilter' => $statusFilter,
            'semesters' => $semesters,
            'contributions' => $contributions,
            'pendingSemestersCount' => Semester::where('status', Semester::STATUS_PENDING)->count(),
            'pendingContributionsCount' => Contribution::where('status', Contribution::STATUS_PENDING)->count(),
        ]);
    }

    public function verifikasiSemester(VerifikasiRequest $request, Semester $semester): RedirectResponse
    {
        $data = $request->validated();

        $semester->update([
            'status' => $data['status'],
            'catatan_verifikator' => filled($data['catatan_verifikator'] ?? null)
                ? $data['catatan_verifikator']
                : null,
        ]);

        $label = $data['status'] === Semester::STATUS_APPROVED ? 'disetujui' : 'ditolak';

        return redirect()
            ->route('admin.verifikasi.index')
            ->with('success', "Semester {$semester->semester_ke} milik {$semester->user->name} berhasil {$label}.");
    }

    public function verifikasiContribution(VerifikasiRequest $request, Contribution $contribution): RedirectResponse
    {
        $data = $request->validated();

        $contribution->update([
            'status' => $data['status'],
            'catatan_verifikator' => filled($data['catatan_verifikator'] ?? null)
                ? $data['catatan_verifikator']
                : null,
        ]);

        $label = $data['status'] === Contribution::STATUS_APPROVED ? 'disetujui' : 'ditolak';

        return redirect()
            ->route('admin.verifikasi.index')
            ->with('success', "Kontribusi \"{$contribution->judul}\" berhasil {$label}.");
    }

    /**
     * Bangun flag validasi otomatis (non-blocking) untuk membantu verifikasi admin.
     *
     * @return array<int, array{label: string, severity: string}>
     */
    private function buildSemesterFlags(
        Semester $semester,
        float $ips,
        int $totalSks,
        ScoreService $scoreService
    ): array {
        $flags = [];

        if (blank($semester->khs_path) || ! Storage::disk('local')->exists($semester->khs_path)) {
            $flags[] = ['label' => 'KHS belum diunggah', 'severity' => 'danger'];
        }

        if ($semester->courseGrades->isEmpty()) {
            $flags[] = ['label' => 'Belum ada mata kuliah', 'severity' => 'danger'];
        }

        if ($totalSks < 1 || $totalSks > 24) {
            $flags[] = ['label' => "Total SKS tidak wajar ({$totalSks} SKS)", 'severity' => 'warning'];
        }

        $previousSemester = $semester->user?->semesters
            ?->filter(fn (Semester $s) => $s->semester_ke < $semester->semester_ke && $s->courseGrades->isNotEmpty())
            ->sortByDesc('semester_ke')
            ->first();

        if ($previousSemester && $semester->courseGrades->isNotEmpty()) {
            $prevIps = $scoreService->hitungIps($previousSemester);
            $diff = abs($ips - $prevIps);

            if ($diff > 1.50) {
                $formattedDiff = number_format($diff, 2);
                $flags[] = [
                    'label' => "Lonjakan IPS ekstrem (Δ {$formattedDiff} dari Sem {$previousSemester->semester_ke})",
                    'severity' => 'warning',
                ];
            }
        }

        return $flags;
    }

    /**
     * @return array<int, array{label: string, severity: string}>
     */
    private function buildContributionFlags(Contribution $contribution): array
    {
        $flags = [];

        if (blank($contribution->bukti_path) || ! Storage::disk('local')->exists($contribution->bukti_path)) {
            $flags[] = ['label' => 'File bukti tidak ditemukan', 'severity' => 'danger'];
        }

        return $flags;
    }
}
