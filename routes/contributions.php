<?php

/*
|--------------------------------------------------------------------------
| Routes M Daffa Haydar A — Kontribusi, Panel Admin (Verifikasi & Prodi) & Dashboard
|--------------------------------------------------------------------------
| Pemilik   : M Daffa Haydar A (L200240142) — branch: feature/kontribusi
| Kontrak   : Lihat AGENTS.md dan docs/jobdesk/anggota-3.md
|
| Route yang didaftarkan di file ini:
| - GET      /dashboard                                       -> dashboard                         (auth, verified)
| - RESOURCE /contributions                                   -> contributions.*                   (auth, role:mahasiswa)
| - GET      /contributions/{contribution}/bukti              -> contributions.bukti.download      (auth; cek ContributionPolicy::view)
| - GET      /admin/verifikasi                                -> admin.verifikasi.index            (auth, role:admin)
| - PATCH    /admin/verifikasi/semesters/{semester}           -> admin.verifikasi.semester         (auth, role:admin)
| - PATCH    /admin/verifikasi/contributions/{contribution}   -> admin.verifikasi.contribution     (auth, role:admin)
| - RESOURCE /admin/prodis (except show)                      -> admin.prodis.*                    (auth, role:admin)
|
| Catatan: Saat mendaftarkan route /dashboard di sini, hapus closure placeholder
| /dashboard yang ada di routes/web.php (hanya saat PR Daffa).
*/
