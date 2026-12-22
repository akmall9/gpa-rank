# AGENTS.md — Panduan Kerja AI Agent untuk `gpa-rank`

File ini adalah **sumber kebenaran tunggal (*single source of truth*)** bagi AI coding agent yang membantu masing-masing anggota kelompok pada repository **GPA Rank**. Baca file ini sampai selesai sebelum menulis atau mengubah kode apa pun.

---

## 1. Visi Produk (Ringkas)

**GPA Rank** adalah aplikasi peringkat prestasi mahasiswa berbasis **skor komposit**, bukan hanya IPK:

- **Akademik (40%)** — nilai diinput per mata kuliah; IPS dihitung **otomatis oleh sistem** (mahasiswa tidak boleh mengetik IPS manual).
- **Progres (25%)** — ketercapaian semester terverifikasi.
- **Konsistensi (15%)** — kestabilan IPS antarsemester terverifikasi.
- **Kontribusi (20%)** — lomba, sertifikasi, organisasi, dan publikasi.
- **Anti-manipulasi:** dokumen KHS dan bukti kontribusi disimpan di **storage private** (`storage/app/private`). Hanya data berstatus **`approved`** oleh admin yang masuk perhitungan skor.
- **Keadilan & motivasi:** peringkat disusun **per prodi**, memakai sistem tier (**Bronze → Silver → Gold → Diamond**), dan menghormati opsi privasi `tampil_publik`.
- **Di luar cakupan (JANGAN dikerjakan):** integrasi STAR/LMS, scraping data nilai, dan fitur sosial.

---

## 2. Tech Stack Aktual & Perintah Penting

| Komponen | Fakta Aktual di Repository |
| --- | --- |
| Backend | PHP `^8.2` (Docker: `php:8.3-cli-alpine`), Laravel `^11.31` |
| Auth & UI | Laravel Breeze `^2.4` (Blade), Tailwind CSS `^3.1.0`, Alpine.js `^3.4.2`, Vite `^6.0.11` |
| Database | SQLite default (`database/database.sqlite`), kompatibel MySQL |
| Storage | Disk `local` → `storage/app/private` (`config/filesystems.php`) |
| Testing | **PHPUnit `^11.0.1`** — **BUKAN Pest** (jangan tulis syntax `it()`/`test()` ala Pest) |
| Role Middleware | `App\Http\Middleware\Role` dengan alias **`role`** di `bootstrap/app.php` (bukan `RoleMiddleware`) |

Perintah kerja (via Docker):

```bash
make up                                        # build & jalankan di http://localhost:8000
make test                                      # jalankan php artisan test
docker compose exec app php artisan route:list # cek daftar route
docker compose exec app php artisan migrate:fresh --seed
```

Perintah kerja (tanpa Docker):

```bash
php artisan migrate:fresh --seed
php artisan test
npm run build
```

Akun seed bawaan (`database/seeders/UserSeeder.php`, password semua: `password`):
- Admin: `admin@test.com` (`role = admin`, `tampil_publik = false`)
- Mahasiswa: `mhs1@test.com` s.d. `mhs5@test.com` (`role = mahasiswa`, tersebar di 3 prodi, masing-masing punya semester 1 `approved` dan semester 2 dengan status bervariasi)

---

## 3. Aturan Global Wajib (Berlaku untuk Semua Agent)

1. **Sinkronkan branch dengan `main` terlebih dahulu** sebelum mulai mengedit kode:
   ```bash
   git fetch origin && git merge origin/main
   ```
2. **Patuhi batas kepemilikan file** pada bagian 7 dan dokumen jobdesk masing-masing (`docs/jobdesk/anggota-{1,2,3}.md`). **Jangan** mengubah file milik anggota lain.
3. **Jangan menaruh route di `routes/web.php`** kecuali pengecualian yang ditulis eksplisit untuk Anggota 3 (`/dashboard`). Gunakan file route modular:
   - Anggota 1 → `routes/account.php`
   - Anggota 2 → `routes/academic.php`
   - Anggota 3 → `routes/contributions.php`
