<?php

namespace App\Http\Controllers;

use App\Http\Requests\VerifikasiRequest;
use App\Models\Contribution;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VerifikasiController extends Controller
{
    public function index(Request $request, ScoreService $scoreService): View
    {
        $allowedStatuses = ['pending', 'approved', 'rejected'];
        $statusFilter = $request->query('status', 'pending');
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'pending';
        }

        $search = trim((string) $request->query('q', ''));
        $prodiId = $request->query('prodi_id');
        $prodiFilter = ($prodiId !== null && $prodiId !== '') ? (int) $prodiId : null;
        $flaggedOnly = $request->boolean('flagged');

        $semesters = Semester::query()
            ->with(['user.prodi', 'courseGrades', 'user.semesters.courseGrades'])
            ->where('status', $statusFilter)
            ->when($prodiFilter !== null, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('prodi_id', $prodiFilter)))
            ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->latest('updated_at')
            ->get()
            ->map(function (Semester $semester) use ($scoreService) {
                $ips = $scoreService->hitungIps($semester);
                $totalSks = (int) $semester->courseGrades->sum('sks');

                $semester->ips = $ips;
                $semester->total_sks = $totalSks;
                $semester->flags = $this->buildSemesterFlags($semester, $ips, $totalSks, $scoreService);

                return $semester;
            })
            ->when($flaggedOnly, fn ($c) => $c->filter(fn (Semester $s) => ! empty($s->flags)))
            ->values();

        $contributions = Contribution::query()
            ->with('user.prodi')
            ->where('status', $statusFilter)
            ->when($prodiFilter !== null, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('prodi_id', $prodiFilter)))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('judul', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            }))
            ->latest('updated_at')
            ->get()
            ->map(function (Contribution $contribution) {
                $contribution->poin = ScoreService::CONTRIBUTION_POINTS[$contribution->tingkat] ?? 0;
                $contribution->flags = $this->buildContributionFlags($contribution);

                return $contribution;
            })
            ->when($flaggedOnly, fn ($c) => $c->filter(fn (Contribution $item) => ! empty($item->flags)))
            ->values();

        $cleanPendingSemesters = $statusFilter === 'pending'
            ? $semesters->filter(fn (Semester $s) => empty($s->flags))->count()
            : 0;
        $cleanPendingContributions = $statusFilter === 'pending'
            ? $contributions->filter(fn (Contribution $c) => empty($c->flags))->count()
            : 0;

        return view('admin.verifikasi.index', [
            'statusFilter' => $statusFilter,
            'prodis' => Prodi::orderBy('nama')->get(),
            'filters' => [
                'q' => $search,
                'prodi_id' => $prodiFilter,
                'flagged' => $flaggedOnly,
            ],
            'semesters' => $semesters,
            'contributions' => $contributions,
            'pendingSemestersCount' => Semester::where('status', Semester::STATUS_PENDING)->count(),
            'pendingContributionsCount' => Contribution::where('status', Contribution::STATUS_PENDING)->count(),
            'cleanPendingCount' => $cleanPendingSemesters + $cleanPendingContributions,
        ]);
    }

    public function bulkApproveClean(ScoreService $scoreService): RedirectResponse
    {
        $approvedSemesters = 0;
        $approvedContributions = 0;

        $pendingSemesters = Semester::query()
            ->with(['user.semesters.courseGrades', 'courseGrades'])
            ->where('status', Semester::STATUS_PENDING)
            ->get();

        foreach ($pendingSemesters as $semester) {
            $ips = $scoreService->hitungIps($semester);
            $totalSks = (int) $semester->courseGrades->sum('sks');
            $flags = $this->buildSemesterFlags($semester, $ips, $totalSks, $scoreService);

            if (empty($flags)) {
                $semester->update([
                    'status' => Semester::STATUS_APPROVED,
                    'catatan_verifikator' => 'Disetujui massal (lolos seluruh cek validasi otomatis).',
                ]);
                $approvedSemesters++;
            }
        }

        $pendingContributions = Contribution::query()
            ->where('status', Contribution::STATUS_PENDING)
            ->get();

        foreach ($pendingContributions as $contribution) {
            if (empty($this->buildContributionFlags($contribution))) {
                $contribution->update([
                    'status' => Contribution::STATUS_APPROVED,
                    'catatan_verifikator' => 'Disetujui massal (dokumen bukti terverifikasi ada).',
                ]);
                $approvedContributions++;
            }
        }

        $totalApproved = $approvedSemesters + $approvedContributions;

        if ($totalApproved === 0) {
            return redirect()
                ->route('admin.verifikasi.index')
                ->with('warning', 'Tidak ada antrean pending tanpa flag yang siap disetujui massal.');
        }

        return redirect()
            ->route('admin.verifikasi.index')
            ->with('success', "Berhasil menyetujui massal {$approvedSemesters} semester dan {$approvedContributions} kontribusi tanpa flag anomali.");
    }

    public function exportRekap(Request $request, ScoreService $scoreService): StreamedResponse
    {
        $prodiId = $request->query('prodi_id');
        $prodiFilter = ($prodiId !== null && $prodiId !== '') ? (int) $prodiId : null;

        $students = User::query()
            ->with(['prodi', 'semesters.courseGrades', 'contributions'])
            ->where('role', User::ROLE_MAHASISWA)
            ->when($prodiFilter !== null, fn ($q) => $q->where('prodi_id', $prodiFilter))
            ->get()
            ->map(fn (User $student) => [
                'user' => $student,
                'score' => $scoreService->hitung($student),
                'approved_semesters' => $student->semesters->where('status', Semester::STATUS_APPROVED)->count(),
                'approved_contributions' => $student->contributions->where('status', Contribution::STATUS_APPROVED)->count(),
            ])
            ->sortByDesc(fn (array $row) => $row['score']['total'])
            ->values();

        $filename = 'rekap-gpa-rank-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($students) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Peringkat',
                'Nama',
                'Email',
                'Prodi',
                'Angkatan',
                'Publik',
                'Semester Approved',
                'Kontribusi Approved',
                'Akademik',
                'Progres',
                'Konsistensi',
                'Kontribusi',
                'Skor Total',
                'Tier',
            ]);

            foreach ($students as $index => $row) {
                fputcsv($out, [
                    $index + 1,
                    $row['user']->name,
                    $row['user']->email,
                    $row['user']->prodi?->nama ?? '-',
                    $row['user']->angkatan ?? '-',
                    $row['user']->tampil_publik ? 'Ya' : 'Privat',
                    $row['approved_semesters'],
                    $row['approved_contributions'],
                    number_format($row['score']['akademik'], 2, '.', ''),
                    number_format($row['score']['progres'], 2, '.', ''),
                    number_format($row['score']['konsistensi'], 2, '.', ''),
                    number_format($row['score']['kontribusi'], 2, '.', ''),
                    number_format($row['score']['total'], 2, '.', ''),
                    $row['score']['tier'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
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
