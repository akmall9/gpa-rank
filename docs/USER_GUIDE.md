# Panduan Pengguna — GPA Rank

Panduan operasional lengkap langkah demi langkah untuk setiap peran pengguna di aplikasi **GPA Rank**: **Tamu (Guest)**, **Mahasiswa**, **Admin Kampus**, dan **Super Admin**.

---

## 1. Akun Demo Seed Bawaan

Jika aplikasi dijalankan dengan data seed bawaan (`php artisan migrate --seed` atau otomatis saat `docker compose up --build`), Anda dapat langsung mencoba seluruh alur dengan akun berikut (**password semua akun: `password`**):

| Peran | Email | Profil & Data Awal |
| --- | --- | --- |
| **Super Admin** | `admin@test.com` | Mengelola semua universitas (UMS, UGM, UNS), fakultas, prodi, dan seluruh antrean verifikasi. |
| **Mahasiswa 1** | `mhs1@test.com` | Teknik Informatika (UMS) — Sem 1 `approved`, Sem 2 `approved`, 2 kontribusi `approved`. |
| **Mahasiswa 2** | `mhs2@test.com` | Sistem Informasi (UMS) — Sem 1 `approved`, Sem 2 `approved`, 1 kontribusi `approved`, 1 `pending`. |
| **Mahasiswa 3** | `mhs3@test.com` | Manajemen (UMS) — Sem 1 `approved`, Sem 2 `pending`, 1 kontribusi `approved`, 1 `pending`. |
| **Mahasiswa 4** | `mhs4@test.com` | Teknik Informatika (UMS) — Sem 1 `approved`, Sem 2 `draft`, 1 kontribusi `approved`. |
| **Mahasiswa 5** | `mhs5@test.com` | Sistem Informasi (UMS) — Sem 1 `approved`, Sem 2 `rejected` (ada catatan verifikator), 1 kontribusi `rejected`. |

---

## 2. Alur Penggunaan — Tamu (Guest)

Tamu dapat mengakses aplikasi tanpa login:
1. **Landing Page (`/`):** melihat penjelasan sistem skor komposit (40% Akademik, 25% Progres, 15% Konsistensi, 20% Kontribusi), sistem tier, dan pratinjau live top-5 leaderboard per prodi.
2. **Leaderboard Publik (`/leaderboard`):**
   - Pilih cakupan pemeringkatan: **Prodi**, **Fakultas**, atau **Universitas**.
   - Pilih Universitas, Fakultas, atau Prodi yang ingin dilihat.
   - Gunakan pencarian nama (`q`), filter **Angkatan**, filter **Tier**, dan sortir berdasarkan **Skor Total**, **Akademik**, **Progres**, **Konsistensi**, atau **Kontribusi**.
   - Lihat podium top 3, statistik prodi, dan perbandingan performa antar prodi.
3. **Kartu Share Peringkat (`/leaderboard/share/{user}`):**
   - Klik tautan kartu share milik mahasiswa publik untuk melihat ringkasan peringkat, IPK, skor komposit, tier, dan emblem universitas.
   - Unduh kartu peringkat sebagai gambar PNG untuk **IG Story (9:16)** atau **IG Feed (4:5)**, atau salin tautan.

---

## 3. Alur Penggunaan — Mahasiswa

### A. Registrasi & Pengaturan Profil
1. Daftar di `/register` (bisa langsung memilih **Program Studi** terkelompok per universitas & fakultas serta **Angkatan**, atau melengkapinya nanti di `/profile`).
2. Di halaman **Profil (`/profile`)**:
   - Lengkapi **Program Studi** dan **Angkatan** agar peringkat tampil di leaderboard.
   - Atur toggle **Tampil di Leaderboard Publik (`tampil_publik`)**:
     - **Aktif (Publik):** nama & skor tampil di `/leaderboard` dan kartu share dapat dibuka publik.
     - **Nonaktif (Privat):** tersembunyi dari leaderboard publik & kartu share mengembalikan `404`, namun skor & dashboard pribadi tetap berjalan penuh.

### B. Mengelola Semester, Nilai Mata Kuliah & KHS
1. Buka menu **Semester (`/semesters`)** → klik **Tambah Semester** (`/semesters/create`) dan masukkan nomor semester (`1`–`14`, unik per mahasiswa). Semester baru selalu berstatus **`draft`**.
2. Di halaman detail semester (`/semesters/{semester}`):
   - **Input Nilai Mata Kuliah:** tambahkan mata kuliah satu per satu atau sekaligus hingga 20 mata kuliah (*bulk input*) dengan nama MK, SKS (`1`–`6`), dan huruf mutu (`A`, `AB`, `B`, `BC`, `C`, `D`, `E`). IPS dihitung otomatis oleh sistem.
   - **Upload KHS:** unggah bukti KHS berformat `PDF`, `JPG`, `JPEG`, atau `PNG` (maks. `2 MB`). File tersimpan aman di storage private dan dapat dipratinjau inline atau diunduh kembali.
   - **Checklist Kesiapan Verifikasi:** pastikan ketiga indikator siap (minimal 1 mata kuliah, total SKS normal `1–24`, dan KHS sudah diunggah).
   - **Ajukan Verifikasi:** klik tombol **Ajukan Verifikasi**. Status berubah menjadi **`pending`** dan data terkunci sementara hingga admin memproses.