4. **Jaga konsistensi layout & navigasi:** `resources/views/layouts/navigation.blade.php` dan `resources/views/components/*` dikelola oleh peran **UI/UX** ([docs/jobdesk/ui-ux.md](docs/jobdesk/ui-ux.md)). Jangan diubah oleh agent backend tanpa koordinasi. Link menu untuk semua modul sudah disiapkan dengan guard `@if (Route::has(...))` dan cek role.
5. **Keamanan mass-assignment (`User::$fillable`):** kolom `role` ada di `User::$fillable`. **Dilarang keras** meneruskan `$request->all()` ke `create()`/`update()`. Selalu gunakan Form Request atau `$request->validated()`.
6. **Keamanan storage private:** file KHS dan bukti kontribusi **wajib** disimpan di disk `'local'` (`storage/app/private`). **Dilarang** menyimpan di disk `'public'` atau memakai URL `/storage/...`. Semua unduhan wajib lewat controller yang mengecek otorisasi (`Policy::view` → pemilik atau admin).
7. **Tulis test dengan PHPUnit** (`class ...Test extends TestCase`, gunakan `RefreshDatabase`), bukan Pest.
8. **Format commit:** `feat(modul): deskripsi singkat` (contoh: `feat(akademik): tambah CRUD semester dan upload KHS`).

---

## 4. Kontrak Skema Database

Tabel & kolom aktual setelah seluruh migrasi dijalankan:

| Tabel | Kolom Penting & Constraint |
| --- | --- |
| `prodis` | `id`, `nama`, timestamps |
| `users` | `id`, `name`, `email` (unique), `password`, `role` (`mahasiswa`\|`admin`, default `mahasiswa`), `prodi_id` (nullable FK → `prodis.id`, nullOnDelete), `angkatan` (unsignedSmallInteger, nullable), `tampil_publik` (boolean, default `true`) |
| `semesters` | `id`, `user_id` (FK → `users.id`, cascadeOnDelete), `semester_ke` (unsignedTinyInteger), `status` (`draft`\|`pending`\|`approved`\|`rejected`, default `draft`), `khs_path` (nullable), `catatan_verifikator` (nullable text); **unique `(user_id, semester_ke)`** |
| `course_grades` | `id`, `semester_id` (FK → `semesters.id`, cascadeOnDelete), `nama_mk`, `sks` (unsignedTinyInteger), `nilai` (`A`\|`AB`\|`B`\|`BC`\|`C`\|`D`\|`E`) |
| `contributions` | `id`, `user_id` (FK → `users.id`, cascadeOnDelete), `judul`, `kategori` (`lomba`\|`sertifikasi`\|`organisasi`\|`publikasi`), `tingkat` (`kampus`\|`nasional`\|`internasional`), `bukti_path`, `status` (`pending`\|`approved`\|`rejected`, default `pending`), `catatan_verifikator` (nullable text) |

Konstanta yang sudah tersedia di model:
- `User::ROLE_MAHASISWA`, `User::ROLE_ADMIN`
- `Semester::STATUS_DRAFT`, `STATUS_PENDING`, `STATUS_APPROVED`, `STATUS_REJECTED`
- `Contribution::STATUS_PENDING`, `STATUS_APPROVED`, `STATUS_REJECTED`
- `Contribution::KATEGORI_LOMBA`, `KATEGORI_PUBLIKASI`, `KATEGORI_SERTIFIKASI`, `KATEGORI_ORGANISASI`
- `Contribution::TINGKAT_KAMPUS`, `TINGKAT_NASIONAL`, `TINGKAT_INTERNASIONAL`

---

## 5. Kontrak `ScoreService` (Dikerjakan Anggota 2, Dipakai Anggota 1 & 3)

