# Jobdesk Anggota 1 — Fondasi, Akun, Prodi & Leaderboard

- **Pemilik:** *TBD — perlu pembagian ulang* *(sebelumnya Ahsanu Amal `L200240101`, berpindah ke peran [UI/UX](ui-ux.md))*
- **Branch:** `feature/setup-auth`
- **Dokumen Kontrak Global:** Baca [../../AGENTS.md](../../AGENTS.md) terlebih dahulu.

---

## 1. Prasyarat Sebelum Mulai

```bash
git checkout feature/setup-auth
git fetch origin
git merge origin/main
```

Pastikan fondasi migrasi (`2026_12_22_000001_add_catatan_verifikator_to_contributions_table.php`) dan `routes/account.php` sudah ada di branch Anda.

---

## 2. Batas Kepemilikan File

### Boleh Dibuat / Diubah
- `routes/account.php`
- `app/Http/Controllers/ProdiController.php`
- `app/Http/Controllers/LeaderboardController.php`
- `app/Http/Controllers/ProfileController.php` *(sudah ada — perluas)*
- `app/Http/Requests/ProfileUpdateRequest.php` *(sudah ada — perluas)*
- `app/Http/Requests/ProdiRequest.php` *(opsional)*
- `app/Http/Controllers/Auth/RegisteredUserController.php` *(sudah ada — perluas)*
- `resources/views/admin/prodis/*` (`index`, `create`, `edit`, `_form` bila perlu)
- `resources/views/leaderboard/index.blade.php`
- `resources/views/profile/partials/update-profile-information-form.blade.php`
- `resources/views/auth/register.blade.php`
- `tests/Feature/ProdiTest.php`
- `tests/Feature/LeaderboardTest.php`
- `tests/Feature/ProfileTest.php` *(sudah ada — tambahkan test field baru)*
- `tests/Feature/Auth/RegistrationTest.php` *(sesuaikan jika field registrasi berubah)*

### Dilarang Diubah
- `routes/web.php`, `routes/academic.php`, `routes/contributions.php`
- `app/Services/ScoreService.php`
- Semua file milik Anggota 2 (`Semester*`, `CourseGrade*`, `resources/views/semesters/*`)
- Semua file milik Anggota 3 (`Contribution*`, `Verifikasi*`, `Dashboard*`, `resources/views/contributions/*`, `resources/views/admin/verifikasi/*`, `resources/views/dashboard.blade.php`)
- `resources/views/layouts/navigation.blade.php` (sudah memakai guard `Route::has()`)

---

## 3. Spesifikasi Tugas Detail

### A. CRUD Prodi (Admin)
- Route di `routes/account.php` dengan middleware `['auth', 'role:admin']`:
  - `Route::resource('admin/prodis', ProdiController::class)->except(['show'])->names('admin.prodis');`
- Validasi: `nama` wajib, string, maks 100 karakter, unik di tabel `prodis` (abaikan ID sendiri saat update).
- Saat menghapus prodi: kolom `users.prodi_id` sudah menggunakan `nullOnDelete()` di migrasi. Tampilkan konfirmasi dan pesan flash sukses.
- Non-admin dan guest yang mengakses `/admin/prodis` wajib ditolak (`403` untuk mahasiswa, redirect login untuk guest).

### B. Perluasan Profil Mahasiswa
- Di `ProfileController@edit`: kirim daftar `$prodis = Prodi::orderBy('nama')->get();`.
- Di `ProfileUpdateRequest`: tambahkan validasi:
  - `prodi_id`: `nullable`, `exists:prodis,id`
  - `angkatan`: `nullable`, `integer`, `min:2000`, `max:2100` *(atau `date('Y') + 1`)*
  - `tampil_publik`: `boolean` *(normalisasi checkbox di view dengan hidden input `0` atau `$request->boolean('tampil_publik')`)*
- **PENTING:** Jangan pernah memvalidasi atau meng-assign `role` di profil!
- Perbarui `resources/views/profile/partials/update-profile-information-form.blade.php` untuk menampilkan pilihan Prodi, input Angkatan, dan toggle/checkbox `Tampilkan di Leaderboard Publik`.

