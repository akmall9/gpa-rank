# Jobdesk UI/UX — Design System, Layout & Komponen Blade (`gpa-rank`)

- **Pemilik:** Ahsanu Amal (`L200240101`)
- **Branch:** `feature/ui-ux`
- **Status:** Terintegrasi di `main` (termasuk design system, komponen reusable, layout publik, halaman auth, favicon/manifest, dan emblem universitas bawaan)
- **Dokumen Kontrak Global:** Baca [../../AGENTS.md](../../AGENTS.md) terlebih dahulu.

---

## 1. Prasyarat Sebelum Mulai

```bash
git checkout -b feature/ui-ux   # jika branch belum ada
git fetch origin
git merge origin/main
```

Jika branch `feature/ui-ux` sudah ada, cukup jalankan `git checkout feature/ui-ux && git fetch origin && git merge origin/main`.

---

## 2. Fokus & Tujuan

Membangun tampilan aplikasi **GPA Rank** yang rapi, konsisten, responsif (mobile & desktop), dan memotivasi mahasiswa lewat visualisasi skor komposit serta tier — **tanpa mengganggu kontrak backend** yang dikerjakan Gandhi dan Daffa.

---

## 3. Batas Kepemilikan File

### Boleh Dibuat / Diubah
- `tailwind.config.js` (token warna/font/theme tambahan — jangan hapus konfigurasi bawaan Breeze)
- `resources/css/app.css`
- `resources/js/app.js` *(hanya interaksi UI ringan, tanpa mengubah logika bisnis)*
- `resources/views/welcome.blade.php` (landing page GPA Rank)
- `resources/views/layouts/*` (`app.blade.php`, `guest.blade.php`, `navigation.blade.php`, serta layout publik baru mis. `public.blade.php` untuk leaderboard tamu)
- `resources/views/components/*`:
  - **Komponen baru** reusable (direkomendasikan):
    - `tier-badge.blade.php` (`Bronze`, `Silver`, `Gold`, `Diamond`)
    - `status-badge.blade.php` (`draft`, `pending`, `approved`, `rejected`)
    - `score-card.blade.php` (kartu skor total + progress bar 4 komponen)
    - `alert.blade.php` (flash message `success`/`error`/`warning`)
    - `empty-state.blade.php` (tampilan saat daftar data masih kosong)
    - `flag-badge.blade.php` (penanda validasi otomatis di panel admin)
    - `trend-chart.blade.php` & `apex-mascot.blade.php` (grafik tren IPS & ilustrasi maskot GPA Rank)
    - `public-layout.blade.php` (komponen wrapper layout publik untuk tamu & pengguna login)
  - Komponen bawaan Breeze boleh diperindah styling-nya **tanpa mengubah nama prop/slot/atribut HTML** yang sudah ada.
- `resources/views/auth/*` (memperindah login, register, forgot password, dll. dalam Bahasa Indonesia)
- Penyempurnaan visual view modul (`dashboard.blade.php`, `leaderboard/*`, `admin/prodis/*`, `admin/verifikasi/*`, `semesters/*`, `contributions/*`, `profile/*`) **setelah** PR backend modul terkait di-merge ke `main`.

### Dilarang Diubah
- Semua file PHP backend: `app/Http/Controllers/*`, `app/Http/Requests/*`, `app/Http/Middleware/*`, `app/Models/*`, `app/Policies/*`, `app/Services/*`
- `routes/*`, `database/*`, `tests/*` (kecuali test UI/tampilan ringan yang tidak mengubah kontrak backend)

### Aturan Wajib Saat Memoles Blade View
1. **Pertahankan kontrak navigasi:** jangan menghapus guard `@if (Route::has(...))` dan cek role (`ROLE_MAHASISWA` / `ROLE_ADMIN`) di `resources/views/layouts/navigation.blade.php`.
2. **Jangan merusak form:** saat merapikan `auth/*` atau view modul, **pertahankan** `action`, `method`, `@method(...)`, `@csrf`, atribut `name="..."`, `id="..."`, `value="old(...)"`, dan komponen error agar controller & PHPUnit test tetap lulus.
3. **Aman untuk guest:** di layout publik (mis. `layouts/public.blade.php`), **jangan** memanggil `Auth::user()->...` tanpa guard `@auth`.

---

## 4. Spesifikasi Deliverables Utama

### A. Design System & Token Visual
- Tema warna konsisten untuk GPA Rank (mis. palet utama kampus/akademik + aksen jelas untuk 4 tier):
  - **Bronze** (hangat/perunggu)
  - **Silver** (netral/perak)
  - **Gold** (emas/amber)
  - **Diamond** (biru cyan/indigo berkilau)
- Warna status verifikasi konsisten:
  - `draft` (abu-abu), `pending` (kuning/amber), `approved` (hijau), `rejected` (merah)
- Pastikan kontras teks terbaca jelas dan responsif di layar HP (`sm:`) maupun desktop (`lg:`).

### B. Komponen Blade Reusable (`resources/views/components/`)
Dokumentasikan contoh pemakaian singkat (komentar `@props` di bagian atas file) agar agent anggota backend mudah memakainya:
- `<x-tier-badge :tier="$score['tier']" />`
- `<x-status-badge :status="$semester->status" />`
- `<x-alert />` (menampilkan `session('status')` / `session('success')` / `session('error')`)
- `<x-score-card :score="$score" />` (total skor `0–100`, tier badge, bar `Akademik 40%`, `Progres 25%`, `Konsistensi 15%`, `Kontribusi 20%`)
- `<x-empty-state title="..." description="..." />`
- `<x-flag-badge :label="$flag" />`

### C. Landing Page & Halaman Auth
- Ganti template default Laravel di `resources/views/welcome.blade.php` dengan halaman utama **GPA Rank** yang menjelaskan:
  - Konsep skor komposit (40% Akademik, 25% Progres, 15% Konsistensi, 20% Kontribusi)
  - Sistem tier (`Bronze` → `Diamond`) & keadilan peringkat per prodi
  - Tombol CTA jelas: **Lihat Leaderboard** (dengan guard `@if (Route::has('leaderboard.index'))`), **Masuk**, dan **Daftar** (atau **Dashboard** saat `@auth`).
- Rapikan halaman auth (`login`, `register`, `forgot-password`, `reset-password`, `verify-email`, `confirm-password`) agar selaras dengan identitas visual GPA Rank dan berbahasa Indonesia.

### D. Layout Publik & Navigasi
- Sediakan `resources/views/layouts/public.blade.php` (bisa dipakai halaman Leaderboard publik tanpa error `Auth::user()` saat belum login; menampilkan navigasi penuh bila `@auth` dan tombol Login/Daftar bila `@guest`).
- Perbaiki tampilan `resources/views/layouts/navigation.blade.php` (mobile menu, indikator role badge kecil, penanda menu aktif).

---

## 5. Verifikasi Sebelum Pull Request

```bash
npm run build
php artisan test
```

*(Jika PHP/Node belum ada di host, jalankan lewat Docker: `docker compose exec app npm run build` dan `make test`.)*

### Checklist Pull Request
- [x] Branch sudah di-merge dengan `origin/main` terbaru.
- [x] Tidak ada perubahan pada file backend (`app/`, `routes/`, `database/`).
- [x] `navigation.blade.php` tetap memakai `@if (Route::has(...))` dan cek role.
- [x] Form auth (`login`, `register`, dll.) tetap mempertahankan `name`, `action`, `@csrf`, dan lolos `tests/Feature/Auth/*`.
- [x] `npm run build` sukses tanpa error dan tampilan rapi di ukuran layar HP maupun desktop.