- **File:** `app/Services/ScoreService.php` (`namespace App\Services;`)
- **Method wajib:**
  1. `public function hitung(User $user): array`
     Mengembalikan array dengan kunci persis berikut (semua angka dibulatkan 2 desimal, rentang `0.00`–`100.00`):
     ```php
     [
         'total'       => float,  // 0.00 .. 100.00
         'tier'        => string, // 'Bronze' | 'Silver' | 'Gold' | 'Diamond'
         'akademik'    => float,  // 0.00 .. 100.00
         'progres'     => float,  // 0.00 .. 100.00
         'konsistensi' => float,  // 0.00 .. 100.00
         'kontribusi'  => float,  // 0.00 .. 100.00
     ]
     ```
  2. `public function hitungIps(Semester $semester): float`
     Menghitung IPS berbobot SKS untuk 1 semester (`0.00` jika tidak ada mata kuliah atau total SKS `0`).

### Rumus Resmi (Kontrak Default)

- **Bobot huruf mutu:**
  `A = 4.0`, `AB = 3.5`, `B = 3.0`, `BC = 2.5`, `C = 2.0`, `D = 1.0`, `E = 0.0`
- **Data yang dihitung:** hanya `semesters` dengan `status = 'approved'` dan `contributions` dengan `status = 'approved'`.
- **`akademik`:** `round((ipkApproved / 4.0) * 100, 2)` — di mana `ipkApproved` adalah rata-rata berbobot SKS dari seluruh `course_grades` pada semua semester `approved` (`0.0` jika total SKS = `0`).
- **`progres`:** `round(min($jumlahSemesterApproved / 8, 1) * 100, 2)` (target 8 semester).
- **`konsistensi`:**
  - `0` semester `approved` → `0.0`
  - `1` semester `approved` → `50.0` (netral; belum ada perbandingan antarsemester)
  - `>= 2` semester `approved` → hitung standar deviasi populasi (`sqrt(sum((ips - mean)^2) / n)`) dari IPS tiap semester `approved`, lalu `round(max(0.0, min(100.0, 100.0 - ($stdDev * 100.0))), 2)`.
- **`kontribusi`:** jumlah poin semua kontribusi `approved` berdasarkan `tingkat`:
  - `kampus = 10`, `nasional = 25`, `internasional = 50`
  - `round(min($totalPoin, 100), 2)`.
- **`total`:** `round(0.40 * $akademik + 0.25 * $progres + 0.15 * $konsistensi + 0.20 * $kontribusi, 2)`.
- **`tier`:**
  - `Diamond` jika `total >= 85`
  - `Gold` jika `total >= 70`
  - `Silver` jika `total >= 50`
  - `Bronze` jika `total < 50`

> **Catatan integrasi:** Jika anggota 1 atau 3 bekerja sebelum branch anggota 2 di-merge, jangan membuat file `app/Services/ScoreService.php` tandingan agar tidak konflik merge. Tunggu PR anggota 2 di-merge, atau pakai stub/mock hanya di test lokal yang tidak di-commit.

---

## 6. Kontrak Route, Middleware, Policy & Storage

### Daftar Route Resmi

