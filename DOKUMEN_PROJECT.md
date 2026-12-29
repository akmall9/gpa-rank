# Halaman Judul

**GPA Rank: Sistem Peringkat Prestasi Mahasiswa Berbasis Skor Komposit**

- Mata Kuliah: Pemrograman Web Berbasis Framework
- Kelompok: GPA Rank
- Dosen Pengampu: Mr. Widi Widayat
- Universitas Muhammadiyah Surakarta
- Tahun 2026

## 1. Deskripsi Project

### 1.1 Judul

"GPA Rank: Sistem Peringkat Prestasi Mahasiswa Berbasis Skor Komposit"

### 1.2 Identitas Anggota Kelompok

| No | Nama | NIM | Peran |
| --- | --- | --- | --- |
| 1 | Ahsanu Amal | L200240101 | UI/UX & Fondasi Awal (Design System, Layout & Komponen Blade) |
| 2 | Gandhi Probo P | L200240128 | Akademik, `ScoreService`, Profil & Leaderboard |
| 3 | M Daffa Haydar A | L200240142 | Kontribusi, Panel Admin (Verifikasi & Master Multi-Kampus) & Dashboard |

### 1.3 Deskripsi Aplikasi

GPA Rank adalah website peringkat prestasi mahasiswa yang memotivasi mahasiswa melalui **skor komposit**, bukan hanya IPK. Skor tersebut menggabungkan komponen akademik, progres, konsistensi, dan kontribusi sehingga pencapaian di luar kelas juga mendapat pengakuan.

Nilai IPS tidak diinput langsung oleh mahasiswa. Sistem menghitung IPS secara otomatis dari nilai setiap mata kuliah yang diinput mahasiswa pada tiap semester. Seluruh data akademik beserta dokumen KHS dan bukti kontribusi disimpan di **storage private** (`storage/app/private`) dan harus diverifikasi oleh admin sebelum masuk ke perhitungan skor.

Peringkat mendukung struktur **multi-kampus** (**Universitas → Fakultas → Program Studi**) sehingga perbandingan tetap adil di tingkat prodi, fakultas, maupun universitas, disertai pemisahan kewenangan **Super Admin** dan **Admin Kampus**. Penggunaan sistem tier (**Bronze → Diamond**) dan opsi privasi `tampil_publik` menjaga peringkat tetap kompetitif, transparan, dan memotivasi.

### 1.4 Tujuan

**Tujuan umum:** menyediakan sistem peringkat prestasi mahasiswa yang transparan, adil, dan memotivasi melalui skor komposit.

**Tujuan khusus:**

1. Menghitung IPS dan IPK otomatis dari nilai mata kuliah yang diinput mahasiswa per semester.
2. Memastikan keakuratan data akademik dan kontribusi melalui penyimpanan dokumen private, verifikasi admin, dan penanda validasi otomatis.
3. Menyusun peringkat multi-cakupan (Prodi, Fakultas, Universitas) dengan sistem tier yang adil serta isolasi pengelolaan Admin Kampus.
4. Menampilkan dashboard, transkrip, leaderboard publik, dan kartu share peringkat yang menghormati pengaturan `tampil_publik`.

### 1.5 Fitur Utama

| Fitur | Deskripsi Singkat |
| --- | --- |
| Autentikasi & Multi-Role | Login, registrasi dengan pilihan prodi terkelompok per universitas & fakultas, serta peran **Mahasiswa**, **Admin Kampus**, dan **Super Admin**. |
| Input Nilai & Transkrip | CRUD semester dan input nilai mata kuliah dinamis (satuan maupun *bulk*) dengan IPS/IPK otomatis, checklist kesiapan verifikasi, serta halaman transkrip terverifikasi. |
| Upload & Pratinjau KHS Private | Mengunggah dokumen KHS ke storage private (`storage/app/private`) dengan pratinjau/unduhan terotorisasi. |
| Pengelolaan Kontribusi | CRUD kontribusi lomba, sertifikasi, organisasi, dan publikasi beserta upload bukti private, filter, pencarian, dan estimasi poin. |
| Panel Verifikasi Admin | Approve atau reject semester dan kontribusi disertai catatan, **flag validasi otomatis** (KHS/bukti hilang, tanpa MK, SKS tidak wajar, lonjakan IPS ekstrem), **bulk approve**, filter multi-kampus, dan **export CSV** rekap. |
| Master Data Multi-Kampus | CRUD **Universitas** (dengan logo/emblem — Super Admin), **Fakultas**, dan **Program Studi** dengan isolasi akses untuk Admin Kampus. |
| Perhitungan Skor Komposit | Akademik 40%, Progres 25%, Konsistensi 15%, Kontribusi 20% (hanya data `approved`). |
| Sistem Tier | Penetapan tingkat **Bronze** (`< 50`), **Silver** (`>= 50`), **Gold** (`>= 70`), dan **Diamond** (`>= 85`). |
| Dashboard | Ringkasan skor, grafik tren IPS & skor, posisi prodi, **What-If Score Simulator**, **rekomendasi aksi**, dan status verifikasi bagi mahasiswa; antrean pending & distribusi tier bagi admin. |
| Leaderboard & Kartu Share | Peringkat publik per **Prodi**, **Fakultas**, dan **Universitas** dengan filter angkatan/tier, pencarian, sortir komponen, opsi `tampil_publik`, serta kartu share peringkat dengan ekspor PNG **IG Story (9:16)** dan **IG Feed (4:5)**. |

