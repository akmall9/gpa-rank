# GPA Rank: Sistem Peringkat Prestasi Mahasiswa Berbasis Skor Komposit

GPA Rank adalah aplikasi web peringkat prestasi mahasiswa yang menilai mahasiswa melalui **skor komposit**, bukan hanya IPK. Skor menggabungkan komponen akademik, progres, konsistensi, dan kontribusi. IPS dihitung otomatis oleh sistem dari nilai per mata kuliah, seluruh dokumen KHS dan bukti kontribusi disimpan di storage private dan diverifikasi admin, serta peringkat disusun secara adil dengan dukungan **multi-kampus** (Prodi, Fakultas, Universitas) dan sistem tier (**Bronze → Diamond**).

## Fitur Utama

| Fitur | Deskripsi Singkat |
| --- | --- |
| Autentikasi & Multi-Role | Login, registrasi (dengan pilihan prodi terkelompok per universitas & fakultas), serta pemisahan peran **Mahasiswa**, **Admin Kampus** (terisolasi per universitas), dan **Super Admin**. |
| Input Nilai & Transkrip | CRUD semester, input nilai mata kuliah satuan maupun sekaligus (*bulk*), penghitungan IPS/IPK otomatis, checklist kesiapan verifikasi, serta halaman transkrip terverifikasi. |
| Upload & Pratinjau KHS Private | Dokumen KHS disimpan di storage private (`storage/app/private`), dapat dipratinjau/diunduh hanya oleh pemilik atau admin yang berwenang. |
| Pengelolaan Kontribusi | CRUD kontribusi lomba, sertifikasi, organisasi, dan publikasi beserta upload bukti private, filter, pencarian, dan estimasi potensi poin. |
| Panel Verifikasi Admin | Approve/reject semester & kontribusi dengan catatan verifikator, **flag validasi otomatis** (KHS/bukti hilang, tanpa MK, SKS tidak wajar, lonjakan IPS ekstrem), **bulk approve** pengajuan bersih, filter multi-kampus, dan **export CSV** rekap. |
| Master Data Multi-Kampus | CRUD **Universitas** (dengan emblem/logo bawaan & monogram fallback — Super Admin), **Fakultas**, dan **Program Studi** (terisolasi untuk Admin Kampus) beserta analitik ringkas. |
| Perhitungan Skor & Tier | Skor komposit: **Akademik 40%**, **Progres 25%**, **Konsistensi 15%**, **Kontribusi 20%** dengan tier **Bronze** (`< 50`), **Silver** (`>= 50`), **Gold** (`>= 70`), dan **Diamond** (`>= 85`). |
| Dashboard | Ringkasan skor komposit, grafik tren IPS & skor, posisi & perbandingan rata-rata prodi, **What-If Score Simulator**, **rekomendasi aksi otomatis**, status verifikasi & catatan revisi bagi mahasiswa; antrean pending & distribusi tier bagi admin. |
| Leaderboard & Share Kartu Rank | Peringkat publik lintas cakupan (**Prodi**, **Fakultas**, **Universitas**), filter angkatan/tier, pencarian, sortir komponen, perbandingan prodi, opsi privasi `tampil_publik`, serta kartu share rank dengan ekspor PNG **IG Story (9:16)** dan **IG Feed (4:5)**. |

## Teknologi

- **Backend:** PHP `^8.2` (Docker: `php:8.3-cli-alpine`), Laravel `^11.31`
- **Auth & Frontend:** Laravel Breeze `^2.4` (Blade), Tailwind CSS `^3.1`, Alpine.js `^3.4`, Vite `^6.0`
- **Database:** SQLite (default) / kompatibel MySQL
- **Container & Testing:** Docker + Docker Compose, PHPUnit `^11.0.1`
- **Version Control:** Git & GitHub (`https://github.com/akmall9/gpa-rank`)

## Dokumentasi Lengkap

| Dokumen | Isi |
| --- | --- |
| [DOKUMEN_PROJECT.md](DOKUMEN_PROJECT.md) | Dokumen formal project (latar belakang, tujuan, rumus skor, pembagian tugas, jadwal, dan rancangan DB). |
| [AGENTS.md](AGENTS.md) | Panduan & kontrak teknis tunggal (route, policy, skema DB, `ScoreService`) untuk kolaborasi tim & AI agent. |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Arsitektur sistem, ERD lengkap (Mermaid), state machine verifikasi, matriks RBAC multi-kampus, contoh hitung `ScoreService`, dan desain keamanan. |
| [docs/ROUTES_AND_FEATURES.md](docs/ROUTES_AND_FEATURES.md) | Referensi lengkap seluruh endpoint/route, query filter, aturan validasi Form Request, flag validasi otomatis, dan format ekspor CSV/PNG. |
| [docs/USER_GUIDE.md](docs/USER_GUIDE.md) | Panduan pengguna langkah demi langkah untuk Tamu, Mahasiswa, Admin Kampus, dan Super Admin. |
| [docs/UI_COMPONENTS.md](docs/UI_COMPONENTS.md) | Design system (*Cyber-Academic Dark Theme*), palet Tailwind, layout Blade, dan katalog komponen reusable (`<x-score-card>`, `<x-trend-chart>`, dll.). |
| [docs/DEPLOYMENT_AND_TESTING.md](docs/DEPLOYMENT_AND_TESTING.md) | Arsitektur Docker, konfigurasi `.env` (SQLite/MySQL), troubleshooting, dan pemetaan lengkap 77 test PHPUnit. |