| Pemilik | File Route | Method | URI | Route Name | Middleware | Action |
| --- | --- | --- | --- | --- | --- | --- |
| A1 | `routes/account.php` | `RESOURCE` | `/admin/prodis` (except `show`) | `admin.prodis.*` | `auth`, `role:admin` | `ProdiController` |
| A1 | `routes/account.php` | `GET` | `/leaderboard` | `leaderboard.index` | publik (tanpa `auth`) | `LeaderboardController@index` |
| A1 | `routes/web.php` *(sudah ada)* | `GET/PATCH/DELETE` | `/profile` | `profile.{edit,update,destroy}` | `auth` | `ProfileController` |
| A2 | `routes/academic.php` | `RESOURCE` | `/semesters` | `semesters.*` | `auth`, `role:mahasiswa` | `SemesterController` |
| A2 | `routes/academic.php` | `POST` | `/semesters/{semester}/khs` | `semesters.khs.upload` | `auth`, `role:mahasiswa` | `SemesterController@uploadKhs` |
| A2 | `routes/academic.php` | `GET` | `/semesters/{semester}/khs` | `semesters.khs.download` | `auth` + `SemesterPolicy::view` | `SemesterController@downloadKhs` |
| A2 | `routes/academic.php` | `POST` | `/semesters/{semester}/submit` | `semesters.submit` | `auth`, `role:mahasiswa` | `SemesterController@submit` |
| A2 | `routes/academic.php` | `POST` | `/semesters/{semester}/grades` | `semesters.grades.store` | `auth`, `role:mahasiswa` | `CourseGradeController@store` |
| A2 | `routes/academic.php` | `PUT/PATCH` | `/semesters/{semester}/grades/{courseGrade}` | `semesters.grades.update` | `auth`, `role:mahasiswa` | `CourseGradeController@update` |
| A2 | `routes/academic.php` | `DELETE` | `/semesters/{semester}/grades/{courseGrade}` | `semesters.grades.destroy` | `auth`, `role:mahasiswa` | `CourseGradeController@destroy` |
| A3 | `routes/contributions.php` | `RESOURCE` | `/contributions` | `contributions.*` | `auth`, `role:mahasiswa` | `ContributionController` |
| A3 | `routes/contributions.php` | `GET` | `/contributions/{contribution}/bukti` | `contributions.bukti.download` | `auth` + `ContributionPolicy::view` | `ContributionController@downloadBukti` |
| A3 | `routes/contributions.php` | `GET` | `/admin/verifikasi` | `admin.verifikasi.index` | `auth`, `role:admin` | `VerifikasiController@index` |
| A3 | `routes/contributions.php` | `PATCH` | `/admin/verifikasi/semesters/{semester}` | `admin.verifikasi.semester` | `auth`, `role:admin` | `VerifikasiController@verifikasiSemester` |
| A3 | `routes/contributions.php` | `PATCH` | `/admin/verifikasi/contributions/{contribution}` | `admin.verifikasi.contribution` | `auth`, `role:admin` | `VerifikasiController@verifikasiContribution` |
| A3 | `routes/contributions.php` | `GET` | `/dashboard` | `dashboard` | `auth`, `verified` | `DashboardController@index` |

### Konvensi Storage Private (Disk `'local'`)

| Jenis Dokumen | Pola Path di `storage/app/private` | Validasi |
| --- | --- | --- |
| KHS Semester | `khs/{user_id}/semester-{semester_ke}-{uuid}.{ext}` | `mimes:pdf,jpg,jpeg,png`, maks `2048` KB |
| Bukti Kontribusi | `contributions/{user_id}/{uuid}.{ext}` | `mimes:pdf,jpg,jpeg,png`, maks `2048` KB |

### Kontrak Policy

- **`App\Policies\SemesterPolicy` (A2):**
  - `view(User $user, Semester $semester)`: pemilik (`$semester->user_id === $user->id`) **atau** admin (`$user->role === User::ROLE_ADMIN`).
  - `update`, `delete`, `submit`: hanya pemilik **dan** status `draft` atau `rejected` (tidak boleh diubah saat `pending` atau `approved`).
- **`App\Policies\ContributionPolicy` (A3):**
  - `view(User $user, Contribution $contribution)`: pemilik **atau** admin.
  - `update`, `delete`: hanya pemilik **dan** status `pending` atau `rejected` (tidak boleh diubah setelah `approved`).

---

## 7. Pembagian Jobdesk & Kepemilikan File

