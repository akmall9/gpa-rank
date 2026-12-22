<?php

/*
|--------------------------------------------------------------------------
| Routes Anggota 1 — Fondasi, Akun, Prodi & Leaderboard
|--------------------------------------------------------------------------
| Pemilik   : Anggota 1 (TBD — perlu pembagian ulang) — branch: feature/setup-auth
| Kontrak   : Lihat AGENTS.md dan docs/jobdesk/anggota-1.md
|
| Route yang didaftarkan di file ini:
| - GET    /leaderboard                   -> leaderboard.index         (publik)
| - RESOURCE /admin/prodis (except show)  -> admin.prodis.*            (auth, role:admin)
|
| Catatan: /profile tetap berada di routes/web.php.
*/
