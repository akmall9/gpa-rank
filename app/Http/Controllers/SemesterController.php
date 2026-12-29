<?php

namespace App\Http\Controllers;

use App\Http\Requests\SemesterRequest;
use App\Models\Semester;
use App\Services\ScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SemesterController extends Controller
{
    public function index(Request $request, ScoreService $scoreService): View
    {
        $semesters = $request->user()
            ->semesters()
            ->with('courseGrades')
            ->orderBy('semester_ke')
            ->get()
            ->map(function (Semester $semester) use ($scoreService) {
                $semester->ips = $scoreService->hitungIps($semester);
                $semester->total_sks = (int) $semester->courseGrades->sum('sks');

                return $semester;
            });

        $approvedSemesters = $semesters->where('status', Semester::STATUS_APPROVED);
        $approvedSks = 0;
        $approvedBobot = 0.0;
        $approvedCourses = 0;

        foreach ($approvedSemesters as $approvedSem) {
            foreach ($approvedSem->courseGrades as $grade) {
                $sks = (int) $grade->sks;
                if ($sks <= 0) {
                    continue;
                }
                $approvedSks += $sks;
                $approvedBobot += (ScoreService::GRADE_WEIGHTS[$grade->nilai] ?? 0.0) * $sks;
                $approvedCourses++;
            }
        }

        $ipkApproved = $approvedSks > 0 ? round($approvedBobot / $approvedSks, 2) : 0.0;
        $approvedCount = $approvedSemesters->count();
        $progressPct = round(min($approvedCount / 8, 1.0) * 100.0, 1);

        return view('semesters.index', [
            'semesters' => $semesters,
            'academicSummary' => [
                'ipk_approved' => $ipkApproved,
                'approved_sks' => $approvedSks,
                'approved_courses' => $approvedCourses,
                'approved_semesters' => $approvedCount,
                'progress_pct' => $progressPct,
            ],
        ]);
    }

    public function create(): View
    {
        return view('semesters.create');
    }

    public function store(SemesterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $semester = $request->user()->semesters()->create([
            'semester_ke' => $data['semester_ke'],
            'status' => Semester::STATUS_DRAFT,
        ]);

        return redirect()
            ->route('semesters.show', $semester)
            ->with('success', "Semester {$semester->semester_ke} berhasil ditambahkan.");
    }

    public function show(Semester $semester, ScoreService $scoreService): View
    {
        Gate::authorize('view', $semester);

        $semester->load(['courseGrades' => fn ($query) => $query->orderBy('id')]);

        $ips = $scoreService->hitungIps($semester);
        $totalSks = (int) $semester->courseGrades->sum('sks');
        $gradeDistribution = $semester->courseGrades
            ->countBy('nilai')
            ->all();

        $readinessChecklist = [
            'has_grades' => $semester->courseGrades->isNotEmpty(),
            'sks_normal' => $totalSks >= 1 && $totalSks <= 24,
            'has_khs' => filled($semester->khs_path),
        ];

        return view('semesters.show', [
            'semester' => $semester,
            'ips' => $ips,
            'totalSks' => $totalSks,
            'canEdit' => Gate::allows('update', $semester),
            'gradeDistribution' => $gradeDistribution,
            'readinessChecklist' => $readinessChecklist,
            'khsIsImage' => in_array(strtolower(pathinfo((string) $semester->khs_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true),
            'khsIsPdf' => strtolower(pathinfo((string) $semester->khs_path, PATHINFO_EXTENSION)) === 'pdf',
        ]);
    }

    public function transcript(Request $request, ScoreService $scoreService): View
    {
        $user = $request->user()->load(['prodi.faculty.university', 'semesters.courseGrades', 'contributions']);

        $approvedSemesters = $user->semesters
            ->where('status', Semester::STATUS_APPROVED)
            ->sortBy('semester_ke')
            ->values()
            ->map(function (Semester $semester) use ($scoreService) {
                $semester->ips = $scoreService->hitungIps($semester);
                $semester->total_sks = (int) $semester->courseGrades->sum('sks');

                return $semester;
            });

        $totalSks = 0;
        $totalBobot = 0.0;
        foreach ($approvedSemesters as $sem) {
            foreach ($sem->courseGrades as $grade) {
                $sks = (int) $grade->sks;
                if ($sks <= 0) {
                    continue;
                }
                $totalSks += $sks;
                $totalBobot += (ScoreService::GRADE_WEIGHTS[$grade->nilai] ?? 0.0) * $sks;
            }
        }

        $ipk = $totalSks > 0 ? round($totalBobot / $totalSks, 2) : 0.0;
        $score = $scoreService->hitung($user);

        return view('semesters.transcript', [
            'user' => $user,
            'approvedSemesters' => $approvedSemesters,
            'totalSks' => $totalSks,
            'ipk' => $ipk,
            'score' => $score,
        ]);
    }

    public function edit(Semester $semester): View
    {
        Gate::authorize('update', $semester);

        return view('semesters.edit', [
            'semester' => $semester,
        ]);
    }

    public function update(SemesterRequest $request, Semester $semester): RedirectResponse
    {
        Gate::authorize('update', $semester);

        $semester->update([
            'semester_ke' => $request->validated('semester_ke'),
        ]);

        return redirect()
            ->route('semesters.show', $semester)
            ->with('success', 'Data semester berhasil diperbarui.');
    }

    public function destroy(Semester $semester): RedirectResponse
    {
        Gate::authorize('delete', $semester);

        if ($semester->khs_path && Storage::disk('local')->exists($semester->khs_path)) {
            Storage::disk('local')->delete($semester->khs_path);
        }

        $semester->delete();

        return redirect()
            ->route('semesters.index')
            ->with('success', 'Semester berhasil dihapus.');
    }

    public function uploadKhs(Request $request, Semester $semester): RedirectResponse
    {
        Gate::authorize('update', $semester);

        $request->validate([
            'khs' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'khs.required' => 'File KHS wajib dipilih.',
            'khs.mimes' => 'Format file KHS harus PDF, JPG, JPEG, atau PNG.',
            'khs.max' => 'Ukuran file KHS maksimal 2 MB.',
        ]);

        $file = $request->file('khs');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $filename = sprintf('semester-%d-%s.%s', $semester->semester_ke, Str::uuid(), $extension);
        $directory = "khs/{$semester->user_id}";

        $path = $file->storeAs($directory, $filename, 'local');

        $oldPath = $semester->khs_path;
        $semester->update([
            'khs_path' => $path,
        ]);

        if ($oldPath && $oldPath !== $path && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()
            ->route('semesters.show', $semester)
            ->with('success', 'Dokumen KHS berhasil diunggah.');
    }

    public function downloadKhs(Request $request, Semester $semester): StreamedResponse
    {
        Gate::authorize('view', $semester);

        if (blank($semester->khs_path) || ! Storage::disk('local')->exists($semester->khs_path)) {
            abort(404);
        }

        if ($request->boolean('inline')) {
            return Storage::disk('local')->response($semester->khs_path);
        }

        return Storage::disk('local')->download($semester->khs_path);
    }

    public function submit(Semester $semester): RedirectResponse
    {
        Gate::authorize('submit', $semester);

        if ($semester->courseGrades()->count() === 0) {
            return redirect()
                ->route('semesters.show', $semester)
                ->with('error', 'Minimal harus ada 1 mata kuliah sebelum mengajukan verifikasi.');
        }

        if (blank($semester->khs_path)) {
            return redirect()
                ->route('semesters.show', $semester)
                ->with('error', 'Dokumen KHS wajib diunggah sebelum mengajukan verifikasi.');
        }

        $semester->update([
            'status' => Semester::STATUS_PENDING,
            'catatan_verifikator' => null,
        ]);

        return redirect()
            ->route('semesters.show', $semester)
            ->with('success', 'Semester berhasil diajukan untuk verifikasi admin.');
    }
}