| Peran | Penanggung Jawab | Branch | Dokumen Brief Lengkap | File Utama yang Dimiliki |
| --- | --- | --- | --- | --- |
| **UI/UX** (Design System & Blade) | Ahsanu Amal (`L200240101`) | `feature/ui-ux` | [docs/jobdesk/ui-ux.md](docs/jobdesk/ui-ux.md) | `tailwind.config.js`, `resources/css/app.css`, `resources/js/app.js`, `resources/views/welcome.blade.php`, `resources/views/layouts/*`, `resources/views/components/*`, `resources/views/auth/*` (polish view modul lain setelah backend merge) |
| **Anggota 1** — Backend Fondasi & Akun | *TBD — perlu pembagian ulang* *(sebelumnya Ahsanu Amal)* | `feature/setup-auth` | [docs/jobdesk/anggota-1.md](docs/jobdesk/anggota-1.md) | `ProdiController`, `LeaderboardController`, `ProfileController`, `ProfileUpdateRequest`, `RegisteredUserController`, `routes/account.php`, views `admin/prodis/*`, `leaderboard/*`, `profile/*`, `auth/register.blade.php` |
| **Anggota 2** — Gandhi Probo P (Akademik) | Gandhi Probo P (`L200240128`) | `feature/semester-nilai` | [docs/jobdesk/anggota-2.md](docs/jobdesk/anggota-2.md) | `SemesterController`, `CourseGradeController`, `SemesterPolicy`, `ScoreService`, `routes/academic.php`, views `semesters/*`, `tests/Unit/ScoreServiceTest.php` |
| **Anggota 3** — M Daffa Haydar A (Kontribusi & Verifikasi) | M Daffa Haydar A (`L200240142`) | `feature/kontribusi` | [docs/jobdesk/anggota-3.md](docs/jobdesk/anggota-3.md) | `ContributionController`, `VerifikasiController`, `DashboardController`, `ContributionPolicy`, `routes/contributions.php`, views `contributions/*`, `admin/verifikasi/*`, `dashboard.blade.php` |

> **Catatan koordinasi UI/UX:** Agent backend (A1/A2/A3) cukup menggunakan markup Blade fungsional sederhana dan **tidak** mengubah `resources/views/components/*` maupun `resources/views/layouts/*` tanpa koordinasi dengan pemilik UI/UX. Jika komponen reusable dari `feature/ui-ux` (`tier-badge`, `status-badge`, `score-card`, `alert`, `empty-state`, `flag-badge`) sudah di-merge ke `main`, gunakan komponen tersebut.

### Urutan Merge Pull Request yang Disarankan

1. **UI/UX** (`feature/ui-ux` — tahap 1: design system, komponen Blade reusable, landing page, `layouts/public.blade.php`) — dapat di-merge paralel kapan saja tanpa konflik backend.
2. **Anggota 2** (`feature/semester-nilai`) — agar `ScoreService` langsung tersedia untuk A1 & A3.
3. **Anggota 3** (`feature/kontribusi`) — mengaktifkan `DashboardController` dan panel verifikasi admin.
4. **Anggota 1** (`feature/setup-auth`) — mengintegrasikan `LeaderboardController` dengan `ScoreService` (bagian Prodi/Profil boleh di-merge lebih dulu).
5. **UI/UX** (`feature/ui-ux` — tahap 2: poles visual view seluruh modul setelah backend terintegrasi).

---

## 8. Prompt Awal Siap Salin untuk Agent Masing-Masing Anggota

- **UI/UX (Ahsanu):** `"Baca AGENTS.md dan docs/jobdesk/ui-ux.md. Kerjakan seluruh tugas UI/UX di branch feature/ui-ux sesuai kontrak, jangan ubah file backend (app/, routes/, database/), lalu jalankan npm run build dan php artisan test."`
- **Anggota 1 (Backend — TBD):** `"Baca AGENTS.md dan docs/jobdesk/anggota-1.md. Kerjakan seluruh tugas Anggota 1 di branch feature/setup-auth sesuai kontrak, jangan sentuh file milik anggota lain, lalu jalankan php artisan test."`
- **Anggota 2 (Gandhi):** `"Baca AGENTS.md dan docs/jobdesk/anggota-2.md. Kerjakan seluruh tugas Anggota 2 di branch feature/semester-nilai sesuai kontrak, jangan sentuh file milik anggota lain, lalu jalankan php artisan test."`
- **Anggota 3 (Daffa):** `"Baca AGENTS.md dan docs/jobdesk/anggota-3.md. Kerjakan seluruh tugas Anggota 3 di branch feature/kontribusi sesuai kontrak, jangan sentuh file milik anggota lain, lalu jalankan php artisan test."`
