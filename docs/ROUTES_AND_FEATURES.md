# Referensi Route, Fitur & Validasi — GPA Rank

Dokumen ini menjadi referensi teknis lengkap untuk seluruh endpoint, parameter query, aturan validasi Form Request, perilaku bisnis, flag validasi otomatis, dan format ekspor pada **GPA Rank**.

---

## 1. Daftar Lengkap Route Aplikasi

### A. Route Publik & Profil (`routes/web.php`, `routes/academic.php`)

| Method | URI | Route Name | Middleware / Policy | Controller@Method | Deskripsi |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/` | — | Publik | Closure (`welcome.blade.php`) | Landing page GPA Rank + pratinjau live top-5 leaderboard per prodi. |
| `GET` | `/leaderboard` | `leaderboard.index` | Publik | `LeaderboardController@index` | Leaderboard publik lintas cakupan (Prodi / Fakultas / Universitas). |
| `GET` | `/leaderboard/share/{user}` | `leaderboard.share` | Publik (`404` jika non-mahasiswa / privat / tanpa prodi) | `LeaderboardController@share` | Kartu share peringkat publik + tombol ekspor PNG (IG Story 9:16 & IG Feed 4:5). |
| `GET` | `/profile` | `profile.edit` | `auth` | `ProfileController@edit` | Form edit profil, pilihan prodi terkelompok, angkatan, dan toggle `tampil_publik`. |
| `PATCH` | `/profile` | `profile.update` | `auth` | `ProfileController@update` | Simpan perubahan profil (`ProfileUpdateRequest`). |
| `DELETE` | `/profile` | `profile.destroy` | `auth` | `ProfileController@destroy` | Hapus akun pengguna setelah verifikasi password. |

### B. Route Autentikasi (`routes/auth.php` — Laravel Breeze)

| Method | URI | Route Name | Keterangan |
| --- | --- | --- | --- |
| `GET` / `POST` | `/register` | `register` | Registrasi akun mahasiswa baru (`prodi_id` & `angkatan` opsional, `role` dikunci `mahasiswa`, `tampil_publik = true`). |
| `GET` / `POST` | `/login` | `login` | Masuk ke aplikasi. |
| `POST` | `/logout` | `logout` | Keluar dari sesi. |
| `GET` / `POST` | `/forgot-password` | `password.request`, `password.email` | Permintaan tautan reset kata sandi. |
| `GET` / `POST` | `/reset-password/{token}` | `password.reset`, `password.store` | Pembaruan kata sandi lewat token. |
| `GET` / `POST` | `/verify-email` | `verification.notice`, `verification.verify`, `verification.send` | Verifikasi alamat email. |
| `GET` / `POST` | `/confirm-password` | `password.confirm` | Konfirmasi ulang kata sandi. |
| `PUT` | `/password` | `password.update` | Ubah kata sandi dari halaman profil. |

### C. Route Akademik Mahasiswa (`routes/academic.php`)

| Method | URI | Route Name | Middleware / Policy | Controller@Method | Deskripsi |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/semesters/transcript` | `semesters.transcript` | `auth`, `role:mahasiswa` | `SemesterController@transcript` | Ringkasan transkrip resmi (hanya semester `approved`), IPK kumulatif, total SKS, dan skor komposit. |
| `GET` | `/semesters` | `semesters.index` | `auth`, `role:mahasiswa` | `SemesterController@index` | Daftar semester mahasiswa beserta IPS, total SKS, status, dan ringkasan progres 8 semester. |
| `GET` | `/semesters/create` | `semesters.create` | `auth`, `role:mahasiswa` | `SemesterController@create` | Form tambah semester baru. |
| `POST` | `/semesters` | `semesters.store` | `auth`, `role:mahasiswa` | `SemesterController@store` | Simpan semester baru (status awal `draft`). |
| `GET` | `/semesters/{semester}` | `semesters.show` | `auth`, `role:mahasiswa`, `SemesterPolicy::view` | `SemesterController@show` | Detail semester: tabel MK, IPS otomatis, distribusi nilai, checklist kesiapan verifikasi, pratinjau KHS. |
| `GET` | `/semesters/{semester}/edit` | `semesters.edit` | `auth`, `role:mahasiswa`, `SemesterPolicy::update` | `SemesterController@edit` | Edit nomor semester (hanya saat `draft`/`rejected`). |
| `PUT/PATCH` | `/semesters/{semester}` | `semesters.update` | `auth`, `role:mahasiswa`, `SemesterPolicy::update` | `SemesterController@update` | Simpan perubahan nomor semester. |
| `DELETE` | `/semesters/{semester}` | `semesters.destroy` | `auth`, `role:mahasiswa`, `SemesterPolicy::delete` | `SemesterController@destroy` | Hapus semester beserta file KHS di storage private. |
| `POST` | `/semesters/{semester}/khs` | `semesters.khs.upload` | `auth`, `role:mahasiswa`, `SemesterPolicy::update` | `SemesterController@uploadKhs` | Upload / ganti dokumen KHS ke storage private. |
| `GET` | `/semesters/{semester}/khs` | `semesters.khs.download` | `auth`, `SemesterPolicy::view` | `SemesterController@downloadKhs` | Unduh KHS (`?inline=1` untuk pratinjau inline di browser). |
| `POST` | `/semesters/{semester}/submit` | `semesters.submit` | `auth`, `role:mahasiswa`, `SemesterPolicy::submit` | `SemesterController@submit` | Ajukan verifikasi ke admin (wajib ≥ 1 MK dan KHS terunggah; reset `catatan_verifikator`). |
| `POST` | `/semesters/{semester}/grades` | `semesters.grades.store` | `auth`, `role:mahasiswa`, `SemesterPolicy::update` | `CourseGradeController@store` | Tambah 1 mata kuliah pada semester. |
| `POST` | `/semesters/{semester}/grades/bulk` | `semesters.grades.bulk` | `auth`, `role:mahasiswa`, `SemesterPolicy::update` | `CourseGradeController@storeBulk` | Tambah 1–20 mata kuliah sekaligus dalam satu transaksi DB. |
| `PUT/PATCH` | `/semesters/{semester}/grades/{courseGrade}` | `semesters.grades.update` | `auth`, `role:mahasiswa`, `SemesterPolicy::update` | `CourseGradeController@update` | Ubah mata kuliah (`404` jika tidak cocok dengan `{semester}`). |
| `DELETE` | `/semesters/{semester}/grades/{courseGrade}` | `semesters.grades.destroy` | `auth`, `role:mahasiswa`, `SemesterPolicy::update` | `CourseGradeController@destroy` | Hapus mata kuliah (`404` jika tidak cocok dengan `{semester}`). |

