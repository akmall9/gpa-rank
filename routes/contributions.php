<?php

/*
|--------------------------------------------------------------------------
| Routes Anggota 3 — Kontribusi, Verifikasi Admin & Dashboard
|--------------------------------------------------------------------------
| Pemilik   : Anggota 3 (M Daffa Haydar A) — branch: feature/kontribusi
| Kontrak   : Lihat AGENTS.md dan docs/jobdesk/anggota-3.md
|
| Route yang didaftarkan di file ini:
| - GET      /dashboard                                       -> dashboard                         (auth, verified)
| - RESOURCE /contributions                                   -> contributions.*                   (auth, role:mahasiswa)
| - GET      /contributions/{contribution}/bukti              -> contributions.bukti.download      (auth; cek ContributionPolicy::view)
| - GET      /admin/verifikasi                                -> admin.verifikasi.index            (auth, role:admin)
| - PATCH    /admin/verifikasi/semesters/{semester}           -> admin.verifikasi.semester         (auth, role:admin)
| - PATCH    /admin/verifikasi/contributions/{contribution}   -> admin.verifikasi.contribution     (auth, role:admin)
|
| Catatan: Saat mendaftarkan route /dashboard di sini, hapus closure placeholder
| /dashboard yang ada di routes/web.php (hanya saat PR Anggota 3).
*/