### 1.6 Rumus Skor

```text
Skor Akhir = 0,40 x Akademik
           + 0,25 x Progres
           + 0,15 x Konsistensi
           + 0,20 x Kontribusi

Akademik     = (IPK berbobot SKS lintas semester approved / 4,0) x 100
Progres      = min(jumlah semester approved / 8, 1) x 100
Konsistensi  = 0 (0 sem), 50 (1 sem), atau clamp(100 - stdDevPopulasi(IPS) x 100, 0..100) (>= 2 sem)
Kontribusi   = min(total poin kontribusi approved, 100)  [kampus=10, nasional=25, internasional=50]

Tier         = penetapan tingkat berdasarkan Skor Akhir (skala 0,00 - 100,00)
```

| Tier | Rentang Skor | Keterangan |
| --- | --- | --- |
| Bronze | `< 50,00` | Tingkat awal. |
| Silver | `50,00 – 69,99` | Tingkat lanjutan setelah Bronze. |
| Gold | `70,00 – 84,99` | Tingkat lanjutan setelah Silver. |
| Diamond | `>= 85,00` | Tingkat tertinggi. |

### 1.7 Teknologi

- PHP `^8.2` (Docker: `php:8.3-cli-alpine`) & Laravel 11 (`^11.31`)
- Laravel Breeze (`^2.4`) dengan Blade
- Tailwind CSS (`^3.1`), Alpine.js (`^3.4`), Vite (`^6.0`)
- SQLite (default; named volume di Docker) / kompatibel MySQL
- Docker & Docker Compose
- PHPUnit (`^11.0.1`)
- Git & GitHub

### 1.8 Batasan Cakupan

Integrasi dengan STAR/LMS, scraping data nilai, dan fitur sosial (komentar, pertemanan, pesan) tidak termasuk dalam cakupan project ini. Ketiga hal tersebut menjadi rencana pengembangan lanjutan setelah rilis awal.

## 2. Task Breakdown

### 2.1 Pembagian Tugas

| Anggota | Modul CRUD | Fitur Tambahan | Tabel | File Utama |
| --- | --- | --- | --- | --- |
| Ahsanu Amal (`feature/ui-ux`) | — | Setup repo, Breeze, Docker, middleware `role`, migrasi & seeder *(selesai)*; design system Tailwind, komponen Blade reusable, landing page interaktif, layout publik & auth | — | `tailwind.config.js`, `resources/views/layouts/*`, `resources/views/components/*`, `resources/views/welcome.blade.php`, `resources/views/auth/*` |
| Gandhi Probo P (`feature/semester-nilai`) | CRUD Semester + Mata Kuliah | Input nilai dinamis & *bulk*, IPS/IPK otomatis, transkrip, upload/pratinjau KHS private, `SemesterPolicy` (isolasi Admin Kampus), ajukan verifikasi, `ScoreService` + unit test, profil + toggle `tampil_publik`, registrasi, Leaderboard multi-cakupan + kartu share PNG | `semesters`, `course_grades`, `users` | `SemesterController`, `CourseGradeController`, `SemesterPolicy`, `ScoreService`, `LeaderboardController`, `ProfileController`, `RegisteredUserController` |
| M Daffa Haydar A (`feature/kontribusi`) | CRUD Kontribusi, CRUD Universitas, Fakultas & Prodi (admin) | Upload bukti private, `ContributionPolicy` (isolasi Admin Kampus), panel admin verifikasi (semester & kontribusi), flag validasi otomatis, bulk approve, export CSV rekap, Dashboard mahasiswa & admin | `contributions`, `universities`, `faculties`, `prodis` | `ContributionController`, `VerifikasiController`, `UniversityController`, `FacultyController`, `ProdiController`, `ContributionPolicy`, `DashboardController` |

