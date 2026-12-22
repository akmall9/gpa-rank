# Jobdesk Anggota 2 — Akademik (Semester, Nilai Mata Kuliah, KHS & ScoreService)

- **Pemilik:** Gandhi Probo P (`L200240128`)
- **Branch:** `feature/semester-nilai`
- **Dokumen Kontrak Global:** Baca [../../AGENTS.md](../../AGENTS.md) terlebih dahulu.

> **Prioritas Tinggi:** `ScoreService` digunakan oleh Anggota 1 (`LeaderboardController`) dan Anggota 3 (`DashboardController`). Usahakan PR Anggota 2 (minimal `ScoreService` + test) selesai dan di-merge lebih dulu.

---

## 1. Prasyarat Sebelum Mulai

```bash
git checkout feature/semester-nilai
git fetch origin
git merge origin/main
```

Pastikan `routes/academic.php` sudah ada di branch Anda.

---

## 2. Batas Kepemilikan File

### Boleh Dibuat / Diubah
- `routes/academic.php`
- `app/Policies/SemesterPolicy.php`
- `app/Services/ScoreService.php`
- `app/Http/Controllers/SemesterController.php`
- `app/Http/Controllers/CourseGradeController.php`
- `app/Http/Requests/SemesterRequest.php` *(opsional)*
- `app/Http/Requests/CourseGradeRequest.php` *(opsional)*
- `resources/views/semesters/*` (`index`, `create`, `show`, `edit`, partial form nilai dinamis)
- `tests/Unit/ScoreServiceTest.php`
- `tests/Feature/SemesterTest.php`
- `tests/Feature/CourseGradeTest.php`

### Dilarang Diubah
- `routes/web.php`, `routes/account.php`, `routes/contributions.php`
- Semua file milik Anggota 1 (`Prodi*`, `Leaderboard*`, `Profile*`, `RegisteredUserController`)
- Semua file milik Anggota 3 (`Contribution*`, `Verifikasi*`, `Dashboard*`)
- `resources/views/layouts/navigation.blade.php` (sudah memakai guard `Route::has()`)

---

## 3. Spesifikasi Tugas Detail

