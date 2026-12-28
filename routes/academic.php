<?php

use App\Http\Controllers\CourseGradeController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\SemesterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Gandhi Probo P — Akademik, Nilai, KHS & Leaderboard
|--------------------------------------------------------------------------
| Pemilik   : Gandhi Probo P (L200240128) — branch: feature/semester-nilai
| Kontrak   : Lihat AGENTS.md dan docs/jobdesk/anggota-2.md
*/

Route::middleware(['auth', 'role:mahasiswa'])->group(function () {
    Route::get('/semesters/transcript', [SemesterController::class, 'transcript'])
        ->name('semesters.transcript');

    Route::resource('semesters', SemesterController::class);

    Route::post('/semesters/{semester}/khs', [SemesterController::class, 'uploadKhs'])
        ->name('semesters.khs.upload');

    Route::post('/semesters/{semester}/submit', [SemesterController::class, 'submit'])
        ->name('semesters.submit');

    Route::post('/semesters/{semester}/grades/bulk', [CourseGradeController::class, 'storeBulk'])
        ->name('semesters.grades.bulk');

    Route::post('/semesters/{semester}/grades', [CourseGradeController::class, 'store'])
        ->name('semesters.grades.store');

    Route::match(['put', 'patch'], '/semesters/{semester}/grades/{courseGrade}', [CourseGradeController::class, 'update'])
        ->name('semesters.grades.update');

    Route::delete('/semesters/{semester}/grades/{courseGrade}', [CourseGradeController::class, 'destroy'])
        ->name('semesters.grades.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/semesters/{semester}/khs', [SemesterController::class, 'downloadKhs'])
        ->name('semesters.khs.download');
});

Route::get('/leaderboard', [LeaderboardController::class, 'index'])
    ->name('leaderboard.index');

Route::get('/leaderboard/share/{user}', [LeaderboardController::class, 'share'])
    ->name('leaderboard.share');
