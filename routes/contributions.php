<?php

use App\Http\Controllers\ContributionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\ProdiController;
use App\Http\Controllers\UniversityController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes M Daffa Haydar A — Kontribusi, Panel Admin (Verifikasi & Prodi) & Dashboard
|--------------------------------------------------------------------------
| Pemilik   : M Daffa Haydar A (L200240142) — branch: feature/kontribusi
| Kontrak   : Lihat AGENTS.md dan docs/jobdesk/anggota-3.md
*/

Route::get('/universities/{university}/logo', [UniversityController::class, 'logo'])
    ->name('universities.logo');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'role:mahasiswa'])->group(function () {
    Route::resource('contributions', ContributionController::class);
});

Route::middleware('auth')->group(function () {
    Route::get('/contributions/{contribution}/bukti', [ContributionController::class, 'downloadBukti'])
        ->name('contributions.bukti.download');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/verifikasi', [VerifikasiController::class, 'index'])
        ->name('verifikasi.index');

    Route::get('/verifikasi/export', [VerifikasiController::class, 'exportRekap'])
        ->name('verifikasi.export');

    Route::post('/verifikasi/bulk-approve', [VerifikasiController::class, 'bulkApproveClean'])
        ->name('verifikasi.bulk-approve');

    Route::patch('/verifikasi/semesters/{semester}', [VerifikasiController::class, 'verifikasiSemester'])
        ->name('verifikasi.semester');

    Route::patch('/verifikasi/contributions/{contribution}', [VerifikasiController::class, 'verifikasiContribution'])
        ->name('verifikasi.contribution');

    Route::resource('universities', UniversityController::class)->except(['show']);

    Route::resource('faculties', FacultyController::class)->except(['show']);

    Route::resource('prodis', ProdiController::class)->except(['show']);
});
