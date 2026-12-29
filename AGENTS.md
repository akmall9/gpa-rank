# AGENTS.md — Panduan Kerja AI Agent untuk `gpa-rank`

File ini adalah **sumber kebenaran tunggal (*single source of truth*)** bagi AI coding agent yang membantu masing-masing anggota kelompok pada repository **GPA Rank**. Baca file ini sampai selesai sebelum menulis atau mengubah kode apa pun.

---

## 1. Visi Produk (Ringkas)

**GPA Rank** adalah aplikasi peringkat prestasi mahasiswa berbasis **skor komposit**, bukan hanya IPK:

- **Akademik (40%)** — nilai diinput per mata kuliah (satuan maupun *bulk*); IPS dan IPK dihitung **otomatis oleh sistem** (mahasiswa tidak boleh mengetik IPS manual).
- **Progres (25%)** — ketercapaian semester terverifikasi.
- **Konsistensi (15%)** — kestabilan IPS antarsemester terverifikasi.
- **Kontribusi (20%)** — lomba, sertifikasi, organisasi, dan publikasi.
- **Anti-manipulasi:** dokumen KHS dan bukti kontribusi disimpan di **storage private** (`storage/app/private`). Hanya data berstatus **`approved`** oleh admin yang masuk perhitungan skor.
- **Keadilan, multi-kampus & motivasi:** mendukung hierarki **Universitas → Fakultas → Prodi** dengan isolasi **Admin Kampus** vs **Super Admin**, peringkat lintas cakupan (**Prodi / Fakultas / Universitas**), sistem tier (**Bronze → Silver → Gold → Diamond**), kartu share rank (ekspor PNG), dan opsi privasi `tampil_publik`.
- **Di luar cakupan (JANGAN dikerjakan):** integrasi STAR/LMS, scraping data nilai, dan fitur sosial.

---

## 2. Tech Stack Aktual & Perintah Penting

| Komponen | Fakta Aktual di Repository |
| --- | --- |
| Backend | PHP `^8.2` (Docker: `php:8.3-cli-alpine`), Laravel `^11.31` |
| Auth & UI | Laravel Breeze `^2.4` (Blade), Tailwind CSS `^3.1.0`, Alpine.js `^3.4.2`, Vite `^6.0.11` |
| Database | SQLite default (lokal: `database/database.sqlite`; Docker: named volume `sqlite_data` di `/var/lib/sqlite/database.sqlite`), kompatibel MySQL |
| Storage | Disk `local` → `storage/app/private` (`config/filesystems.php`) |
| Testing | **PHPUnit `^11.0.1`** (`phpunit.xml` memaksa `DB_DATABASE=:memory:` via `<server>` & `<env>`) — **BUKAN Pest** (jangan tulis syntax `it()`/`test()` ala Pest) |
| Role Middleware | `App\Http\Middleware\Role` dengan alias **`role`** di `bootstrap/app.php` (bukan `RoleMiddleware`) |

Perintah kerja (via Docker):

```bash
make up                                        # build & jalankan di http://localhost:8000
make test                                      # jalankan php artisan test (77 test PHPUnit)
docker compose exec app php artisan route:list # cek daftar route
docker compose exec app php artisan migrate:fresh --seed
docker compose down -v                         # hapus container & reset named volume sqlite_data
```

Perintah kerja (tanpa Docker):

```bash
php artisan migrate:fresh --seed
php artisan test
npm run build
```

Akun & data seed bawaan (`database/seeders/`, password semua akun: `password`):
- Universitas seed: **UMS** (3 prodi awal), **UGM** (2 prodi), **UNS** (2 prodi), lengkap dengan emblem SVG bawaan di `public/images/universities/`.
- Super Admin: `admin@test.com` (`role = admin`, `university_id = null`, `tampil_publik = false`)
- Mahasiswa: `mhs1@test.com` s.d. `mhs5@test.com` (`role = mahasiswa`, tersebar di 3 prodi UMS, masing-masing punya semester 1 `approved`, semester 2 dengan status bervariasi, serta contoh kontribusi)