### D. Route Dashboard, Kontribusi & Panel Admin (`routes/contributions.php`)

| Method | URI | Route Name | Middleware / Policy | Controller@Method | Deskripsi |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/dashboard` | `dashboard` | `auth`, `verified` | `DashboardController@index` | Dashboard Mahasiswa (skor, tren, posisi prodi, rekomendasi, simulator what-if, kartu share) atau Dashboard Admin (antrean pending & distribusi tier). |
| `RESOURCE` | `/contributions` | `contributions.*` | `auth`, `role:mahasiswa` + `ContributionPolicy` | `ContributionController` | CRUD kontribusi prestasi (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`). |
| `GET` | `/contributions/{contribution}/bukti` | `contributions.bukti.download` | `auth`, `ContributionPolicy::view` | `ContributionController@downloadBukti` | Unduh bukti kontribusi (`?inline=1` untuk pratinjau inline). |
| `GET` | `/admin/verifikasi` | `admin.verifikasi.index` | `auth`, `role:admin` | `VerifikasiController@index` | Panel antrean verifikasi semester & kontribusi lengkap dengan flag validasi otomatis & filter. |
| `GET` | `/admin/verifikasi/export` | `admin.verifikasi.export` | `auth`, `role:admin` | `VerifikasiController@exportRekap` | Ekspor rekap peringkat & skor mahasiswa dalam format CSV. |
| `POST` | `/admin/verifikasi/bulk-approve` | `admin.verifikasi.bulk-approve` | `auth`, `role:admin` | `VerifikasiController@bulkApproveClean` | Setujui massal seluruh pengajuan `pending` yang **tidak memiliki flag anomali** (terisolasi per kampus untuk Admin Kampus). |
| `PATCH` | `/admin/verifikasi/semesters/{semester}` | `admin.verifikasi.semester` | `auth`, `role:admin` + `canManageUniversity` | `VerifikasiController@verifikasiSemester` | Keputusan `approved` atau `rejected` untuk semester. |
| `PATCH` | `/admin/verifikasi/contributions/{contribution}` | `admin.verifikasi.contribution` | `auth`, `role:admin` + `canManageUniversity` | `VerifikasiController@verifikasiContribution` | Keputusan `approved` atau `rejected` untuk kontribusi. |
| `RESOURCE` | `/admin/universities` (tanpa `show`) | `admin.universities.*` | `auth`, `role:admin` + **Super Admin only** | `UniversityController` | CRUD master universitas (hanya Super Admin). |
| `RESOURCE` | `/admin/faculties` (tanpa `show`) | `admin.faculties.*` | `auth`, `role:admin` + `canManageUniversity` | `FacultyController` | CRUD master fakultas (terisolasi per universitas untuk Admin Kampus). |
| `RESOURCE` | `/admin/prodis` (tanpa `show`) | `admin.prodis.*` | `auth`, `role:admin` + `canManageUniversity` | `ProdiController` | CRUD master prodi + analitik jumlah mahasiswa, skor rata-rata, dan jumlah tier Gold/Diamond. |

