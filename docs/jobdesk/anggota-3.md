# Jobdesk M Daffa Haydar A — Kontribusi, Panel Admin (Verifikasi & Prodi) & Dashboard

- **Pemilik:** M Daffa Haydar A (`L200240142`)
- **Branch:** `feature/kontribusi`
- **Status:** Terintegrasi di `main` (termasuk perluasan CRUD Universitas & Fakultas, isolasi Admin Kampus lintas universitas, export CSV rekap, dan bulk approve pengajuan bersih)
- **Route File:** `routes/contributions.php`
- **Dokumen Kontrak Global:** Baca [../../AGENTS.md](../../AGENTS.md) terlebih dahulu.

---

## 1. Prasyarat Sebelum Mulai

```bash
git checkout feature/kontribusi
git fetch origin
git merge origin/main
```

Pastikan migrasi `2026_12_22_000001_add_catatan_verifikator_to_contributions_table.php` (kolom `catatan_verifikator` pada `contributions`) dan `routes/contributions.php` sudah ada di branch Anda.

---

## 2. Batas Kepemilikan File

### Boleh Dibuat / Diubah
- `routes/contributions.php`
- `routes/web.php` *(hanya menghapus closure placeholder `/dashboard` saat route `dashboard` aktif di `routes/contributions.php`)*
- `app/Policies/ContributionPolicy.php`
- `app/Http/Controllers/ContributionController.php`
- `app/Http/Controllers/VerifikasiController.php`
- `app/Http/Controllers/UniversityController.php`
- `app/Http/Controllers/FacultyController.php`
- `app/Http/Controllers/ProdiController.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Requests/ContributionRequest.php`, `VerifikasiRequest.php`, `UniversityRequest.php`, `FacultyRequest.php`, `ProdiRequest.php`
- `resources/views/contributions/*` (`index`, `create`, `edit`, `show`)
- `resources/views/admin/verifikasi/index.blade.php`
- `resources/views/admin/universities/*` (`index`, `create`, `edit`)
- `resources/views/admin/faculties/*` (`index`, `create`, `edit`)
- `resources/views/admin/prodis/*` (`index`, `create`, `edit`)
- `resources/views/dashboard.blade.php`
- `database/seeders/ContributionSeeder.php`
- `tests/Feature/ContributionTest.php`
- `tests/Feature/VerifikasiTest.php`
- `tests/Feature/UniversityFacultyTest.php`
- `tests/Feature/ProdiTest.php`
- `tests/Feature/DashboardTest.php`

### Dilarang Diubah
- `routes/academic.php`
- `app/Services/ScoreService.php`
- Semua file milik Gandhi (`SemesterController`, `CourseGradeController`, `SemesterPolicy`, `LeaderboardController`, `ProfileController`, `RegisteredUserController`, views `semesters/*`, `leaderboard/*`, `profile/*`)
- `resources/views/layouts/*`, `resources/views/components/*` (dikelola Ahsanu — UI/UX)

---

## 3. Spesifikasi Tugas Detail

### A. `App\Policies\ContributionPolicy`
- `view(User $user, Contribution $contribution)`: pemilik (`$contribution->user_id === $user->id`), **Super Admin** (`$user->isSuperAdmin()`), atau **Admin Kampus** yang berwenang atas universitas pemilik (`$user->isCampusAdmin() && $user->canManageUniversity(...)`).
- `update(User $user, Contribution $contribution)`: pemilik **dan** status `pending` atau `rejected` (`in_array($contribution->status, [Contribution::STATUS_PENDING, Contribution::STATUS_REJECTED], true)`).
- `delete(User $user, Contribution $contribution)`: sama dengan `update`.

### B. `ContributionController` & Upload Bukti Private
- Route di `routes/contributions.php`:
  - `contributions.*` (`auth`, `role:mahasiswa`)
  - `GET /contributions/{contribution}/bukti` → `contributions.bukti.download` (`auth`, cek `Gate::authorize('view', $contribution)`)
- Validasi:
  - `judul`: `required|string|max:150`
  - `kategori`: `required`, `Rule::in(['lomba', 'sertifikasi', 'organisasi', 'publikasi'])`
  - `tingkat`: `required`, `Rule::in(['kampus', 'nasional', 'internasional'])`
  - `bukti`: `required` saat create (`nullable` saat update), `file`, `mimes:pdf,jpg,jpeg,png`, `max:2048`
- Aturan penyimpanan:
  - Simpan di disk **`local`** (`storage/app/private`) dengan path `contributions/{user_id}/{uuid}.{ext}`.
  - Hapus file lama di disk `local` saat bukti diganti atau kontribusi dihapus.
  - Status awal saat create selalu `Contribution::STATUS_PENDING`.
  - Saat mahasiswa mengedit kontribusi `rejected`, reset status menjadi `pending` dan kosongkan `catatan_verifikator`.
  - Download bukti lewat `Storage::disk('local')->download(...)` setelah lolos `ContributionPolicy::view` (`404` jika file hilang).
  - Tampilkan `status` dan `catatan_verifikator` di daftar/detail kontribusi.

### C. `VerifikasiController` (Panel Admin + Flag Validasi Otomatis)
- Route di `routes/contributions.php` dengan middleware `['auth', 'role:admin']`:
  - `GET /admin/verifikasi` → `admin.verifikasi.index`
  - `PATCH /admin/verifikasi/semesters/{semester}` → `admin.verifikasi.semester`
  - `PATCH /admin/verifikasi/contributions/{contribution}` → `admin.verifikasi.contribution`