Brief jobdesk masing-masing anggota:
- [Ahsanu Amal — UI/UX (Design System, Layout & Komponen Blade)](docs/jobdesk/ui-ux.md)
- [Gandhi Probo P — Akademik, `ScoreService`, Profil & Leaderboard](docs/jobdesk/anggota-2.md)
- [M Daffa Haydar A — Kontribusi, Panel Admin & Dashboard](docs/jobdesk/anggota-3.md)

## Menjalankan Project

### Dengan Docker (Direkomendasikan)

```bash
docker compose up --build
```

Aplikasi dapat diakses di `http://localhost:8000`. Entrypoint container otomatis menyiapkan `.env`, `APP_KEY`, database SQLite, dependency Composer dan Node, migrasi + seeder, serta build asset Vite.

> **Catatan SQLite di Docker:** Database SQLite container disimpan pada Docker named volume `sqlite_data` (`/var/lib/sqlite/database.sqlite`) agar stabil di Windows/Docker Desktop (`virtiofs`). Untuk mereset database Docker dari awal, jalankan `docker compose exec app php artisan migrate:fresh --seed` atau `docker compose down -v`.

Perintah bantu lewat `Makefile`:

```bash
make up      # build + jalankan aplikasi di http://localhost:8000
make logs    # lihat log aplikasi
make shell   # masuk ke shell container
make test    # jalankan seluruh test PHPUnit
make down    # hentikan container
```

Dependency disimpan di folder `vendor/` dan `node_modules/` pada project. Hapus kedua folder tersebut jika ingin instalasi ulang dari awal.

### Tanpa Docker (Lokal)

```bash
composer install
cp .env.example .env
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

## Akun Demo Seed Bawaan

Setelah menjalankan migrasi + seeder (`php artisan migrate --seed`), tersedia data contoh untuk 3 universitas (**UMS**, **UGM**, **UNS**) dan akun berikut (password semua: `password`):

| Peran | Email | Keterangan |
| --- | --- | --- |
| Super Admin | `admin@test.com` | Akses penuh verifikasi lintas kampus dan master Universitas/Fakultas/Prodi |
| Mahasiswa | `mhs1@test.com` s.d. `mhs5@test.com` | Tersebar di 3 prodi UMS dengan semester 1 `approved`, semester 2 berstatus variatif (`approved`, `pending`, `draft`, `rejected`), serta contoh kontribusi |

## Pengujian

Seluruh pengujian menggunakan **PHPUnit** dengan database SQLite `:memory:` yang dipaksa aktif di `phpunit.xml` sehingga tidak memengaruhi database aplikasi yang sedang berjalan:

```bash
# Via Docker
make test

# Tanpa Docker
php artisan test
```

Total test suite saat ini: **77 test lulus (383 assertions)** mencakup `ScoreService`, autentikasi, CRUD semester & nilai, upload/download KHS & bukti private, kontribusi, verifikasi & isolasi Admin Kampus, master Universitas/Fakultas/Prodi, profil, dashboard, dan leaderboard.

## Struktur Singkat

```text
app/
├── Http/Controllers/    Controller aplikasi (akademik, kontribusi, leaderboard, admin)
├── Http/Middleware/     Middleware role (alias `role`)
├── Http/Requests/       Form Request validasi input
├── Models/              Model Eloquent (University, Faculty, Prodi, User, Semester, CourseGrade, Contribution)
├── Policies/            Otorisasi akses & isolasi Admin Kampus (SemesterPolicy, ContributionPolicy)
└── Services/            Logika perhitungan skor komposit & IPS (ScoreService)
database/
├── migrations/          Skema tabel termasuk multi-kampus
└── seeders/             Seeder prodi/universitas/fakultas, user, dan kontribusi
docker/                  Entrypoint otomatis container Docker
resources/views/         Tampilan Blade & komponen reusable UI/UX
routes/                  Route modular (web.php, auth.php, academic.php, contributions.php)
tests/                   Unit & Feature test PHPUnit
```