---

## 2. Parameter Query & Filter

### Leaderboard (`GET /leaderboard`)
| Query Param | Nilai Valid | Fungsi |
| --- | --- | --- |
| `scope` | `prodi` (default), `fakultas`, `universitas` | Menentukan cakupan pemeringkatan. |
| `university_id` | ID universitas | Memilih universitas target. |
| `faculty_id` | ID fakultas | Memilih fakultas target. |
| `prodi_id` | ID prodi | Memilih prodi target (otomatis menyelaraskan fakultas & universitas). |
| `q` | Teks pencarian | Cari nama mahasiswa. |
| `angkatan` | Tahun (mis. `2023`) | Filter berdasarkan angkatan. |
| `tier` | `Diamond`, `Gold`, `Silver`, `Bronze` | Filter berdasarkan tier skor. |
| `sort` | `total` (default), `akademik`, `progres`, `konsistensi`, `kontribusi` | Mengurutkan papan peringkat berdasarkan komponen tertentu. |

### Kontribusi Mahasiswa (`GET /contributions`)
| Query Param | Nilai Valid | Fungsi |
| --- | --- | --- |
| `q` | Teks pencarian | Pencarian judul kontribusi (case-insensitive). |
| `status` | `pending`, `approved`, `rejected` | Filter status verifikasi. |
| `kategori` | `lomba`, `sertifikasi`, `organisasi`, `publikasi` | Filter kategori prestasi. |
| `tingkat` | `kampus`, `nasional`, `internasional` | Filter tingkat prestasi. |

### Panel Verifikasi Admin (`GET /admin/verifikasi`) & Export CSV (`GET /admin/verifikasi/export`)
| Query Param | Nilai Valid | Fungsi |
| --- | --- | --- |
| `status` | `pending` (default), `approved`, `rejected` | Tab antrean/riwayat verifikasi (khusus `index`). |
| `q` | Teks pencarian | Cari nama/email mahasiswa atau judul kontribusi (khusus `index`). |
| `university_id` | ID universitas | Filter universitas (Super Admin; dikunci otomatis untuk Admin Kampus). |
| `faculty_id` | ID fakultas | Filter fakultas. |
| `prodi_id` | ID prodi | Filter program studi. |
| `flagged` | `1` / `true` | Tampilkan hanya pengajuan yang memiliki flag anomali (khusus `index`). |

---

## 3. Aturan Validasi Input (Form Requests)

| Modul | Form Request / Controller | Field & Aturan Validasi |
| --- | --- | --- |
| **Semester** | `SemesterRequest` | `semester_ke`: `required\|integer\|min:1\|max:14`, unik per `user_id`. |
| **Upload KHS** | `SemesterController@uploadKhs` | `khs`: `required\|file\|mimes:pdf,jpg,jpeg,png\|max:2048` (maks 2 MB). |
| **Nilai Satuan** | `CourseGradeRequest` | `nama_mk`: `required\|string\|max:120`; `sks`: `required\|integer\|min:1\|max:6`; `nilai`: `required\|in:A,AB,B,BC,C,D,E`. |
| **Nilai Bulk** | `CourseGradeController@storeBulk` | `grades`: `required\|array\|min:1\|max:20`; tiap item mengikuti aturan `nama_mk`, `sks`, `nilai` di atas. |
| **Kontribusi** | `ContributionRequest` | `judul`: `required\|string\|max:150`; `kategori`: `in:lomba,sertifikasi,organisasi,publikasi`; `tingkat`: `in:kampus,nasional,internasional`; `bukti`: `required` saat create (`nullable` saat update), `file\|mimes:pdf,jpg,jpeg,png\|max:2048`. |
| **Verifikasi** | `VerifikasiRequest` | `status`: `required\|in:approved,rejected`; `catatan_verifikator`: `nullable\|string\|max:1000\|required_if:status,rejected`. |
| **Universitas** | `UniversityRequest` | `nama`: `required\|string\|max:150\|unique:universities,nama`; `singkatan`: `nullable\|string\|max:30`. Hanya `isSuperAdmin()`. |
| **Fakultas** | `FacultyRequest` | `university_id`: `required\|integer\|exists:universities,id`; `nama`: `required\|string\|max:150`, unik per `university_id`. |
| **Prodi** | `ProdiRequest` | `faculty_id`: `nullable\|integer\|exists:faculties,id`; `nama`: `required\|string\|max:100`, unik per `faculty_id`. |
| **Profil** | `ProfileUpdateRequest` | `name`: `required\|string\|max:255`; `email`: `required\|lowercase\|email\|max:255\|unique`; `prodi_id`: `nullable\|exists:prodis,id`; `angkatan`: `nullable\|integer\|min:2000\|max:2100`; `tampil_publik`: `sometimes\|boolean`. |