### A. `App\Services\ScoreService`
Implementasikan kontrak persis seperti di [../../AGENTS.md](../../AGENTS.md#5-kontrak-scoreservice-dikerjakan-anggota-2-dipakai-anggota-1--3):
- `public function hitungIps(Semester $semester): float`
  - Bobot: `A=4.0, AB=3.5, B=3.0, BC=2.5, C=2.0, D=1.0, E=0.0`.
  - Gunakan `$semester->relationLoaded('courseGrades') ? $semester->courseGrades : $semester->courseGrades()->get()` agar efisien dengan eager loading.
  - Kembalikan `0.0` jika tidak ada mata kuliah atau total SKS `0`.
  - Bulatkan 2 desimal (`round(..., 2)`).
- `public function hitung(User $user): array`
  - Gunakan relasi ter-eager-load jika sudah dimuat (`relationLoaded`).
  - Hanya hitung semester `approved` dan kontribusi `approved`.
  - Kembalikan tepat 6 key:
    `['total', 'tier', 'akademik', 'progres', 'konsistensi', 'kontribusi']`.
  - **Akademik:** `round((ipkApproved / 4.0) * 100, 2)` (IPK berbobot SKS lintas seluruh semester `approved`).
  - **Progres:** `round(min($countApproved / 8, 1) * 100, 2)`.
  - **Konsistensi:** `0.0` (jika `0` semester approved), `50.0` (jika `1` semester approved), `round(max(0.0, min(100.0, 100.0 - ($stdDev * 100.0))), 2)` (populasi stddev IPS antarsemester approved jika `>= 2`).
  - **Kontribusi:** `round(min($totalPoin, 100), 2)` (`kampus=10, nasional=25, internasional=50`).
  - **Total:** `round(0.40 * $akademik + 0.25 * $progres + 0.15 * $konsistensi + 0.20 * $kontribusi, 2)`.
  - **Tier:** `Diamond` (`>= 85`), `Gold` (`>= 70`), `Silver` (`>= 50`), `Bronze` (`< 50`).

### B. `App\Policies\SemesterPolicy`
- `view(User $user, Semester $semester)`: `$semester->user_id === $user->id || $user->role === User::ROLE_ADMIN`.
- `update(User $user, Semester $semester)`: pemilik **dan** `in_array($semester->status, [Semester::STATUS_DRAFT, Semester::STATUS_REJECTED], true)`.
- `delete(User $user, Semester $semester)`: sama dengan `update`.
- `submit(User $user, Semester $semester)`: sama dengan `update`.

*(Di Laravel 11, policy dengan konvensi `App\Policies\{Model}Policy` ditemukan otomatis — tidak wajib edit `AppServiceProvider`.)*

### C. `SemesterController` & Upload KHS Private
- Route di `routes/academic.php`:
  - `semesters.*` (`auth`, `role:mahasiswa`)
  - `POST /semesters/{semester}/khs` → `semesters.khs.upload` (`auth`, `role:mahasiswa`)
  - `GET /semesters/{semester}/khs` → `semesters.khs.download` (`auth`, cek `Gate::authorize('view', $semester)`)
  - `POST /semesters/{semester}/submit` → `semesters.submit` (`auth`, `role:mahasiswa`)
- Aturan penting:
  - `semester_ke` integer `1..14`, unik per `user_id` (`Rule::unique('semesters')->where('user_id', $request->user()->id)`).
  - Status awal selalu `Semester::STATUS_DRAFT`.
  - **Upload KHS:** validasi `file`, `mimes:pdf,jpg,jpeg,png`, `max:2048`. Simpan ke disk **`local`** (`storage/app/private`) dengan path `khs/{user_id}/semester-{semester_ke}-{uuid}.{ext}`. Hapus file lama di disk `local` jika mengganti KHS.
  - **Download KHS:** wajib cek `SemesterPolicy::view`. Kembalikan `404` jika `khs_path` kosong atau file tidak ada di disk `local`. Layani lewat `Storage::disk('local')->download(...)` (atau `response()->file(...)` untuk preview inline).
  - **Submit verifikasi (`semesters.submit`):** cek `SemesterPolicy::submit`. Wajibkan minimal 1 mata kuliah dan `khs_path` tidak kosong. Ubah `status` menjadi `Semester::STATUS_PENDING` dan kosongkan `catatan_verifikator` bila sebelumnya `rejected`.
  - Tampilkan **IPS otomatis** (dari `ScoreService::hitungIps($semester)`) dan total SKS di halaman `index` dan `show`, serta tampilkan `catatan_verifikator` bila status `rejected`.

### D. `CourseGradeController` (Input Nilai Dinamis)
- Route nested di `routes/academic.php` (`auth`, `role:mahasiswa`):
  - `POST /semesters/{semester}/grades` → `semesters.grades.store`
  - `PUT/PATCH /semesters/{semester}/grades/{courseGrade}` → `semesters.grades.update`
  - `DELETE /semesters/{semester}/grades/{courseGrade}` → `semesters.grades.destroy`
- Aturan penting:
  - Cek `SemesterPolicy::update` pada `$semester` (mahasiswa lain → `403`, semester `pending`/`approved` → `403`).
  - Pada `update`/`destroy`, pastikan `$courseGrade->semester_id === $semester->id` (jika tidak → `404`).
  - Validasi: `nama_mk` (`required|string|max:120`), `sks` (`required|integer|min:1|max:6`), `nilai` (`required`, `Rule::in(['A', 'AB', 'B', 'BC', 'C', 'D', 'E'])`).
  - Input nilai di UI (`semesters/show.blade.php`) dapat memakai Alpine.js (sudah tersedia di Breeze) untuk menambah/mengedit baris mata kuliah secara dinamis dan menampilkan preview IPS langsung — tetapi **nilai resmi IPS tetap dihitung server** oleh `ScoreService::hitungIps()`.

---

## 4. Acceptance Criteria & Test Wajib (PHPUnit)

1. **`tests/Unit/ScoreServiceTest.php`:**
   - `hitungIps()` mengembalikan `0.0` jika kosong, dan benar dengan bobot SKS berbeda (A/AB/B/BC/C/D/E).
   - `hitung()` mengabaikan semester `draft`/`pending`/`rejected` dan kontribusi `pending`/`rejected`.
   - `hitung()` mengembalikan struktur 6 key yang tepat.
   - Uji kasus `0`, `1` (konsistensi `50.0`), `2+` semester sama (konsistensi `100.0`), dan `2+` semester fluktuatif.
   - Uji batas poin `kontribusi` maks `100`.
   - Uji seluruh batas tier (`Bronze < 50`, `Silver 50–69.99`, `Gold 70–84.99`, `Diamond >= 85`).
2. **`tests/Feature/SemesterTest.php`:**
   - Mahasiswa dapat membuat semester (unik per user), mengedit/menghapus saat `draft`/`rejected`.
   - Mahasiswa lain tidak bisa melihat/mengedit/menghapus semester bukan miliknya (`403`).
   - Upload KHS tersimpan di disk `local` (`Storage::fake('local')`), bukan `public`.
   - Download KHS diizinkan untuk pemilik & admin, ditolak untuk mahasiswa lain (`403`).
   - Ajukan verifikasi gagal jika belum ada MK atau belum ada KHS; berhasil ubah ke `pending` jika lengkap.
   - Semester `pending`/`approved` tidak bisa diedit/dihapus (`403`).
3. **`tests/Feature/CourseGradeTest.php`:**
   - Tambah/ubah/hapus mata kuliah pada semester `draft`/`rejected`.
   - Tidak bisa mengubah mata kuliah milik user lain atau pada semester `pending`/`approved`.
   - Validasi huruf mutu di luar `A, AB, B, BC, C, D, E` ditolak.

Verifikasi sebelum PR:
```bash
php artisan route:list --path=semesters
php artisan test
npm run build
```

---

## 5. Checklist Pull Request
- [ ] Branch sudah di-merge dengan `origin/main` terbaru.
- [ ] Tidak ada perubahan di luar daftar file Anggota 2.
- [ ] `ScoreService` memenuhi kontrak 100% (method name, parameter, 6 key return, rumus).
- [ ] KHS disimpan di disk `local` (`storage/app/private`) dan dilindungi `SemesterPolicy::view`.
- [ ] Semua test PHPUnit lulus (`php artisan test`).
