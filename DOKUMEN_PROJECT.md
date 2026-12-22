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
| 1 | Ahsanu Amal | L200240101 | UI/UX (Design System, Layout & Komponen Blade) *(sebelumnya fondasi awal Anggota 1)* |
| 2 | Gandhi Probo P | L200240128 | Anggota 2 (Akademik) |
| 3 | M Daffa Haydar A | L200240142 | Anggota 3 (Kontribusi & Verifikasi) |

> **Catatan pembagian ulang:** Setup fondasi awal Anggota 1 (repo, Breeze, middleware `role`, migrasi, seeder) sudah selesai dikerjakan oleh Ahsanu Amal. Sisa tugas backend **Anggota 1** (CRUD Prodi, perluasan Profil/Registrasi, Leaderboard) ditandai **perlu pembagian ulang**.

### 1.3 Deskripsi Aplikasi

GPA Rank adalah website peringkat prestasi mahasiswa yang memotivasi mahasiswa melalui skor komposit, bukan hanya IPK. Skor tersebut menggabungkan komponen akademik, progres, konsistensi, dan kontribusi sehingga pencapaian di luar kelas juga mendapat pengakuan.

Nilai IPS tidak diinput langsung oleh mahasiswa. Sistem menghitung IPS dari nilai setiap mata kuliah yang diinput mahasiswa pada tiap semester. Seluruh data akademik kemudian diverifikasi oleh admin berdasarkan dokumen KHS sebelum digunakan dalam perhitungan skor.

Peringkat disusun per program studi agar perbandingan tetap adil. Penggunaan sistem tier bertujuan menjaga peringkat tetap kompetitif tanpa mendemotivasi mahasiswa yang berada di posisi bawah.

### 1.4 Tujuan

**Tujuan umum:** menyediakan sistem peringkat prestasi mahasiswa yang transparan, adil, dan memotivasi melalui skor komposit.

**Tujuan khusus:**

1. Menghitung IPS otomatis dari nilai mata kuliah yang diinput mahasiswa.
2. Memastikan keakuratan data akademik dan kontribusi melalui verifikasi admin.
3. Menyusun peringkat per prodi dengan sistem tier yang adil.
4. Menampilkan dashboard dan leaderboard yang dapat diakses sesuai pengaturan tampil publik.

### 1.5 Fitur Utama

| Fitur | Deskripsi Singkat |
| --- | --- |
| Autentikasi & role | Login dan pembedaan peran mahasiswa serta admin. |
| Input nilai per mata kuliah | Input nilai dinamis per semester dengan IPS otomatis. |
| Upload KHS | Mengunggah dokumen KHS ke storage private untuk keperluan verifikasi. |
| Pengelolaan kontribusi | CRUD kontribusi lomba, sertifikasi, organisasi, dan publikasi beserta upload bukti. |
| Verifikasi admin | Approve atau reject data semester dan kontribusi disertai catatan, dengan penanda validasi otomatis. |
| Perhitungan skor | Skor komposit: Akademik 40%, Progres 25%, Konsistensi 15%, Kontribusi 20%. |
| Tier | Penetapan tingkat Bronze sampai Diamond berdasarkan skor akhir. |
| Dashboard | Ringkasan skor, komponen penilaian, dan status verifikasi bagi mahasiswa. |
| Leaderboard | Peringkat per prodi dengan opsi tampil publik. |

### 1.6 Rumus Skor

```text
Skor Akhir = 0,40 x Akademik
           + 0,25 x Progres
           + 0,15 x Konsistensi
           + 0,20 x Kontribusi

Akademik     = komponen yang dihitung dari IPS berdasarkan course_grades
Progres      = komponen ketercapaian semester yang terverifikasi
Konsistensi  = komponen kestabilan nilai antarsemester
Kontribusi   = komponen kontribusi yang disetujui admin

Tier = penetapan tingkat berdasarkan Skor Akhir
```

| Tier | Keterangan |
| --- | --- |
| Bronze | Tingkat awal. |
| Silver | Tingkat lanjutan setelah Bronze. |
| Gold | Tingkat lanjutan setelah Silver. |
| Diamond | Tingkat tertinggi. |

### 1.7 Teknologi

- Laravel 11
- Breeze dengan Blade
- MySQL/SQLite
- Tailwind CSS
- PHPUnit (`^11.0.1`)
- Git

### 1.8 Batasan Cakupan

Integrasi dengan STAR/LMS, scraping data nilai, dan fitur sosial tidak termasuk dalam cakupan project ini. Ketiga hal tersebut menjadi rencana pengembangan lanjutan setelah rilis awal.

## 2. Task Breakdown

### 2.1 Pembagian Tugas

| Peran | Modul CRUD | Fitur Tambahan | Tabel | File Utama |
| --- | --- | --- | --- | --- |
| UI/UX — Ahsanu Amal | — | Design system Tailwind, komponen Blade reusable (tier/status/score card/alert/empty state/flag), landing page `welcome.blade.php`, layout publik & auth | — | `tailwind.config.js`, `resources/views/layouts/*`, `resources/views/components/*`, `resources/views/welcome.blade.php`, `resources/views/auth/*` |
| Anggota 1 (Fondasi & Akun) — *TBD (perlu pembagian ulang)* | CRUD Prodi (admin) | Setup repo *(selesai)*, Breeze *(selesai)*, middleware `role` *(selesai)*, seeder *(selesai)*, profil + toggle `tampil_publik`, Leaderboard | `users`, `prodis` | `ProdiController`, `App\Http\Middleware\Role`, `LeaderboardController`, `ProfileController` |
| Anggota 2 (Akademik) — Gandhi Probo P | CRUD Semester + Mata Kuliah | Input nilai dinamis, IPS otomatis, upload KHS private, `SemesterPolicy`, ajukan verifikasi, `ScoreService` + unit test | `semesters`, `course_grades` | `SemesterController`, `CourseGradeController`, `SemesterPolicy`, `ScoreService` |
| Anggota 3 (Kontribusi & Verifikasi) — M Daffa Haydar A | CRUD Kontribusi | Upload bukti private, panel admin verifikasi (semester & kontribusi), flag validasi otomatis, Dashboard | `contributions` | `ContributionController`, `VerifikasiController`, `ContributionPolicy`, `DashboardController` |

