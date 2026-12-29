<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourseGradeRequest;
use App\Models\CourseGrade;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CourseGradeController extends Controller
{
    public function store(CourseGradeRequest $request, Semester $semester): RedirectResponse
    {
        Gate::authorize('update', $semester);

        $semester->courseGrades()->create($request->validated());

        return redirect()
            ->route('semesters.show', $semester)
            ->with('success', 'Mata kuliah berhasil ditambahkan.');
    }

    public function storeBulk(Request $request, Semester $semester): RedirectResponse
    {
        Gate::authorize('update', $semester);

        $validated = $request->validate([
            'grades' => ['required', 'array', 'min:1', 'max:20'],
            'grades.*.nama_mk' => ['required', 'string', 'max:120'],
            'grades.*.sks' => ['required', 'integer', 'min:1', 'max:6'],
            'grades.*.nilai' => ['required', Rule::in(CourseGradeRequest::VALID_GRADES)],
        ]);

        DB::transaction(function () use ($semester, $validated) {
            foreach ($validated['grades'] as $gradeData) {
                $semester->courseGrades()->create([
                    'nama_mk' => $gradeData['nama_mk'],
                    'sks' => (int) $gradeData['sks'],
                    'nilai' => $gradeData['nilai'],
                ]);
            }
        });

        $count = count($validated['grades']);

        return redirect()
            ->route('semesters.show', $semester)
            ->with('success', "{$count} mata kuliah berhasil ditambahkan sekaligus.");
    }

    public function update(
        CourseGradeRequest $request,
        Semester $semester,
        CourseGrade $courseGrade
    ): RedirectResponse {
        Gate::authorize('update', $semester);

        abort_if($courseGrade->semester_id !== $semester->id, 404);

        $courseGrade->update($request->validated());

        return redirect()
            ->route('semesters.show', $semester)
            ->with('success', 'Nilai mata kuliah berhasil diperbarui.');
    }

    public function destroy(Semester $semester, CourseGrade $courseGrade): RedirectResponse
    {
        Gate::authorize('update', $semester);

        abort_if($courseGrade->semester_id !== $semester->id, 404);

        $courseGrade->delete();

        return redirect()
            ->route('semesters.show', $semester)
            ->with('success', 'Mata kuliah berhasil dihapus.');
    }
}
