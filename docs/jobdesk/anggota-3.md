# Jobdesk Anggota 3 — Kontribusi, Verifikasi Admin & Dashboard

- **Pemilik:** M Daffa Haydar A (`L200240142`)
- **Branch:** `feature/kontribusi`
- **Dokumen Kontrak Global:** Baca [../../AGENTS.md](../../AGENTS.md) terlebih dahulu.

---

## 1. Prasyarat Sebelum Mulai

```bash
git checkout feature/kontribusi
git fetch origin
git merge origin/main
```

Pastikan fondasi migrasi `2026_12_22_000001_add_catatan_verifikator_to_contributions_table.php` (kolom `catatan_verifikator` pada tabel `contributions`) dan `routes/contributions.php` sudah ada di branch Anda.

---

## 2. Batas Kepemilikan File

### Boleh Dibuat / Diubah
- `routes/contributions.php`
- `routes/web.php` *(hanya menghapus closure placeholder `/dashboard` saat route `dashboard` sudah aktif di `routes/contributions.php`)*
- `app/Policies/ContributionPolicy.php`
- `app/Http/Controllers/ContributionController.php`
- `app/Http/Controllers/VerifikasiController.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Requests/ContributionRequest.php` *(opsional)*
- `app/Http/Requests/VerifikasiRequest.php` *(opsional)*
- `resources/views/contributions/*` (`index`, `create`, `edit`, `show`)
- `resources/views/admin/verifikasi/index.blade.php`
- `resources/views/dashboard.blade.php`
- `database/seeders/ContributionSeeder.php` *(opsional — jika ingin contoh data kontribusi; panggil dari `DatabaseSeeder.php` dengan koordinasi)*
- `tests/Feature/ContributionTest.php`
- `tests/Feature/VerifikasiTest.php`
- `tests/Feature/DashboardTest.php`

### Dilarang Diubah
- `routes/account.php`, `routes/academic.php`
- `app/Services/ScoreService.php`
- Semua file milik Anggota 1 (`Prodi*`, `Leaderboard*`, `Profile*`, `RegisteredUserController`)
- Semua file milik Anggota 2 (`SemesterController`, `CourseGradeController`, `SemesterPolicy`, `resources/views/semesters/*`)
- `resources/views/layouts/navigation.blade.php` (sudah memakai guard `Route::has()`)

---

## 3. Spesifikasi Tugas Detail

### A. `App\Policies\ContributionPolicy`
- `view(User $user, Contribution $contribution)`: pemilik (`$contribution->user_id === $user->id`) **atau** admin (`$user->role === User::ROLE_ADMIN`).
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
  - Saat mahasiswa mengedit kontribusi yang sebelumnya `rejected`, kembalikan status menjadi `Contribution::STATUS_PENDING` dan kosongkan `catatan_verifikator` agar masuk antrean verifikasi lagi.
  - Download bukti lewat `Storage::disk('local')->download(...)` setelah lolos `ContributionPolicy::view`. Kembalikan `404` jika file tidak ditemukan.
  - Tampilkan `status` dan `catatan_verifikator` (jika ada) di daftar/detail kontribusi.

### C. `VerifikasiController` (Panel Admin + Flag Validasi Otomatis)
- Route di `routes/contributions.php` dengan middleware `['auth', 'role:admin']`:
  - `GET /admin/verifikasi` → `admin.verifikasi.index`
  - `PATCH /admin/verifikasi/semesters/{semester}` → `admin.verifikasi.semester`
  - `PATCH /admin/verifikasi/contributions/{contribution}` → `admin.verifikasi.contribution`
- Panel `index` menampilkan:
  - Antrean **semester** berstatus `pending` (eager-load `user.prodi`, `courseGrades`), lengkap dengan:
    - Total SKS dan IPS otomatis (pakai `ScoreService::hitungIps($semester)`).
    - Link unduh/lihat KHS (`route('semesters.khs.download', $semester)`).
    - **Flag validasi otomatis** (peringatan non-blocking), minimal:
      - `KHS belum diunggah` jika `khs_path` kosong atau file tidak ada di disk `local`.
      - `Belum ada mata kuliah` jika `courseGrades` kosong.
      - `Total SKS tidak wajar (< 1 atau > 24)`.
      - `Lonjakan IPS ekstrem (> 1.50)` dibanding semester sebelumnya milik user yang sama (jika ada).
  - Antrean **kontribusi** berstatus `pending` (eager-load `user.prodi`), lengkap dengan:
    - Kategori, tingkat, dan link unduh/lihat bukti (`route('contributions.bukti.download', $contribution)`).
    - **Flag validasi otomatis:** `File bukti tidak ditemukan` jika `bukti_path` kosong atau tidak ada di disk `local`.
  - Filter opsional status (`pending`, `approved`, `rejected`) agar admin bisa melihat riwayat keputusan.