3. **Jika Ditolak (`rejected`):**
   - Baca **catatan verifikator** yang ditampilkan di halaman detail semester maupun Dashboard.
   - Perbaiki nilai mata kuliah dan/atau unggah ulang KHS, lalu klik **Ajukan Verifikasi** kembali (catatan lama otomatis direset dan status kembali ke `pending`).
4. **Melihat Transkrip (`/semesters/transcript`):**
   - Menampilkan seluruh daftar mata kuliah dari semester berstatus **`approved`**, IPK kumulatif, total SKS, serta ringkasan skor komposit.

### C. Mengelola Kontribusi & Prestasi
1. Buka menu **Kontribusi (`/contributions`)** → klik **Tambah Kontribusi** (`/contributions/create`).
2. Isi **Judul** (maks. 150 karakter), pilih **Kategori** (`lomba`, `sertifikasi`, `organisasi`, `publikasi`), pilih **Tingkat** (`kampus` = 10 poin, `nasional` = 25 poin, `internasional` = 50 poin), dan unggah **File Bukti** (`PDF/JPG/JPEG/PNG`, maks. `2 MB`).
3. Kontribusi baru otomatis berstatus **`pending`**. Gunakan filter pencarian, status, kategori, dan tingkat pada daftar kontribusi untuk memantau poin disetujui maupun potensi poin pending.
4. Kontribusi yang **`pending`** atau **`rejected`** dapat diedit atau dihapus. Mengedit kontribusi **`rejected`** otomatis mengembalikan status ke **`pending`** dan menghapus catatan penolakan lama. Setelah **`approved`**, data terkunci dan poin otomatis masuk ke komponen Kontribusi (maksimal `100` poin).

### D. Memanfaatkan Dashboard Mahasiswa (`/dashboard`)
- Pantau **Skor Komposit**, **Tier Badge**, dan **progres menuju tier berikutnya**.
- Lihat **Grafik Tren IPS** dan **Kurva Skor Komposit** antarsemester terverifikasi.
- Cek **Posisi di Prodi** beserta perbandingan tiap komponen terhadap rata-rata prodi.
- Gunakan **Simulator What-If** untuk memprediksi dampak nilai semester berikutnya atau tambahan kontribusi terhadap skor total & tier.
- Ikuti **Rekomendasi Aksi** yang dipersonalisasi dan bagikan **Kartu Rank** langsung dari dashboard.

---

## 4. Alur Penggunaan — Admin Kampus

Admin Kampus (`role = admin`, `university_id` terisi) bekerja sepenuhnya terisolasi di dalam universitas miliknya:
1. **Dashboard Admin (`/dashboard`):** memantau jumlah antrean semester & kontribusi `pending`, total mahasiswa, total prodi, distribusi tier mahasiswa di kampusnya, serta 5 pengajuan terbaru.
2. **Panel Verifikasi (`/admin/verifikasi`):**
   - Filter berdasarkan tab status (`pending`, `approved`, `rejected`), pencarian nama/email/judul, fakultas, prodi, atau centang **Hanya yang memiliki flag**.
   - Periksa **Flag Validasi Otomatis** sebelum mengambil keputusan:
     - `KHS belum diunggah` / `File bukti tidak ditemukan` (`danger`)
     - `Belum ada mata kuliah` (`danger`)
     - `Total SKS tidak wajar` (`warning`)
     - `Lonjakan IPS ekstrem (> 1.50)` (`warning`)
   - Buka/unduh dokumen KHS atau bukti untuk mencocokkan data.
   - Pilih **Approve** (catatan opsional) atau **Reject** (**wajib** mengisi catatan verifikator agar mahasiswa tahu apa yang harus diperbaiki).
   - **Bulk Approve Clean:** menyetujui massal seluruh pengajuan `pending` di kampusnya yang **bersih dari seluruh flag anomali**.
   - **Export CSV (`/admin/verifikasi/export`):** mengunduh rekap peringkat dan komponen skor seluruh mahasiswa di kampusnya (bisa difilter per fakultas/prodi).
3. **Master Fakultas (`/admin/faculties`) & Master Prodi (`/admin/prodis`):**
   - Tambah, edit, dan hapus fakultas serta program studi di universitasnya.
   - Pada halaman daftar prodi, pantau analitik tiap prodi (jumlah mahasiswa, jumlah profil publik, rata-rata skor, dan jumlah mahasiswa tier Gold/Diamond).

---

## 5. Alur Penggunaan — Super Admin

Super Admin (`role = admin`, `university_id = null`, mis. `admin@test.com`) memiliki seluruh kapabilitas Admin Kampus secara **lintas universitas**, ditambah:
1. **Master Universitas (`/admin/universities`):**
   - Tambah, edit, dan hapus universitas (nama & singkatan).
   - Universitas dengan singkatan yang memiliki file emblem di `public/images/universities/{slug}.svg` (bawaan: `ums.svg`, `ugm.svg`, `uns.svg`) akan menampilkan emblem tersebut; universitas baru otomatis menampilkan emblem monogram SVG yang di-generate oleh `University::generateFallbackSvg()`.
2. **Pengelolaan & Verifikasi Lintas Kampus:**
   - Dapat memfilter dan memverifikasi pengajuan, mengekspor CSV, serta mengelola fakultas dan prodi untuk seluruh universitas.
