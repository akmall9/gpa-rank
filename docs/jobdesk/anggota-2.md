# Jobdesk Gandhi Probo P — Akademik, `ScoreService`, Profil & Leaderboard

- **Pemilik:** Gandhi Probo P (`L200240128`)
- **Branch:** `feature/semester-nilai`
- **Status:** Terintegrasi di `main` (termasuk perluasan transkrip, bulk input nilai, leaderboard multi-cakupan Prodi/Fakultas/Universitas, kartu share PNG IG Story/Feed, dan isolasi Admin Kampus di `SemesterPolicy`)
- **Route File:** `routes/academic.php` *(serta `/profile` yang sudah ada di `routes/web.php`)*
- **Dokumen Kontrak Global:** Baca [../../AGENTS.md](../../AGENTS.md) terlebih dahulu.

> **Prioritas Tinggi:** `ScoreService` digunakan oleh fitur Leaderboard (Gandhi) dan Dashboard/Verifikasi (Daffa). Usahakan PR Gandhi di-merge lebih dulu agar Daffa dapat langsung mengintegrasikan `ScoreService`.

---

## 1. Prasyarat Sebelum Mulai

```bash
git checkout feature/semester-nilai
git fetch origin
git merge origin/main
```

Pastikan `routes/academic.php` dan migrasi `catatan_verifikator` pada `contributions` sudah ada di branch Anda.

---

## 2. Batas Kepemilikan File

### Boleh Dibuat / Diubah
- `routes/academic.php`
- `app/Policies/SemesterPolicy.php`
- `app/Services/ScoreService.php`
- `app/Http/Controllers/SemesterController.php`
- `app/Http/Controllers/CourseGradeController.php`
- `app/Http/Controllers/LeaderboardController.php`
- `app/Http/Controllers/ProfileController.php` *(sudah ada — perluas)*
- `app/Http/Requests/ProfileUpdateRequest.php` *(sudah ada — perluas)*
- `app/Http/Controllers/Auth/RegisteredUserController.php` *(sudah ada — perluas)*
- `app/Http/Requests/SemesterRequest.php`, `CourseGradeRequest.php` *(opsional)*
- `resources/views/semesters/*` (`index`, `create`, `show`, `edit`, `transcript`, partial form nilai dinamis)
- `resources/views/leaderboard/*` (`index`, `share`, `partials/content`)
- `resources/views/profile/partials/update-profile-information-form.blade.php`
- `resources/views/auth/register.blade.php` *(tambah field `prodi_id` & `angkatan` fungsional; styling akan dipoles Ahsanu)*
- `tests/Unit/ScoreServiceTest.php`
- `tests/Feature/SemesterTest.php`
- `tests/Feature/CourseGradeTest.php`
- `tests/Feature/LeaderboardTest.php`
- `tests/Feature/ProfileTest.php` *(sudah ada — perluas)*
- `tests/Feature/Auth/RegistrationTest.php` *(pastikan tetap lulus)*

### Dilarang Diubah
- `routes/web.php`, `routes/contributions.php`
- Semua file milik Daffa (`Contribution*`, `Verifikasi*`, `Prodi*`, `Dashboard*`, `resources/views/contributions/*`, `resources/views/admin/*`, `resources/views/dashboard.blade.php`)
- `resources/views/layouts/*`, `resources/views/components/*` (dikelola Ahsanu — UI/UX)

---

## 3. Spesifikasi Tugas Detail