---

## 4. Detail Flag Validasi Otomatis (Panel Verifikasi)

Flag bersifat **non-blocking** (peringatan visual bagi verifikator), namun pengajuan yang memiliki flag **otomatis dilewati** oleh aksi `Bulk Approve Clean`.

| Target | Kondisi Pemicu | Severity | Pesan Flag |
| --- | --- | --- | --- |
| **Semester** | `khs_path` kosong atau file tidak ditemukan di disk `local` | `danger` | `KHS belum diunggah` |
| **Semester** | Jumlah mata kuliah (`courseGrades`) = `0` | `danger` | `Belum ada mata kuliah` |
| **Semester** | Total SKS `< 1` atau `> 24` | `warning` | `Total SKS tidak wajar ({totalSks} SKS)` |
| **Semester** | Selisih absolut `\|IPS - IPS semester sebelumnya\| > 1.50` | `warning` | `Lonjakan IPS ekstrem (Δ {diff} dari Sem {prev})` |
| **Kontribusi** | `bukti_path` kosong atau file tidak ditemukan di disk `local` | `danger` | `File bukti tidak ditemukan` |

---

## 5. Detail Fitur Khusus

### A. Ekspor CSV Rekap Admin (`GET /admin/verifikasi/export`)
Menghasilkan file `rekap-gpa-rank-YYYYMMDD-HHMMSS.csv` (diurutkan berdasarkan `Skor Total` descending) dengan 16 kolom:
`Peringkat`, `Nama`, `Email`, `Universitas`, `Fakultas`, `Prodi`, `Angkatan`, `Publik`, `Semester Approved`, `Kontribusi Approved`, `Akademik`, `Progres`, `Konsistensi`, `Kontribusi`, `Skor Total`, `Tier`.

### B. Kartu Share Rank & Ekspor PNG (`GET /leaderboard/share/{user}`)
- Menampilkan peringkat `#N dari total (Top X%)` di prodi mahasiswa, logo/emblem universitas (`public/images/universities/{slug}.svg` atau monogram SVG otomatis dari `University::generateFallbackSvg()`), IPK approved, jumlah semester approved, skor komposit, tier badge, dan rincian 4 komponen.
- Mendukung penyalinan tautan share, teks ringkas siap tempel, serta render & unduh gambar PNG langsung di sisi klien untuk format **Instagram Story (9:16)** dan **Instagram Feed (4:5)**.

### C. Fitur Pintar di Dashboard Mahasiswa (`GET /dashboard`)
- **Kurva Tren Interaktif (`<x-trend-chart>`):** dua mode grafik (*Tren IPS Semester Approved* dengan garis target Cum Laude `3.50`, dan *Kurva Skor Komposit* dengan target Diamond `85.00`).
- **Posisi & Perbandingan Prodi:** menampilkan peringkat mahasiswa di prodi, persentil, selisih poin ke peringkat tepat di atasnya, serta perbandingan tiap komponen terhadap rata-rata prodi.
- **What-If Score Simulator:** menggunakan data `simulatorSeed` (total SKS, total bobot, daftar IPS, poin kontribusi) agar mahasiswa dapat menyimulasikan dampak rencana nilai semester berikutnya atau kontribusi baru terhadap skor akhir & tier.
- **Rekomendasi Aksi Otomatis:** menampilkan hingga 4 saran prioritas berdasarkan profil, semester draft, peluang progres, konsistensi, kontribusi tersisa, dan jarak poin menuju tier berikutnya.
