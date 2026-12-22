# GPA Rank: Sistem Peringkat Prestasi Mahasiswa Berbasis Skor Komposit

GPA Rank adalah website peringkat prestasi mahasiswa yang menilai mahasiswa melalui skor komposit, bukan hanya IPK. Skor menggabungkan komponen akademik, progres, konsistensi, dan kontribusi. IPS dihitung sistem dari nilai per mata kuliah, data diverifikasi admin berdasarkan KHS, dan peringkat disusun per prodi dengan sistem tier.

## Fitur Utama

| Fitur | Deskripsi Singkat |
| --- | --- |
| Autentikasi & role | Pembedaan peran mahasiswa dan admin. |
| Input nilai per mata kuliah | Input nilai dinamis per semester dengan IPS otomatis. |
| Upload KHS | Dokumen KHS disimpan di storage private untuk verifikasi. |
| Pengelolaan kontribusi | CRUD lomba, sertifikasi, organisasi, dan publikasi beserta bukti. |
| Verifikasi admin | Approve/reject disertai catatan dan penanda validasi otomatis. |
| Perhitungan skor | Akademik 40%, Progres 25%, Konsistensi 15%, Kontribusi 20%. |
| Tier | Penetapan tingkat Bronze sampai Diamond. |
| Dashboard & leaderboard | Ringkasan skor dan peringkat per prodi dengan opsi tampil publik. |

## Teknologi

- Laravel 11 dan Breeze (Blade)
- MySQL/SQLite
- Tailwind CSS
- PHPUnit (`^11.0.1`)
- Git

## Dokumentasi

- Rancangan lengkap project, pembagian tugas, rumus skor, dan rancangan database ada di [DOKUMEN_PROJECT.md](DOKUMEN_PROJECT.md).
- Kontrak teknis dan panduan kerja AI agent tiap anggota ada di [AGENTS.md](AGENTS.md):
  - [Jobdesk UI/UX (Design System, Layout & Komponen Blade)](docs/jobdesk/ui-ux.md)
  - [Jobdesk Anggota 1 (Fondasi, Akun, Prodi & Leaderboard)](docs/jobdesk/anggota-1.md)
  - [Jobdesk Anggota 2 (Akademik & ScoreService)](docs/jobdesk/anggota-2.md)
  - [Jobdesk Anggota 3 (Kontribusi, Verifikasi & Dashboard)](docs/jobdesk/anggota-3.md)

## Menjalankan Project

### Dengan Docker

```bash
docker compose up --build
```

Aplikasi dapat diakses di `http://localhost:8000`. Entrypoint container otomatis menyiapkan `.env`, `APP_KEY`, database SQLite, dependency Composer dan Node, migrasi + seeder, serta build asset. Untuk menjalankan lagi setelah kode berubah, cukup ulangi perintah tersebut.

Perintah bantu lewat `Makefile`:

```bash
make up      # build + jalankan aplikasi
make logs    # lihat log aplikasi
make shell   # masuk ke container
make test    # jalankan test
make down    # hentikan container
```

Dependency disimpan di folder `vendor/` dan `node_modules/` pada project. Hapus kedua folder tersebut jika ingin instalasi ulang dari awal.

### Tanpa Docker

```bash
composer install
test -f database/database.sqlite || touch database/database.sqlite
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

## Struktur Singkat

```text
app/Http/Controllers/    Controller aplikasi
app/Models/              Model Eloquent
app/Policies/            Kebijakan otorisasi
app/Services/            Logika perhitungan skor
database/migrations/     Migrasi tabel
resources/views/         Tampilan Blade
```