### A. `App\Services\ScoreService`
Implementasikan kontrak persis seperti di [../../AGENTS.md](../../AGENTS.md#5-kontrak-scoreservice-dikerjakan-gandhi-dipakai-gandhi--daffa):
- `public function hitungIps(Semester $semester): float`
  - Bobot: `A=4.0, AB=3.5, B=3.0, BC=2.5, C=2.0, D=1.0, E=0.0`.
  - Gunakan `$semester->relationLoaded('courseGrades') ? $semester->courseGrades : $semester->courseGrades()->get()` agar efisien dengan eager loading.
  - Kembalikan `0.0` jika tidak ada mata kuliah atau total SKS `0`.
  - Bulatkan 2 desimal (`round(..., 2)`).
- `public function hitung(User $user): array`
  - Hanya hitung semester `approved` dan kontribusi `approved`.
  - Kembalikan tepat 6 key: `['total', 'tier', 'akademik', 'progres', 'konsistensi', 'kontribusi']`.
  - **Akademik:** `round((ipkApproved / 4.0) * 100, 2)` (IPK berbobot SKS lintas seluruh semester `approved`).
  - **Progres:** `round(min($countApproved / 8, 1) * 100, 2)`.
  - **Konsistensi:** `0.0` (`0` sem), `50.0` (`1` sem), `round(max(0.0, min(100.0, 100.0 - ($stdDev * 100.0))), 2)` (populasi stddev IPS antarsemester approved jika `>= 2`).
  - **Kontribusi:** `round(min($totalPoin, 100), 2)` (`kampus=10, nasional=25, internasional=50`).
  - **Total:** `round(0.40 * $akademik + 0.25 * $progres + 0.15 * $konsistensi + 0.20 * $kontribusi, 2)`.
  - **Tier:** `Diamond` (`>= 85`), `Gold` (`>= 70`), `Silver` (`>= 50`), `Bronze` (`< 50`).

### B. `App\Policies\SemesterPolicy`
- `view(User $user, Semester $semester)`: pemilik (`$semester->user_id === $user->id`), **Super Admin** (`$user->isSuperAdmin()`), atau **Admin Kampus** yang berwenang atas universitas pemilik (`$user->isCampusAdmin() && $user->canManageUniversity(...)`).
- `update`, `delete`, `submit`: pemilik **dan** `in_array($semester->status, [Semester::STATUS_DRAFT, Semester::STATUS_REJECTED], true)`.

### C. `SemesterController` & Upload KHS Private
- Route di `routes/academic.php`:
  - `semesters.*` (`auth`, `role:mahasiswa`)
  - `POST /semesters/{semester}/khs` → `semesters.khs.upload` (`auth`, `role:mahasiswa`)
  - `GET /semesters/{semester}/khs` → `semesters.khs.download` (`auth`, cek `Gate::authorize('view', $semester)`)
  - `POST /semesters/{semester}/submit` → `semesters.submit` (`auth`, `role:mahasiswa`)
- Aturan penting:
  - `semester_ke` integer `1..14`, unik per `user_id`.
  - Status awal selalu `Semester::STATUS_DRAFT`.
  - **Upload KHS:** `file|mimes:pdf,jpg,jpeg,png|max:2048`. Simpan di disk **`local`** (`storage/app/private`) dengan path `khs/{user_id}/semester-{semester_ke}-{uuid}.{ext}`. Hapus file lama saat mengganti KHS.
  - **Download KHS:** wajib cek `SemesterPolicy::view`; `404` bila kosong/hilang; sajikan lewat `Storage::disk('local')->download(...)`.
  - **Submit verifikasi:** cek `SemesterPolicy::submit`, wajibkan minimal 1 MK dan `khs_path` terisi, ubah `status` ke `pending`, kosongkan `catatan_verifikator`.
  - Tampilkan **IPS otomatis** (dari `ScoreService::hitungIps()`) dan total SKS, serta `catatan_verifikator` bila `rejected`.

### D. `CourseGradeController` (Input Nilai Dinamis)
- Route nested di `routes/academic.php` (`auth`, `role:mahasiswa`):
  - `POST /semesters/{semester}/grades` → `semesters.grades.store`
  - `PUT/PATCH /semesters/{semester}/grades/{courseGrade}` → `semesters.grades.update`
  - `DELETE /semesters/{semester}/grades/{courseGrade}` → `semesters.grades.destroy`
- Cek `SemesterPolicy::update` pada `$semester`. Pada `update`/`destroy`, pastikan `$courseGrade->semester_id === $semester->id` (bila tidak → `404`).
- Validasi: `nama_mk` (`required|string|max:120`), `sks` (`required|integer|min:1|max:6`), `nilai` (`Rule::in(['A', 'AB', 'B', 'BC', 'C', 'D', 'E'])`).
- Form nilai dinamis di `semesters/show.blade.php` boleh memakai Alpine.js untuk preview IPS langsung — nilai resmi tetap dihitung server oleh `ScoreService::hitungIps()`.

### E. Profil Mahasiswa & Registrasi
- **Profil (`ProfileController`, `ProfileUpdateRequest`):**
  - Kirim `$prodis = Prodi::orderBy('nama')->get();` ke view edit profil.
  - Validasi tambahan: `prodi_id` (`nullable|exists:prodis,id`), `angkatan` (`nullable|integer|min:2000|max:2100`), `tampil_publik` (`boolean`; normalisasi via `$request->boolean('tampil_publik')` atau hidden input `0`).
  - **Jangan** pernah memvalidasi atau meng-assign `role` di profil!
- **Registrasi (`RegisteredUserController`):**
  - Kirim `$prodis = Prodi::orderBy('nama')->get();`.
  - Validasi `prodi_id` (`nullable|exists:prodis,id`) dan `angkatan` (`nullable|integer|min:2000|max:2100`).
  - Tetapkan `'role' => User::ROLE_MAHASISWA` dan `'tampil_publik' => true` secara eksplisit.
  - Biarkan nullable agar `tests/Feature/Auth/RegistrationTest.php` tetap lulus.

### F. Leaderboard Per Prodi (Publik)
- Route di `routes/academic.php`:
  - `GET /leaderboard` → `leaderboard.index` (tanpa middleware `auth` — bisa diakses tamu).
- **Perhatian Layout Guest:** `layouts/navigation.blade.php` memanggil `Auth::user()->name`, jadi **jangan** langsung memakai `<x-app-layout>` untuk guest. Jika `layouts/public.blade.php` dari branch UI/UX sudah di-merge, gunakan itu; jika belum, bungkus dengan `@auth ... @else ... @endauth`.
- Logika:
  - Filter berdasarkan `?prodi_id=...` (default: prodi milik user login bila ada, atau prodi pertama).
  - Ambil user dengan `role = User::ROLE_MAHASISWA`, `tampil_publik = true`, dan `prodi_id = $selectedProdiId`. Eager-load `semesters.courseGrades`, `contributions`, dan `prodi`.
  - Hitung skor dengan `ScoreService::hitung($user)`, urutkan descending berdasarkan `total`, beri peringkat `1, 2, 3, ...`.
  - Tampilkan: Peringkat, Nama, Angkatan, Skor Total, Tier, dan 4 komponen (`Akademik`, `Progres`, `Konsistensi`, `Kontribusi`).

---

## 4. Acceptance Criteria & Test Wajib (PHPUnit)

1. **`tests/Unit/ScoreServiceTest.php`:**
   - `hitungIps()` benar untuk data kosong dan berbobot SKS berbeda (A–E).
   - `hitung()` hanya menghitung data `approved`, mengembalikan 6 key tepat, dan menguji seluruh kasus konsistensi (`0`, `1`, `2+`), batas `kontribusi` maks `100`, serta ambang tier (`Bronze`–`Diamond`).
2. **`tests/Feature/SemesterTest.php`:**
   - CRUD semester (unik per user), otorisasi pemilik/admin (`403` mahasiswa lain), upload KHS di disk `local`, download KHS terotorisasi, submit verifikasi wajib MK + KHS, tidak bisa edit/hapus saat `pending`/`approved`.
3. **`tests/Feature/CourseGradeTest.php`:**
   - CRUD mata kuliah pada `draft`/`rejected`, ditolak saat `pending`/`approved` atau bukan pemilik, validasi huruf mutu `A`–`E`.
4. **`tests/Feature/ProfileTest.php`:**
   - Update `prodi_id`, `angkatan`, `tampil_publik`; `role` tidak bisa diubah lewat `PATCH /profile`.
5. **`tests/Feature/LeaderboardTest.php`:**
   - Guest dapat mengakses `/leaderboard` (`200 OK`).
   - Filter `prodi_id` bekerja, admin dan mahasiswa `tampil_publik = false` tidak tampil, urutan sesuai `total` descending.

Verifikasi sebelum PR:
```bash
php artisan route:list --path=semesters
php artisan route:list --path=leaderboard
php artisan test
npm run build
```

---

## 5. Checklist Pull Request
- [x] Branch sudah di-merge dengan `origin/main` terbaru.
- [x] Tidak ada perubahan di luar daftar file Gandhi.
- [x] `ScoreService` memenuhi kontrak 100%.
- [x] KHS disimpan di disk `local` (`storage/app/private`) dan dilindungi `SemesterPolicy::view` (termasuk isolasi Admin Kampus).
- [x] Tidak ada `$request->all()` untuk operasi `User`.
- [x] Semua test PHPUnit lulus (`php artisan test`).