- Panel `index` menampilkan:
  - Antrean **semester** berstatus `pending` (eager-load `user.prodi`, `courseGrades`), lengkap dengan total SKS, IPS otomatis (pakai `ScoreService::hitungIps($semester)`), link unduh KHS (`route('semesters.khs.download', $semester)`), dan **flag validasi otomatis** (non-blocking):
    - `KHS belum diunggah` jika `khs_path` kosong atau file tidak ada di disk `local`.
    - `Belum ada mata kuliah` jika `courseGrades` kosong.
    - `Total SKS tidak wajar (< 1 atau > 24)`.
    - `Lonjakan IPS ekstrem (> 1.50)` dibanding semester sebelumnya milik user yang sama (jika ada).
  - Antrean **kontribusi** berstatus `pending` (eager-load `user.prodi`), lengkap dengan kategori, tingkat, link unduh bukti (`route('contributions.bukti.download', $contribution)`), dan **flag validasi otomatis** (`File bukti tidak ditemukan` jika `bukti_path` kosong atau hilang di disk `local`).
  - Filter opsional status (`pending`, `approved`, `rejected`) untuk melihat riwayat keputusan.
- Validasi aksi verifikasi:
  - `status`: `required`, `Rule::in(['approved', 'rejected'])`
  - `catatan_verifikator`: `nullable|string|max:1000` (wajib saat `rejected`: `required_if:status,rejected`).
  - Simpan `status` dan `catatan_verifikator`, lalu redirect kembali dengan pesan flash sukses.

### D. `ProdiController` (CRUD Master Prodi — Admin)
- Route di `routes/contributions.php` dengan middleware `['auth', 'role:admin']`:
  - `Route::resource('admin/prodis', ProdiController::class)->except(['show'])->names('admin.prodis');`
- Validasi: `nama` wajib, string, maks 100 karakter, unik di tabel `prodis` (abaikan ID sendiri saat update).
- Saat menghapus prodi: kolom `users.prodi_id` sudah menggunakan `nullOnDelete()` di migrasi. Tampilkan konfirmasi dan pesan flash sukses.
- Non-admin (`mahasiswa`) mendapat `403`, guest diarahkan ke login.

### E. `DashboardController` (Integrasi `ScoreService`)
- Route di `routes/contributions.php`:
  - `GET /dashboard` → `dashboard` (`auth`, `verified`).
- Hapus closure placeholder `/dashboard` di `routes/web.php` saat route ini sudah diaktifkan.
- Logika untuk **mahasiswa**:
  - Panggil `ScoreService::hitung($user)` untuk menampilkan skor komposit total (`0–100`), badge **Tier**, dan 4 komponen (`Akademik`, `Progres`, `Konsistensi`, `Kontribusi`).
  - Ringkasan status verifikasi semester (`draft`, `pending`, `approved`, `rejected`) dan kontribusi (`pending`, `approved`, `rejected`).
  - Catatan verifikator terbaru untuk item `rejected` (jika ada) dan tautan cepat ke `/semesters`, `/contributions`, dan `/leaderboard`.
- Logika untuk **admin**:
  - Ringkasan jumlah antrean `pending` (semester & kontribusi), total mahasiswa, dan total prodi, dengan tautan cepat ke `/admin/verifikasi` dan `/admin/prodis`.

---

## 4. Acceptance Criteria & Test Wajib (PHPUnit)

1. **`tests/Feature/ContributionTest.php`:**
   - Create dengan upload bukti ke disk `local` (`Storage::fake('local')`), bukan `public`.
   - Edit/hapus saat `pending`/`rejected`; edit dari `rejected` mereset ke `pending` dan mengosongkan `catatan_verifikator`.
   - Ditolak (`403`) untuk kontribusi `approved` atau milik mahasiswa lain.
   - Download bukti diizinkan untuk pemilik & admin, ditolak untuk mahasiswa lain (`403`).
2. **`tests/Feature/VerifikasiTest.php`:**
   - Mahasiswa mendapat `403`; admin dapat approve/reject semester & kontribusi disertai `catatan_verifikator`.
   - `catatan_verifikator` wajib saat `rejected`.
   - Flag validasi otomatis muncul untuk SKS > 24 atau file KHS/bukti hilang.
3. **`tests/Feature/ProdiTest.php`:**
   - Guest diarahkan ke login; mahasiswa mendapat `403`.
   - Admin dapat list, tambah, edit, hapus prodi; validasi `nama` wajib & unik berjalan.
4. **`tests/Feature/DashboardTest.php`:**
   - Mahasiswa melihat skor komposit, tier, dan ringkasan status; admin melihat antrean pending; guest diarahkan ke login.

Verifikasi sebelum PR:
```bash
php artisan route:list --path=contributions
php artisan route:list --path=admin
php artisan route:list --path=dashboard
php artisan test
npm run build
```

---

## 5. Checklist Pull Request
- [x] Branch sudah di-merge dengan `origin/main` terbaru.
- [x] Tidak ada perubahan di luar daftar file Daffa (kecuali menghapus placeholder `/dashboard` di `routes/web.php`).
- [x] Bukti kontribusi disimpan di disk `local` (`storage/app/private`) dan dilindungi `ContributionPolicy::view` (termasuk isolasi Admin Kampus).
- [x] Panel verifikasi menggunakan `ScoreService::hitungIps()`, menampilkan flag validasi otomatis, mendukung bulk approve & export CSV.
- [x] Master data multi-kampus (Universitas, Fakultas, Prodi) terisolasi sesuai peran Super Admin / Admin Kampus.
- [x] Semua test PHPUnit lulus (`php artisan test`).