> **Panduan detail untuk AI agent tiap anggota:** lihat [AGENTS.md](AGENTS.md), [docs/jobdesk/ui-ux.md](docs/jobdesk/ui-ux.md), [docs/jobdesk/anggota-1.md](docs/jobdesk/anggota-1.md), [docs/jobdesk/anggota-2.md](docs/jobdesk/anggota-2.md), dan [docs/jobdesk/anggota-3.md](docs/jobdesk/anggota-3.md).

### 2.2 Tanggung Jawab Modul

Setiap anggota bertanggung jawab atas minimal satu modul CRUD: Anggota 1 pada Prodi, Anggota 2 pada Semester dan Mata Kuliah, serta Anggota 3 pada Kontribusi.

### 2.3 Ketergantungan Antar Anggota

```text
Anggota 1 (setup repo, Breeze, role & middleware) ---> Anggota 2 (Akademik)
Anggota 1 (setup repo, Breeze, role & middleware) ---> Anggota 3 (Kontribusi & Verifikasi)

Anggota 2 ---> ScoreService::hitung()
Anggota 3 ---> Dashboard ---> ScoreService::hitung()
Anggota 1 ---> Leaderboard ---> ScoreService::hitung()
```

Anggota 1 menyelesaikan setup lebih dulu karena role, middleware, dan struktur repo menjadi dasar pekerjaan anggota lain. Dashboard dan Leaderboard memanggil ScoreService yang dikerjakan Anggota 2.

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

Rincian bobot nilai huruf, formula tiap komponen, dan ambang tier dikunci di [AGENTS.md](AGENTS.md#5-kontrak-scoreservice-dikerjakan-anggota-2-dipakai-anggota-1--3).

### 2.5 Jadwal Pengerjaan

| Minggu | Anggota 1 | Anggota 2 | Anggota 3 |
| --- | --- | --- | --- |
| 1 | Setup repo, Breeze, role & middleware; rancang migration users dan prodis | Rancang migration semesters dan course_grades | Rancang migration contributions |
| 2 | CRUD Prodi | CRUD Semester dan Mata Kuliah | CRUD Kontribusi |
| 3 | Profil dan toggle tampil_publik | ScoreService dan unit test | Panel verifikasi dan flag validasi otomatis |
| 4 | Leaderboard | Integrasi ScoreService ke dashboard dan leaderboard | Dashboard dan integrasi verifikasi |
| 5 | README dan demo | README dan demo | README dan demo |

### 2.6 Alur Git

- Branch utama: `main`.
- Branch fitur: `feature/setup-auth`, `feature/semester-nilai`, `feature/kontribusi`.
- Setiap branch digabung ke `main` melalui Pull Request dengan review dari anggota lain.
- Format pesan commit: `feat(modul): deskripsi`.

## 3. Project Repository

- Link repository: [https://github.com/...]
- Platform: [GitHub/GitLab]

Checklist akses:

- [ ] Seluruh anggota sudah diundang.
- [ ] Dosen sudah diundang.
- [ ] Proyek awal Laravel + Breeze sudah di-push ke branch main.
- [ ] README awal tersedia.

Struktur folder awal proyek:

```text
project/
├── app/
│   ├── Http/Controllers/
│   ├── Models/
│   ├── Policies/
│   └── Services/
├── database/
│   └── migrations/
└── resources/
    └── views/
```

## Lampiran: Rancangan Database

```text
RELASI

[prodis] 1 --- * [users] 1 --- * [semesters] 1 --- * [course_grades]
                       |
                       +--- 1 --- * [contributions]

KOLOM PENTING

[prodis]                  [users]
+----+----------------+   +----+----------+------+-------+------+----------+---------------+
| id | nama           |   | id | prodi_id | name | email | role | angkatan | tampil_publik |
+----+----------------+   +----+----------+------+-------+------+----------+---------------+

[semesters]                                                               [course_grades]
+----+---------+-------------+--------+----------+---------------------+  +----+-------------+---------+-----+-------+
| id | user_id | semester_ke | status | khs_path | catatan_verifikator |  | id | semester_id | nama_mk | sks | nilai |
+----+---------+-------------+--------+----------+---------------------+  +----+-------------+---------+-----+-------+

[contributions]
+----+---------+-------+----------+---------+------------+--------+---------------------+
| id | user_id | judul | kategori | tingkat | bukti_path | status | catatan_verifikator |
+----+---------+-------+----------+---------+------------+--------+---------------------+
```

Catatan: `users.prodi_id` merujuk ke `prodis.id`, `semesters.user_id` dan `contributions.user_id` merujuk ke `users.id`, serta `course_grades.semester_id` merujuk ke `semesters.id`.