---

## 3. Aturan Global Wajib (Berlaku untuk Semua Agent)

1. **Sinkronkan branch dengan `main` terlebih dahulu** sebelum mulai mengedit kode:
   ```bash
   git fetch origin && git merge origin/main
   ```
2. **Patuhi batas kepemilikan file** pada bagian 7 dan dokumen jobdesk masing-masing (`docs/jobdesk/`). **Jangan** mengubah file milik anggota lain.
3. **Gunakan file route modular (jangan menumpuk route di `routes/web.php`):**
   - **Gandhi** (`feature/semester-nilai`) → `routes/academic.php` *(route `/` dan `/profile` tetap di `routes/web.php`)*
   - **Daffa** (`feature/kontribusi`) → `routes/contributions.php`
   - **Ahsanu** (`feature/ui-ux`) → tidak mengubah `routes/*`
4. **Jaga konsistensi layout & navigasi:** `resources/views/layouts/*` dan `resources/views/components/*` dikelola oleh **Ahsanu (UI/UX)** ([docs/jobdesk/ui-ux.md](docs/jobdesk/ui-ux.md)). Agent backend jangan mengubah file tersebut tanpa koordinasi. Link menu untuk semua modul sudah disiapkan dengan guard `@if (Route::has(...))` dan cek role.
5. **Keamanan mass-assignment (`User::$fillable`):** kolom `role` dan `university_id` ada di `User::$fillable`. **Dilarang keras** meneruskan `$request->all()` ke `create()`/`update()`. Selalu gunakan Form Request atau `$request->validated()`.
6. **Keamanan storage private:** file KHS dan bukti kontribusi **wajib** disimpan di disk `'local'` (`storage/app/private`). **Dilarang** menyimpan di disk `'public'` atau memakai URL `/storage/...`. Semua unduhan/pratinjau wajib lewat controller yang mengecek otorisasi (`Policy::view` → pemilik, Super Admin, atau Admin Kampus dari universitas yang sama).
7. **Tulis test dengan PHPUnit** (`class ...Test extends TestCase`, gunakan `RefreshDatabase`), bukan Pest.
8. **Format commit:** `feat(modul): deskripsi singkat` / `fix(modul): deskripsi singkat` (contoh: `feat(akademik): tambah CRUD semester dan upload KHS`). Selalu commit rapi setiap menyelesaikan satu unit perubahan.

---

## 4. Kontrak Skema Database

Tabel & kolom aktual setelah seluruh migrasi dijalankan:

| Tabel | Kolom Penting & Constraint |
| --- | --- |
| `universities` | `id`, `nama` (unique), `singkatan` (nullable, max 30), `logo_path` (nullable), timestamps |
| `faculties` | `id`, `university_id` (FK → `universities.id`, cascadeOnDelete), `nama`, timestamps; **unique `(university_id, nama)`** |
| `prodis` | `id`, `faculty_id` (nullable FK → `faculties.id`, nullOnDelete), `nama`, timestamps; **unique `(faculty_id, nama)`** |
| `users` | `id`, `name`, `email` (unique), `password`, `role` (`mahasiswa`\|`admin`, default `mahasiswa`), `prodi_id` (nullable FK → `prodis.id`, nullOnDelete), `university_id` (nullable FK → `universities.id`, nullOnDelete), `angkatan` (unsignedSmallInteger, nullable), `tampil_publik` (boolean, default `true`) |
| `semesters` | `id`, `user_id` (FK → `users.id`, cascadeOnDelete), `semester_ke` (unsignedTinyInteger), `status` (`draft`\|`pending`\|`approved`\|`rejected`, default `draft`), `khs_path` (nullable), `catatan_verifikator` (nullable text); **unique `(user_id, semester_ke)`** |
| `course_grades` | `id`, `semester_id` (FK → `semesters.id`, cascadeOnDelete), `nama_mk`, `sks` (unsignedTinyInteger), `nilai` (`A`\|`AB`\|`B`\|`BC`\|`C`\|`D`\|`E`) |
| `contributions` | `id`, `user_id` (FK → `users.id`, cascadeOnDelete), `judul`, `kategori` (`lomba`\|`sertifikasi`\|`organisasi`\|`publikasi`), `tingkat` (`kampus`\|`nasional`\|`internasional`), `bukti_path`, `status` (`pending`\|`approved`\|`rejected`, default `pending`), `catatan_verifikator` (nullable text) |