- Validasi aksi verifikasi (`verifikasiSemester` dan `verifikasiContribution`):
  - `status`: `required`, `Rule::in(['approved', 'rejected'])`
  - `catatan_verifikator`: `nullable|string|max:1000` (disarankan wajib diisi saat `status === 'rejected'`: `required_if:status,rejected`).
  - Simpan `status` dan `catatan_verifikator`, lalu redirect kembali dengan pesan flash sukses.

### D. `DashboardController` (Integrasi `ScoreService`)
- Route di `routes/contributions.php`:
  - `GET /dashboard` → `dashboard` (`auth`, `verified`).
- Hapus closure placeholder `/dashboard` di `routes/web.php` saat route ini sudah diaktifkan.
- Logika untuk **mahasiswa**:
  - Panggil `ScoreService::hitung($user)` untuk menampilkan:
    - Skor Komposit Total (`0–100`) & badge **Tier** (`Bronze`/`Silver`/`Gold`/`Diamond`).
    - Rincian 4 komponen (`Akademik`, `Progres`, `Konsistensi`, `Kontribusi`).
  - Ringkasan status verifikasi: jumlah semester (`draft`, `pending`, `approved`, `rejected`) & jumlah kontribusi (`pending`, `approved`, `rejected`).
  - Tampilkan catatan verifikator terbaru untuk item `rejected` (jika ada) dan tautan cepat ke `/semesters`, `/contributions`, dan `/leaderboard`.
- Logika untuk **admin**:
  - Tampilkan ringkasan jumlah antrean `pending` (semester & kontribusi), total mahasiswa, dan total prodi, dengan tautan cepat ke `/admin/verifikasi` dan `/admin/prodis`.

---

## 4. Acceptance Criteria & Test Wajib (PHPUnit)

1. **`tests/Feature/ContributionTest.php`:**
   - Mahasiswa dapat membuat kontribusi dengan upload bukti ke disk `local` (`Storage::fake('local')`), bukan `public`.
   - Mahasiswa dapat mengedit/menghapus kontribusi miliknya saat `pending`/`rejected`.
   - Mengedit kontribusi `rejected` mereset status kembali ke `pending` dan mengosongkan `catatan_verifikator`.
   - Mahasiswa tidak dapat mengedit/menghapus kontribusi `approved` (`403`) atau milik mahasiswa lain (`403`).
   - Download bukti diizinkan untuk pemilik & admin, ditolak untuk mahasiswa lain (`403`).
2. **`tests/Feature/VerifikasiTest.php`:**
   - Mahasiswa mendapat `403` saat mengakses `/admin/verifikasi` atau endpoint approve/reject.
   - Admin dapat approve/reject semester dan kontribusi disertai `catatan_verifikator`.
   - Validasi `catatan_verifikator` wajib saat `rejected`.
   - Flag validasi otomatis muncul di halaman verifikasi untuk semester dengan SKS > 24 atau file KHS/bukti hilang.
3. **`tests/Feature/DashboardTest.php`:**
   - Mahasiswa login melihat skor komposit, tier, dan ringkasan status verifikasi.
   - Admin login melihat ringkasan antrean verifikasi pending.
   - Guest diarahkan ke halaman login.

Verifikasi sebelum PR:
```bash
php artisan route:list --path=contributions
php artisan route:list --path=admin/verifikasi
php artisan route:list --path=dashboard
php artisan test
npm run build
```

---

## 5. Checklist Pull Request
- [ ] Branch sudah di-merge dengan `origin/main` terbaru.
- [ ] Tidak ada perubahan di luar daftar file Anggota 3 (kecuali menghapus placeholder `/dashboard` di `routes/web.php`).
- [ ] Bukti kontribusi disimpan di disk `local` (`storage/app/private`) dan dilindungi `ContributionPolicy::view`.
- [ ] Panel verifikasi menggunakan `ScoreService::hitungIps()` dan menampilkan flag validasi otomatis.
- [ ] Semua test PHPUnit lulus (`php artisan test`).
