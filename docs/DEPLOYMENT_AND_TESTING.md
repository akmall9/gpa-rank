# Setup, Docker, Troubleshooting & Pengujian — GPA Rank

Panduan teknis menjalankan aplikasi pada Docker maupun environment lokal, konfigurasi `.env`, pemecahan masalah umum, dan dokumentasi lengkap test suite PHPUnit.

---

## 1. Arsitektur Docker

Repository menyediakan setup Docker satu perintah yang kompatibel lintas OS (Windows Docker Desktop, macOS, Linux):

| File | Peran |
| --- | --- |
| [Dockerfile](../Dockerfile) | Multi-stage image berbasis `php:8.3-cli-alpine` + Composer `2.8` + Node `20-alpine`, ekstensi PHP (`pdo_sqlite`, `pdo_mysql`, `zip`, `bcmath`, `intl`), direktori `/var/lib/sqlite` (`chown 1000:1000`), pembersihan CRLF `entrypoint.sh`, serta perintah default `php artisan serve --host 0.0.0.0 --no-reload`. |
| [docker-compose.yml](../docker-compose.yml) | Menjalankan service `app` pada port `8000:8000`, bind-mount source code `.:/var/www`, dan named volume `sqlite_data:/var/lib/sqlite` dengan `DB_DATABASE=/var/lib/sqlite/database.sqlite`. |
| [docker/entrypoint.sh](../docker/entrypoint.sh) | Otomatis menyalin `.env.example` → `.env`, menyiapkan file SQLite pada `$DB_DATABASE`, menjalankan `composer install` (jika `vendor/` belum ada), `key:generate`, `migrate --seed`, `npm ci` (jika `node_modules/` belum ada), dan `npm run build` (bisa dilewati dengan `BUILD_ASSETS=0`). |
| [Makefile](../Makefile) | Shortcut `make up`, `make down`, `make logs`, `make shell`, `make test`. |

### Kenapa SQLite Docker Disimpan di Named Volume & Memakai `--no-reload`?
1. **Named Volume `sqlite_data` (`/var/lib/sqlite/database.sqlite`):** Pada Docker Desktop Windows, bind mount `.:/var/www` menggunakan `virtiofs` yang bermasalah dengan rollback journal SQLite (memicu `SQLSTATE[HY000]: General error: 8 attempt to write a readonly database`). Menyimpan SQLite di named volume Linux (`ext4`) menghilangkan error tersebut sekaligus meningkatkan kecepatan baca/tulis.
2. **Flag `--no-reload` pada `php artisan serve`:** Secara default, `ServeCommand` Laravel menyaring environment variable container sehingga `DB_DATABASE` tidak diteruskan ke proses HTTP server. Flag `--no-reload` meneruskan seluruh environment variable container sekaligus mengaktifkan `PHP_CLI_SERVER_WORKERS=4`.
3. **Isolasi PHPUnit (`phpunit.xml`):** Konfigurasi `<server name="DB_DATABASE" value=":memory:" force="true"/>` dan `<env name="DB_DATABASE" value=":memory:" force="true"/>` menjamin `make test` selalu memakai database in-memory dan tidak pernah menghapus data di named volume `sqlite_data`.

---

## 2. Konfigurasi Environment (`.env`)

Konfigurasi default dari `.env.example` menggunakan SQLite. Untuk beralih ke **MySQL**, ubah variabel berikut di `.env` (dan sesuaikan `docker-compose.yml` bila memakai Docker):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gpa_rank
DB_USERNAME=root
DB_PASSWORD=
```

Variabel penting lainnya:
- `FILESYSTEM_DISK=local` → mengarahkan penyimpanan file ke `storage/app/private` (`config/filesystems.php`). **Jangan ubah ke `public`**.
- `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.
- `BUILD_ASSETS=0` *(opsional di Docker)* → lewati `npm run build` saat restart cepat jika asset tidak berubah.

---

## 3. Troubleshooting Masalah Umum

| Gejala / Error | Penyebab | Solusi |
| --- | --- | --- |
| `SQLSTATE[HY000]: General error: 8 attempt to write a readonly database` saat Docker up | Image/container lama masih memakai `database/database.sqlite` di bind mount Windows | Jalankan `docker compose down -v` lalu `docker compose up --build`. |
| `Vite manifest not found at: .../public/build/manifest.json` | Asset frontend belum di-build | Jalankan `npm run build` (atau `docker compose exec app npm run build`). |
| `Port 8000 is already allocated` | Port 8000 sedang dipakai proses lain | Hentikan aplikasi lain di port 8000, atau ubah mapping port di `docker-compose.yml` (mis. `"8080:8000"`). |
| Ingin reset total database & data seed Docker | Database persisten tersimpan di volume `sqlite_data` | Jalankan `docker compose exec app php artisan migrate:fresh --seed` atau `docker compose down -v && docker compose up --build`. |
| Ingin instalasi ulang dependency Composer/Node | Cache folder `vendor/` atau `node_modules/` korup | Hapus folder `vendor/` dan/atau `node_modules/`, lalu jalankan ulang `docker compose up --build`. |