Konstanta & helper yang tersedia di model:
- `User::ROLE_MAHASISWA`, `User::ROLE_ADMIN`
- `User::isSuperAdmin()` (`role === admin && university_id === null`), `User::isCampusAdmin()` (`role === admin && university_id !== null`), `User::effectiveUniversityId()`, `User::canManageUniversity(?int $targetUniversityId)`
- `Semester::STATUS_DRAFT`, `STATUS_PENDING`, `STATUS_APPROVED`, `STATUS_REJECTED`
- `Contribution::STATUS_PENDING`, `STATUS_APPROVED`, `STATUS_REJECTED`
- `Contribution::KATEGORI_LOMBA`, `KATEGORI_PUBLIKASI`, `KATEGORI_SERTIFIKASI`, `KATEGORI_ORGANISASI`
- `Contribution::TINGKAT_KAMPUS`, `TINGKAT_NASIONAL`, `TINGKAT_INTERNASIONAL`

---

## 5. Kontrak `ScoreService` (Dikerjakan Gandhi, Dipakai Gandhi & Daffa)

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

---

## 6. Kontrak Route, Middleware, Policy & Storage

### Daftar Route Resmi

| Pemilik | File Route | Method | URI | Route Name | Middleware | Action |
| --- | --- | --- | --- | --- | --- | --- |
| Gandhi | `routes/academic.php` | `GET` | `/semesters/transcript` | `semesters.transcript` | `auth`, `role:mahasiswa` | `SemesterController@transcript` |
| Gandhi | `routes/academic.php` | `RESOURCE` | `/semesters` | `semesters.*` | `auth`, `role:mahasiswa` | `SemesterController` |
| Gandhi | `routes/academic.php` | `POST` | `/semesters/{semester}/khs` | `semesters.khs.upload` | `auth`, `role:mahasiswa` | `SemesterController@uploadKhs` |
| Gandhi | `routes/academic.php` | `GET` | `/semesters/{semester}/khs` | `semesters.khs.download` | `auth` + `SemesterPolicy::view` | `SemesterController@downloadKhs` |
| Gandhi | `routes/academic.php` | `POST` | `/semesters/{semester}/submit` | `semesters.submit` | `auth`, `role:mahasiswa` | `SemesterController@submit` |
| Gandhi | `routes/academic.php` | `POST` | `/semesters/{semester}/grades/bulk` | `semesters.grades.bulk` | `auth`, `role:mahasiswa` | `CourseGradeController@storeBulk` |
| Gandhi | `routes/academic.php` | `POST` | `/semesters/{semester}/grades` | `semesters.grades.store` | `auth`, `role:mahasiswa` | `CourseGradeController@store` |
| Gandhi | `routes/academic.php` | `PUT/PATCH` | `/semesters/{semester}/grades/{courseGrade}` | `semesters.grades.update` | `auth`, `role:mahasiswa` | `CourseGradeController@update` |
| Gandhi | `routes/academic.php` | `DELETE` | `/semesters/{semester}/grades/{courseGrade}` | `semesters.grades.destroy` | `auth`, `role:mahasiswa` | `CourseGradeController@destroy` |
| Gandhi | `routes/academic.php` | `GET` | `/leaderboard` | `leaderboard.index` | publik (tanpa `auth`) | `LeaderboardController@index` |
| Gandhi | `routes/academic.php` | `GET` | `/leaderboard/share/{user}` | `leaderboard.share` | publik (tanpa `auth`) | `LeaderboardController@share` |
| Gandhi | `routes/web.php` *(sudah ada)* | `GET/PATCH/DELETE` | `/profile` | `profile.{edit,update,destroy}` | `auth` | `ProfileController` |
| Daffa | `routes/contributions.php` | `RESOURCE` | `/contributions` | `contributions.*` | `auth`, `role:mahasiswa` | `ContributionController` |
| Daffa | `routes/contributions.php` | `GET` | `/contributions/{contribution}/bukti` | `contributions.bukti.download` | `auth` + `ContributionPolicy::view` | `ContributionController@downloadBukti` |
| Daffa | `routes/contributions.php` | `GET` | `/admin/verifikasi` | `admin.verifikasi.index` | `auth`, `role:admin` | `VerifikasiController@index` |
| Daffa | `routes/contributions.php` | `GET` | `/admin/verifikasi/export` | `admin.verifikasi.export` | `auth`, `role:admin` | `VerifikasiController@exportRekap` |
| Daffa | `routes/contributions.php` | `POST` | `/admin/verifikasi/bulk-approve` | `admin.verifikasi.bulk-approve` | `auth`, `role:admin` | `VerifikasiController@bulkApproveClean` |
| Daffa | `routes/contributions.php` | `PATCH` | `/admin/verifikasi/semesters/{semester}` | `admin.verifikasi.semester` | `auth`, `role:admin` | `VerifikasiController@verifikasiSemester` |
| Daffa | `routes/contributions.php` | `PATCH` | `/admin/verifikasi/contributions/{contribution}` | `admin.verifikasi.contribution` | `auth`, `role:admin` | `VerifikasiController@verifikasiContribution` |
| Daffa | `routes/contributions.php` | `RESOURCE` | `/admin/universities` (except `show`) | `admin.universities.*` | `auth`, `role:admin` *(Super Admin only)* | `UniversityController` |
| Daffa | `routes/contributions.php` | `RESOURCE` | `/admin/faculties` (except `show`) | `admin.faculties.*` | `auth`, `role:admin` *(terisolasi per kampus)* | `FacultyController` |
| Daffa | `routes/contributions.php` | `RESOURCE` | `/admin/prodis` (except `show`) | `admin.prodis.*` | `auth`, `role:admin` *(terisolasi per kampus)* | `ProdiController` |
| Daffa | `routes/contributions.php` | `GET` | `/dashboard` | `dashboard` | `auth`, `verified` | `DashboardController@index` |

