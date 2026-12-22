<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourseGradeRequest;
use App\Models\CourseGrade;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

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
