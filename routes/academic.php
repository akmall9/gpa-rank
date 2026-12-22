<?php

/*
|--------------------------------------------------------------------------
| Routes Gandhi Probo P — Akademik, Nilai, KHS & Leaderboard
|--------------------------------------------------------------------------
| Pemilik   : Gandhi Probo P (L200240128) — branch: feature/semester-nilai
| Kontrak   : Lihat AGENTS.md dan docs/jobdesk/anggota-2.md
|
| Route yang didaftarkan di file ini:
| - RESOURCE  /semesters                                     -> semesters.*              (auth, role:mahasiswa)
| - POST      /semesters/{semester}/khs                      -> semesters.khs.upload     (auth, role:mahasiswa)
| - GET       /semesters/{semester}/khs                      -> semesters.khs.download   (auth; cek SemesterPolicy::view)
| - POST      /semesters/{semester}/submit                   -> semesters.submit         (auth, role:mahasiswa)
| - POST      /semesters/{semester}/grades                   -> semesters.grades.store   (auth, role:mahasiswa)
| - PUT/PATCH /semesters/{semester}/grades/{courseGrade}     -> semesters.grades.update  (auth, role:mahasiswa)
| - DELETE    /semesters/{semester}/grades/{courseGrade}     -> semesters.grades.destroy (auth, role:mahasiswa)
| - GET       /leaderboard                                   -> leaderboard.index        (publik, tanpa auth)
|
| Catatan: /profile tetap berada di routes/web.php (dikelola Gandhi).
*/