### Konvensi Storage Private (Disk `'local'`)

| Jenis Dokumen | Pola Path di `storage/app/private` | Validasi |
| --- | --- | --- |
| KHS Semester | `khs/{user_id}/semester-{semester_ke}-{uuid}.{ext}` | `mimes:pdf,jpg,jpeg,png`, maks `2048` KB |
| Bukti Kontribusi | `contributions/{user_id}/{uuid}.{ext}` | `mimes:pdf,jpg,jpeg,png`, maks `2048` KB |

### Kontrak Policy & Isolasi Multi-Kampus

- **`App\Policies\SemesterPolicy` (Gandhi):**
  - `view(User $user, Semester $semester)`: pemilik (`$semester->user_id === $user->id`), **Super Admin** (`$user->isSuperAdmin()`), atau **Admin Kampus** yang berwenang atas universitas pemilik (`$user->isCampusAdmin() && $user->canManageUniversity(...)`).
  - `update`, `delete`, `submit`: hanya pemilik **dan** status `draft` atau `rejected` (tidak boleh diubah saat `pending` atau `approved`).
- **`App\Policies\ContributionPolicy` (Daffa):**
  - `view(User $user, Contribution $contribution)`: pemilik, **Super Admin**, atau **Admin Kampus** dari universitas yang sama (`$user->canManageUniversity(...)`).
  - `update`, `delete`: hanya pemilik **dan** status `pending` atau `rejected` (tidak boleh diubah setelah `approved`).
- **Master Data Multi-Kampus (Daffa):**
  - `UniversityController`: hanya **Super Admin** (`isSuperAdmin()`).
  - `FacultyController`, `ProdiController`, `VerifikasiController`: **Super Admin** mengelola semua universitas; **Admin Kampus** terisolasi pada `university_id` miliknya (`canManageUniversity()`).

