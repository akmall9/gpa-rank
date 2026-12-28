<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacultyRequest;
use App\Models\Faculty;
use App\Models\University;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->user();
        $search = trim((string) $request->query('q', ''));
        $uniQuery = $request->query('university_id');
        $universityFilter = $admin->isCampusAdmin()
            ? (int) $admin->university_id
            : (($uniQuery !== null && $uniQuery !== '') ? (int) $uniQuery : null);

        $faculties = Faculty::query()
            ->with('university')
            ->withCount('prodis')
            ->when($universityFilter !== null, fn ($q) => $q->where('university_id', $universityFilter))
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%"))
            ->orderBy('nama')
            ->get();

        $universities = $admin->isCampusAdmin()
            ? University::where('id', $admin->university_id)->get()
            : University::orderBy('nama')->get();

        return view('admin.faculties.index', [
            'faculties' => $faculties,
            'universities' => $universities,
            'universityFilter' => $universityFilter,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $admin = $request->user();
        $universities = $admin->isCampusAdmin()
            ? University::where('id', $admin->university_id)->get()
            : University::orderBy('nama')->get();

        return view('admin.faculties.create', [
            'universities' => $universities,
        ]);
    }

    public function store(FacultyRequest $request): RedirectResponse
    {
        $admin = $request->user();
        $data = $request->validated();

        abort_unless($admin->canManageUniversity((int) $data['university_id']), 403);

        $faculty = Faculty::create($data);

        return redirect()
            ->route('admin.faculties.index')
            ->with('success', "Fakultas \"{$faculty->nama}\" berhasil ditambahkan.");
    }

    public function edit(Request $request, Faculty $faculty): View
    {
        $admin = $request->user();
        abort_unless($admin->canManageUniversity($faculty->university_id), 403);

        $universities = $admin->isCampusAdmin()
            ? University::where('id', $admin->university_id)->get()
            : University::orderBy('nama')->get();

        return view('admin.faculties.edit', [
            'faculty' => $faculty,
            'universities' => $universities,
        ]);
    }

    public function update(FacultyRequest $request, Faculty $faculty): RedirectResponse
    {
        $admin = $request->user();
        $data = $request->validated();

        abort_unless(
            $admin->canManageUniversity($faculty->university_id)
            && $admin->canManageUniversity((int) $data['university_id']),
            403
        );

        $faculty->update($data);

        return redirect()
            ->route('admin.faculties.index')
            ->with('success', "Fakultas \"{$faculty->nama}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Faculty $faculty): RedirectResponse
    {
        abort_unless($request->user()->canManageUniversity($faculty->university_id), 403);

        $nama = $faculty->nama;
        $faculty->delete();

        return redirect()
            ->route('admin.faculties.index')
            ->with('success', "Fakultas \"{$nama}\" berhasil dihapus.");
    }
}