> **Panduan detail kontrak teknis tiap anggota:** lihat [AGENTS.md](AGENTS.md), [docs/jobdesk/ui-ux.md](docs/jobdesk/ui-ux.md), [docs/jobdesk/anggota-2.md](docs/jobdesk/anggota-2.md), dan [docs/jobdesk/anggota-3.md](docs/jobdesk/anggota-3.md).

### 2.2 Tanggung Jawab Modul

Setiap anggota memegang area tanggung jawab yang jelas dan tidak saling tumpang tindih:
- **Ahsanu Amal (UI/UX & Fondasi):** fondasi awal repository (Laravel Breeze, Docker, migrasi dasar, seeder, middleware `role`), design system, layout, komponen Blade reusable, landing page, dan konsistensi tampilan seluruh halaman.
- **Gandhi Probo P (Akademik & Skor):** modul CRUD Semester dan Mata Kuliah, perhitungan otomatis IPS/IPK & skor komposit (`ScoreService`), transkrip, manajemen profil & visibilitas publik, serta Leaderboard multi-cakupan & kartu share.
- **M Daffa Haydar A (Kontribusi & Panel Admin):** modul CRUD Kontribusi, CRUD Master Multi-Kampus (Universitas, Fakultas, Prodi), panel verifikasi admin beserta flag validasi otomatis/export CSV/bulk approve, dan Dashboard.

### 2.3 Ketergantungan Antar Anggota

```text
Ahsanu Amal (fondasi repo, Breeze, Docker, middleware role, UI/UX)
    ├──> Gandhi Probo P (Akademik, ScoreService, Profil, Leaderboard)
    └──> M Daffa Haydar A (Kontribusi, Verifikasi, Master Multi-Kampus, Dashboard)

Gandhi Probo P ---> ScoreService::hitung() & ScoreService::hitungIps()
    ├──> Gandhi Probo P (Leaderboard, Semester & Transkrip)
    └──> M Daffa Haydar A (Dashboard & Panel Verifikasi)
```

Fondasi repo dan design system disiapkan terlebih dahulu oleh Ahsanu agar menjadi dasar bersama. Selanjutnya `ScoreService` dari Gandhi digunakan baik oleh Leaderboard/Semester (Gandhi) maupun Dashboard/Panel Verifikasi (Daffa).

### 2.4 Kontrak ScoreService

```php
public function hitung(User $user): array

// Kunci array yang dikembalikan (skala 0.00 - 100.00):
// [
//     'total'       => skor komposit,
//     'tier'        => 'Bronze' | 'Silver' | 'Gold' | 'Diamond',
//     'akademik'    => skor komponen akademik,
//     'progres'     => skor komponen progres,
//     'konsistensi' => skor komponen konsistensi,
//     'kontribusi'  => skor komponen kontribusi,
// ]

public function hitungIps(Semester $semester): float
// IPS berbobot SKS untuk satu semester (0.00 jika belum ada MK / total SKS = 0)
```