---

## 7. Pembagian Jobdesk Kelompok (3 Anggota)

*(Fondasi awal repo, Laravel Breeze, Docker, migrasi database, seeder, dan seluruh modul utama serta perluasan multi-kampus sudah terintegrasi di branch `main`.)*

| Anggota | Peran | Branch | Route File | Dokumen Brief | Kepemilikan File Utama |
| --- | --- | --- | --- | --- | --- |
| **Ahsanu Amal** (`L200240101`) | **UI/UX** (Design System, Layout & Komponen Blade) | `feature/ui-ux` | — *(tidak ubah `routes/`)* | [docs/jobdesk/ui-ux.md](docs/jobdesk/ui-ux.md) | `tailwind.config.js`, `resources/css/app.css`, `resources/js/app.js`, `resources/views/welcome.blade.php`, `resources/views/layouts/*`, `resources/views/components/*`, `resources/views/auth/*`, `public/images/universities/*` |
| **Gandhi Probo P** (`L200240128`) | **Akademik, Skor, Profil & Leaderboard** | `feature/semester-nilai` | `routes/academic.php` | [docs/jobdesk/anggota-2.md](docs/jobdesk/anggota-2.md) | `ScoreService`, `SemesterPolicy`, `SemesterController`, `CourseGradeController`, `LeaderboardController`, `ProfileController`, `ProfileUpdateRequest`, `RegisteredUserController`, views `semesters/*` (termasuk `transcript`), `leaderboard/*` (termasuk `share`), `profile/*`, `ScoreServiceTest`, `SemesterTest`, `CourseGradeTest`, `LeaderboardTest`, `ProfileTest` |
| **M Daffa Haydar A** (`L200240142`) | **Kontribusi, Panel Admin & Dashboard** | `feature/kontribusi` | `routes/contributions.php` | [docs/jobdesk/anggota-3.md](docs/jobdesk/anggota-3.md) | `ContributionPolicy`, `ContributionController`, `VerifikasiController`, `UniversityController`, `FacultyController`, `ProdiController`, `DashboardController`, views `contributions/*`, `admin/verifikasi/*`, `admin/universities/*`, `admin/faculties/*`, `admin/prodis/*`, `dashboard.blade.php`, `ContributionTest`, `VerifikasiTest`, `UniversityFacultyTest`, `ProdiTest`, `DashboardTest` |

> **Koordinasi `auth/register.blade.php`:** Gandhi menambahkan input `prodi_id` (terkelompok per universitas & fakultas) & `angkatan` secara fungsional (nullable), lalu Ahsanu memoles tampilan `auth/*` dengan mempertahankan seluruh atribut `name`, `action`, `id`, `value`, dan `@csrf`.

---

## 8. Prompt Awal Siap Salin untuk Agent Masing-Masing Anggota

- **Ahsanu (UI/UX):** `"Baca AGENTS.md dan docs/jobdesk/ui-ux.md. Kerjakan tugas UI/UX di branch feature/ui-ux sesuai kontrak, jangan ubah file backend (app/, routes/, database/), selalu commit rapi, lalu jalankan npm run build dan php artisan test."`
- **Gandhi (Akademik, Skor, Profil & Leaderboard):** `"Baca AGENTS.md dan docs/jobdesk/anggota-2.md. Kerjakan seluruh tugas Gandhi di branch feature/semester-nilai sesuai kontrak, jangan sentuh file milik Daffa atau layouts/components UI/UX, selalu commit rapi, lalu jalankan php artisan test."`
- **Daffa (Kontribusi, Panel Admin & Dashboard):** `"Baca AGENTS.md dan docs/jobdesk/anggota-3.md. Kerjakan seluruh tugas Daffa di branch feature/kontribusi sesuai kontrak, jangan sentuh file milik Gandhi atau layouts/components UI/UX, selalu commit rapi, lalu jalankan php artisan test."`
