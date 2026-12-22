<?php

use App\Http\Controllers\ProfileController;
use App\Models\Prodi;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function (ScoreService $scoreService) {
    $liveRanksByProdi = [];

    try {
        if (Schema::hasTable('prodis') && Schema::hasTable('users')) {
            $prodis = Prodi::orderBy('nama')->get();
            $studentsByProdi = User::query()
                ->with(['semesters.courseGrades', 'contributions'])
                ->where('role', User::ROLE_MAHASISWA)
                ->where('tampil_publik', true)
                ->whereNotNull('prodi_id')
                ->get()
                ->groupBy('prodi_id');

            foreach ($prodis as $prodi) {
                $students = $studentsByProdi->get($prodi->id, collect());
                if ($students->isEmpty()) {
                    continue;
                }

                $rows = $students
                    ->map(function (User $student) use ($scoreService) {
                        $score = $scoreService->hitung($student);

                        return [
                            'name' => $student->name,
                            'year' => $student->angkatan ?? '-',
                            'ak' => $score['akademik'],
                            'kt' => $score['kontribusi'],
                            'total' => $score['total'],
                            'tier' => $score['tier'],
                        ];
                    })
                    ->sortByDesc('total')
                    ->take(5)
                    ->values()
                    ->all();

                $liveRanksByProdi['prodi-'.$prodi->id] = [
                    'prodi_id' => $prodi->id,
                    'label' => $prodi->nama,
                    'short' => $prodi->nama,
                    'rows' => $rows,
                ];
            }
        }
    } catch (\Throwable) {
        $liveRanksByProdi = [];
    }

    return view('welcome', [
        'liveRanksByProdi' => $liveRanksByProdi,
    ]);
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/academic.php';
require __DIR__.'/contributions.php';