Rincian bobot nilai huruf, formula tiap komponen, dan ambang tier dikunci di [AGENTS.md](AGENTS.md#5-kontrak-scoreservice-dikerjakan-gandhi-dipakai-gandhi--daffa).

### 2.5 Jadwal Pengerjaan

| Minggu | Ahsanu Amal (UI/UX & Fondasi) | Gandhi Probo P (Akademik & Skor) | M Daffa Haydar A (Kontribusi & Admin) |
| --- | --- | --- | --- |
| 1 | Setup repo, Breeze, Docker, role middleware, migrasi awal & seeder | Rancang & implementasi CRUD Semester, Mata Kuliah, dan KHS private | Rancang & implementasi CRUD Kontribusi & bukti private |
| 2 | Design system Tailwind, komponen Blade reusable, layout publik & auth | `ScoreService` + unit test, pengajuan verifikasi & `SemesterPolicy` | Panel verifikasi admin, flag validasi otomatis & CRUD Master Prodi |
| 3 | Landing page interaktif, favicon/manifest, poles visual modul | Profil + `tampil_publik`, Leaderboard, Transkrip & bulk input nilai | Dashboard terintegrasi `ScoreService`, export CSV & bulk approve |
| 4 | Sinkronisasi multi-kampus & poles akhir seluruh view | Leaderboard multi-cakupan (Prodi/Fakultas/Univ) & kartu share PNG | CRUD Universitas & Fakultas + isolasi Admin Kampus lintas kampus |
| 5 | Pengujian akhir, perbaikan Docker/dokumentasi & demo | Pengujian akhir, dokumentasi & demo | Pengujian akhir, dokumentasi & demo |

### 2.6 Alur Git

- Branch utama: `main`.
- Branch fitur: `feature/ui-ux`, `feature/semester-nilai`, `feature/kontribusi`.
- Setiap branch digabung ke `main` melalui Pull Request dengan review dari anggota lain.
- Format pesan commit: `feat(modul): deskripsi` / `fix(modul): deskripsi` / `chore(modul): deskripsi`.

## 3. Project Repository

- Link repository: [https://github.com/akmall9/gpa-rank](https://github.com/akmall9/gpa-rank)
- Platform: GitHub

Checklist status repository:

- [x] Seluruh anggota sudah tergabung dan berkontribusi via Pull Request.
- [x] Proyek Laravel 11 + Breeze + Docker sudah terintegrasi penuh di branch `main`.
- [x] Seluruh modul inti, fitur multi-kampus, dan 77 test PHPUnit lulus.
- [x] README dan dokumentasi teknis lengkap tersedia.

Struktur folder proyek aktual:

```text
gpa-rank/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Policies/
│   └── Services/
├── database/
│   ├── migrations/
│   └── seeders/
├── docker/
├── docs/
│   ├── ARCHITECTURE.md
│   ├── ROUTES_AND_FEATURES.md
│   ├── USER_GUIDE.md
│   ├── UI_COMPONENTS.md
│   ├── DEPLOYMENT_AND_TESTING.md
│   └── jobdesk/
├── public/images/universities/
├── resources/views/
├── routes/
└── tests/
```

## Lampiran: Rancangan Database

```text
RELASI

[universities] 1 --- * [faculties] 1 --- * [prodis] 1 --- * [users] 1 --- * [semesters] 1 --- * [course_grades]
       |                                                       |
       +--------------------- 1 --- * -------------------------+ (Admin Kampus: users.university_id)
                                                               |
                                                               +--- 1 --- * [contributions]

KOLOM PENTING

[universities]                                [faculties]
+----+------+-----------+-----------+         +----+---------------+------+
| id | nama | singkatan | logo_path |         | id | university_id | nama |
+----+------+-----------+-----------+         +----+---------------+------+

[prodis]                                      [users]
+----+------------+------+                    +----+----------+---------------+------+-------+------+----------+---------------+
| id | faculty_id | nama |                    | id | prodi_id | university_id | name | email | role | angkatan | tampil_publik |
+----+------------+------+                    +----+----------+---------------+------+-------+------+----------+---------------+

[semesters]                                                               [course_grades]
+----+---------+-------------+--------+----------+---------------------+  +----+-------------+---------+-----+-------+
| id | user_id | semester_ke | status | khs_path | catatan_verifikator |  | id | semester_id | nama_mk | sks | nilai |
+----+---------+-------------+--------+----------+---------------------+  +----+-------------+---------+-----+-------+

[contributions]
+----+---------+-------+----------+---------+------------+--------+---------------------+
| id | user_id | judul | kategori | tingkat | bukti_path | status | catatan_verifikator |
+----+---------+-------+----------+---------+------------+--------+---------------------+
```

Catatan relasi dan constraint utama:
- `faculties.university_id` merujuk ke `universities.id` (`cascadeOnDelete`, unik per `(university_id, nama)`).
- `prodis.faculty_id` merujuk ke `faculties.id` (`nullOnDelete`, unik per `(faculty_id, nama)`).
- `users.prodi_id` merujuk ke `prodis.id` (`nullOnDelete`) dan `users.university_id` merujuk ke `universities.id` (`nullOnDelete`; `null` pada admin berarti **Super Admin**, terisi berarti **Admin Kampus**).
- `semesters.user_id` dan `contributions.user_id` merujuk ke `users.id` (`cascadeOnDelete`; `semesters` unik per `(user_id, semester_ke)`).
- `course_grades.semester_id` merujuk ke `semesters.id` (`cascadeOnDelete`).

## Referensi Dokumentasi Teknis Lanjutan

- Arsitektur, ERD Mermaid, State Machine & Keamanan: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)
- Referensi Lengkap Route, Filter, Validasi & Flag Otomatis: [docs/ROUTES_AND_FEATURES.md](docs/ROUTES_AND_FEATURES.md)
- Panduan Pengguna (Guest, Mahasiswa, Admin Kampus, Super Admin): [docs/USER_GUIDE.md](docs/USER_GUIDE.md)
- Design System & Komponen UI Blade: [docs/UI_COMPONENTS.md](docs/UI_COMPONENTS.md)
- Setup Docker, Troubleshooting & Cakupan 77 Test PHPUnit: [docs/DEPLOYMENT_AND_TESTING.md](docs/DEPLOYMENT_AND_TESTING.md)