### C. Registrasi Mahasiswa (Opsional tetapi Direkomendasikan)
- Di `RegisteredUserController@create`: kirim `$prodis = Prodi::orderBy('nama')->get();`.
- Di `RegisteredUserController@store`: tambahkan validasi `prodi_id` (`nullable`, `exists:prodis,id`) dan `angkatan` (`nullable`, `integer`, `min:2000`, `max:2100`).
- **PENTING:** Saat `User::create(...)`, tetapkan `'role' => User::ROLE_MAHASISWA` secara eksplisit (jangan dari request) dan `'tampil_publik' => true`.
- Pastikan `tests/Feature/Auth/RegistrationTest.php` tetap lulus (biarkan `prodi_id` dan `angkatan` nullable agar test registrasi standar Breeze tidak rusak).

### D. Leaderboard Per Prodi
- Route di `routes/account.php`:
  - `Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');` (akses **publik**, tanpa middleware `auth`).
- **Perhatian Layout Guest:** `layouts/navigation.blade.php` memanggil `Auth::user()->name`, sehingga **jangan** langsung memakai `<x-app-layout>` untuk pengunjung yang belum login. Gunakan pengecekan `@auth ... @else ... @endauth` (mis. wrapper khusus dengan navbar sederhana bagi guest, atau `<x-app-layout>` saat `@auth` dan layout publik saat `@guest`).
- Logika `LeaderboardController@index`:
  - Ambil semua `$prodis = Prodi::orderBy('nama')->get()`.
  - Filter prodi dari query string `?prodi_id=...` (default: prodi milik user login jika ada, atau prodi pertama).
  - Ambil mahasiswa yang memenuhi: `role = User::ROLE_MAHASISWA`, `tampil_publik = true`, dan `prodi_id = $selectedProdiId`. Eager-load `semesters.courseGrades`, `contributions`, dan `prodi` agar tidak N+1 query.
  - Hitung skor tiap mahasiswa menggunakan **`App\Services\ScoreService::hitung($user)`**.
  - Urutkan descending berdasarkan `total`, lalu beri nomor peringkat (`1, 2, 3, ...`).
  - Tampilkan: Peringkat, Nama, Angkatan, Skor Total, badge Tier (`Bronze`/`Silver`/`Gold`/`Diamond`), dan ringkasan 4 komponen (`Akademik`, `Progres`, `Konsistensi`, `Kontribusi`).
  - Mahasiswa dengan `tampil_publik = false` **tidak muncul** di daftar leaderboard publik.

---

## 4. Acceptance Criteria & Test Wajib (PHPUnit)

Tulis minimal test berikut:
1. **`ProdiTest`:**
   - Guest diarahkan ke login; mahasiswa mendapat `403`.
   - Admin dapat melihat daftar, menambah, mengubah, dan menghapus prodi.
   - Validasi `nama` wajib dan unik berjalan.
2. **`ProfileTest`:**
   - User dapat memperbarui `prodi_id`, `angkatan`, dan `tampil_publik`.
   - User **tidak dapat** mengubah `role` sendiri menjadi `admin` lewat `PATCH /profile`.
3. **`LeaderboardTest`:**
   - Guest dapat mengakses `GET /leaderboard` (`200 OK`) tanpa error `Auth::user()`.
   - Leaderboard memfilter mahasiswa berdasarkan `prodi_id`.
   - Mahasiswa dengan `tampil_publik = false` tidak tampil di leaderboard.
   - Urutan peringkat sesuai skor `total` tertinggi ke terendah (dari `ScoreService`).
   - Pastikan admin tidak tampil di leaderboard.

Verifikasi sebelum PR:
```bash
php artisan route:list --path=admin/prodis
php artisan route:list --path=leaderboard
php artisan test
npm run build
```

---

## 5. Checklist Pull Request
- [ ] Branch sudah di-merge dengan `origin/main` terbaru.
- [ ] Tidak ada perubahan di luar daftar file Anggota 1.
- [ ] Tidak ada `$request->all()` untuk operasi `User`.
- [ ] Semua test PHPUnit lulus (`php artisan test`).