---

## 4. Cakupan Test Suite PHPUnit (77 Test, 383 Assertions)

Jalankan seluruh pengujian dengan `make test` (Docker) atau `php artisan test` (lokal).

### Unit Tests (`tests/Unit/`)
| File Test | Cakupan Pengujian |
| --- | --- |
| `ScoreServiceTest.php` | `hitungIps()` kosong & berbobot SKS (`A`–`E`), `hitung()` 6 key kontrak hanya dari data `approved`, konsistensi `0` / `1` / `2+` semester (termasuk skor maksimum `100` saat IPS identik), cap kontribusi maksimal `100`, dan ambang tier `Bronze`–`Diamond`. |
| `ExampleTest.php` | Sanity check PHPUnit dasar. |

### Feature Tests (`tests/Feature/`)
| File Test | Cakupan Pengujian |
| --- | --- |
| `Auth/AuthenticationTest.php` | Render halaman login, login valid, tolak password salah, logout. |
| `Auth/RegistrationTest.php` | Render halaman register & registrasi pengguna baru. |
| `Auth/EmailVerificationTest.php` | Halaman verifikasi email, verifikasi valid, tolak hash tidak valid. |
| `Auth/PasswordConfirmationTest.php` | Konfirmasi password valid & tolak password salah. |
| `Auth/PasswordResetTest.php` | Halaman lupa password, request token, render reset & reset password valid. |
| `Auth/PasswordUpdateTest.php` | Ubah password & validasi password lama. |
| `SemesterTest.php` | CRUD semester & unik per user, otorisasi pemilik (`403` mahasiswa lain), upload/download & pratinjau inline KHS private di disk `local`, `404` bila belum diunggah, submit wajib MK + KHS & reset catatan, kunci saat `pending`/`approved`, tolak admin di route mahasiswa, ringkasan IPK & checklist kesiapan, isolasi download KHS Admin Kampus. |
| `CourseGradeTest.php` | CRUD nilai MK saat `draft`/`rejected`, tolak saat `pending`/`approved`/bukan pemilik, `404` lintas semester, validasi huruf mutu & SKS, bulk input banyak mata kuliah sekaligus. |
| `ContributionTest.php` | Tambah kontribusi + bukti tersimpan di disk `local`, edit kontribusi `rejected` mereset ke `pending` & menghapus catatan, kunci `approved`, otorisasi download bukti, hapus beserta file bukti, filter/pencarian & potensi poin. |
| `VerifikasiTest.php` | Tolak mahasiswa (`403`), approve/reject semester & kontribusi + wajib catatan saat reject, flag validasi otomatis (SKS anomali, file hilang, belum ada MK), filter status/prodi/pencarian/flagged, export CSV rekap, bulk approve hanya item bersih tanpa flag, isolasi Admin Kampus lintas universitas. |
| `UniversityFacultyTest.php` | CRUD Universitas khusus Super Admin (`403` untuk Admin Kampus), prodi bernama sama di universitas berbeda diizinkan, isolasi Admin Kampus pada Fakultas & Prodi. |
| `ProdiTest.php` | Redirect guest & `403` mahasiswa, CRUD prodi + validasi unik, pencarian & analitik prodi. |
| `LeaderboardTest.php` | Akses publik guest (`200 OK`), filter prodi/privasi/role & urutan descending, pencarian/filter angkatan/tier & posisi pengguna, sortir komponen & perbandingan prodi, halaman share kartu rank (`404` untuk privat/admin), cakupan multi-kampus (Prodi/Fakultas/Universitas). |
| `DashboardTest.php` | Redirect guest ke login, dashboard mahasiswa (skor komposit, tier, ringkasan verifikasi), dashboard admin (antrean pending). |
| `ProfileTest.php` | Tampil & update profil, verifikasi email, hapus akun, update `prodi_id`/`angkatan`/`tampil_publik`, proteksi `role` tidak bisa diubah via profil, indikator status visibilitas leaderboard. |
| `ExampleTest.php` | Halaman utama `/` mengembalikan `200 OK`. |
