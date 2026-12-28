<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProdiRequest;
use App\Models\Faculty;
use App\Models\Prodi;
use App\Models\University;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProdiController extends Controller
{
    public function index(Request $request, ScoreService $scoreService): View
    {
        $admin = $request->user();
        $search = trim((string) $request->query('q', ''));
        $uniQuery = $request->query('university_id');
        $facQuery = $request->query('faculty_id');

        $universityFilter = $admin->isCampusAdmin()
            ? (int) $admin->university_id
            : (($uniQuery !== null && $uniQuery !== '') ? (int) $uniQuery : null);
        $facultyFilter = ($facQuery !== null && $facQuery !== '') ? (int) $facQuery : null;

        $prodis = Prodi::query()
            ->with([
                'faculty.university',
                'users' => fn ($q) => $q->where('role', User::ROLE_MAHASISWA)->with(['semesters.courseGrades', 'contributions']),
            ])
            ->when($universityFilter !== null, fn ($q) => $q->whereHas('faculty', fn ($f) => $f->where('university_id', $universityFilter)))
            ->when($facultyFilter !== null, fn ($q) => $q->where('faculty_id', $facultyFilter))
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

        $universities = $admin->isCampusAdmin()
            ? University::where('id', $admin->university_id)->get()
            : University::orderBy('nama')->get();

        $faculties = Faculty::query()
            ->with('university')
            ->when($universityFilter !== null, fn ($q) => $q->where('university_id', $universityFilter))
            ->orderBy('nama')
            ->get();

        return view('admin.prodis.index', [
            'prodis' => $prodis,
            'universities' => $universities,
            'faculties' => $faculties,
            'universityFilter' => $universityFilter,
            'facultyFilter' => $facultyFilter,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.prodis.create', [
            'faculties' => $this->manageableFaculties($request->user()),
        ]);
    }

    public function store(ProdiRequest $request): RedirectResponse
    {
        $admin = $request->user();
        $data = $request->validated();

        if ($admin->isCampusAdmin()) {
            $faculty = isset($data['faculty_id']) ? Faculty::find($data['faculty_id']) : null;
            abort_unless($faculty && $admin->canManageUniversity($faculty->university_id), 403);
        }

        $prodi = Prodi::create($data);

        return redirect()
            ->route('admin.prodis.index')
            ->with('success', "Program studi \"{$prodi->nama}\" berhasil ditambahkan.");
    }

    public function edit(Request $request, Prodi $prodi): View
    {
        $admin = $request->user();
        $prodi->load('faculty');
        abort_unless($admin->isSuperAdmin() || $admin->canManageUniversity($prodi->faculty?->university_id), 403);

        return view('admin.prodis.edit', [
            'prodi' => $prodi,
            'faculties' => $this->manageableFaculties($admin),
        ]);
    }

    public function update(ProdiRequest $request, Prodi $prodi): RedirectResponse
    {
        $admin = $request->user();
        $prodi->load('faculty');
        $data = $request->validated();

        if ($admin->isCampusAdmin()) {
            $targetFaculty = isset($data['faculty_id']) ? Faculty::find($data['faculty_id']) : null;
            abort_unless(
                $admin->canManageUniversity($prodi->faculty?->university_id)
                && $targetFaculty
                && $admin->canManageUniversity($targetFaculty->university_id),
                403
            );
        }

        $prodi->update($data);

        return redirect()
            ->route('admin.prodis.index')
            ->with('success', "Program studi \"{$prodi->nama}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Prodi $prodi): RedirectResponse
    {
        $admin = $request->user();
        $prodi->load('faculty');
        abort_unless($admin->isSuperAdmin() || $admin->canManageUniversity($prodi->faculty?->university_id), 403);

        $nama = $prodi->nama;
        $prodi->delete();

        return redirect()
            ->route('admin.prodis.index')
            ->with('success', "Program studi \"{$nama}\" berhasil dihapus.");
    }

    /**
     * @return Collection<int, Faculty>
     */
    private function manageableFaculties(User $admin)
    {
        return Faculty::query()
            ->with('university')
            ->when($admin->isCampusAdmin(), fn ($q) => $q->where('university_id', $admin->university_id))
            ->orderBy('nama')
            ->get();
    }
}
