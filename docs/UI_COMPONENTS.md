# Design System & Komponen UI Blade — GPA Rank

Dokumen ini mendokumentasikan sistem desain visual (*Cyber-Academic Dark Theme*), token Tailwind CSS, layout, dan seluruh komponen Blade reusable yang tersedia di `resources/views/`.

---

## 1. Token Visual & Tema (`tailwind.config.js` & `resources/css/app.css`)

### Tipografi
- Font utama: **`Plus Jakarta Sans`** (fallback: `Figtree`, `sans-serif`).

### Palet Warna Kustom
| Token Tailwind | Hex | Kegunaan |
| --- | --- | --- |
| `obsidian` / `obsidian-400` | `#060606` | Latar belakang utama halaman (*deep dark canvas*) |
| `obsidian-300` | `#0B0C0B` | Latar belakang panel / section sekunder |
| `obsidian-200` | `#111211` | Permukaan kartu (*card surface*) |
| `obsidian-100` | `#171917` | Input, hover state, elemen elevasi |
| `obsidian-50` | `#1D201D` | Border halus / permukaan tinggi |
| `electric` | `#9EFF4D` | Aksen neon lime utama (CTA, status approved, sorotan aktif) |
| `electric-soft` | `#B8FF78` | Sorotan hover / highlight teks |
| `electric-deep` | `#6FE022` | Aksen gradien & kontras gelap |

### Glow Shadows
- `shadow-lime-sm`: `0 0 18px rgba(158, 255, 77, 0.32)`
- `shadow-lime-md`: `0 0 36px rgba(158, 255, 77, 0.34)`
- `shadow-lime-lg`: `0 0 52px rgba(158, 255, 77, 0.45)`

### Warna Semantik Tier & Status
- **Tier:**
  - `Diamond` → Teal/Cyan (`text-teal-200`, `bg-teal-300/15`, ikon `◆`)
  - `Gold` → Yellow/Gold (`text-yellow-300`, `bg-yellow-400/15`, ikon `★`)
  - `Silver` → Slate (`text-slate-200`, `bg-slate-300/15`, ikon `●`)
  - `Bronze` → Amber (`text-amber-400`, `bg-amber-500/15`, ikon `▲`)
- **Status Verifikasi:**
  - `approved` → Electric Lime (`#9EFF4D`)
  - `pending` → Yellow (`yellow-300`)
  - `rejected` → Rose (`rose-300`)
  - `draft` → Zinc/Neutral (`zinc-300`)

---

## 2. Layout Blade (`resources/views/layouts/`)

| File | Komponen / Cara Pakai | Tujuan |
| --- | --- | --- |
| `layouts/app.blade.php` | `<x-app-layout>` | Layout utama pengguna terautentikasi (navigasi penuh + header + konten). |
| `layouts/public.blade.php` | `<x-public-layout title="...">` | Layout aman untuk halaman publik (`/leaderboard`, `/leaderboard/share/{user}`): menampilkan navigasi lengkap saat `@auth` dan tombol Masuk/Daftar saat `@guest`. |
| `layouts/guest.blade.php` | `<x-guest-layout>` | Layout terpusat untuk halaman autentikasi (`login`, `register`, `forgot-password`, `reset-password`, `verify-email`, `confirm-password`). |
| `layouts/navigation.blade.php` | Di-include oleh `app` & `public` | Navbar responsif (desktop + mobile) dengan guard `@if (Route::has(...))`, badge peran, dan pemisahan menu Mahasiswa vs Admin/Super Admin. |

---

## 3. Daftar Komponen Blade Reusable (`resources/views/components/`)

### `<x-tier-badge>`
Menampilkan badge tingkat pencapaian (`Bronze`, `Silver`, `Gold`, `Diamond`).
- **Props:** `tier` (default `'Bronze'`), `size` (`'sm' | 'md' | 'lg'`, default `'md'`).
- **Contoh:**
  ```blade
  <x-tier-badge :tier="$score['tier']" />
  <x-tier-badge tier="Diamond" size="lg" />
  ```

### `<x-status-badge>`
Menampilkan pill status verifikasi untuk semester atau kontribusi.
- **Props:** `status` (`'draft' | 'pending' | 'approved' | 'rejected'`, default `'draft'`).
- **Contoh:**
  ```blade
  <x-status-badge :status="$semester->status" />
  <x-status-badge :status="$contribution->status" />
  ```

### `<x-score-card>`
Kartu ringkasan skor komposit dengan cincin progress SVG, badge tier, dan progress bar 4 komponen (`Akademik 40%`, `Progres 25%`, `Konsistensi 15%`, `Kontribusi 20%`).
- **Props:**
  - `score`: array sesuai kontrak `ScoreService::hitung()` (`total`, `tier`, `akademik`, `progres`, `konsistensi`, `kontribusi`).
  - `approvedSemesters` *(opsional)*: jumlah semester approved untuk info tambahan.
- **Contoh:**
  ```blade
  <x-score-card :score="$score" :approved-semesters="$semesterCounts['approved']" />
  ```

### `<x-alert>`
Menampilkan flash message otomatis dari session (`success`, `error`, `warning`, `status`) atau pesan manual.
- **Props:** `type` (`'success' | 'error' | 'warning' | 'info'`, default `null` / auto-detect dari session), `message` (default `null`).
- **Contoh:**
  ```blade
  <x-alert />
  <x-alert type="warning" message="KHS kurang jelas, silakan unggah ulang." />
  ```

### `<x-empty-state>`
Tampilan seragam saat daftar data kosong, mendukung slot tombol aksi CTA.
- **Props:** `title`, `description`.
- **Contoh:**
  ```blade
  <x-empty-state title="Belum ada semester" description="Tambahkan semester pertama Anda.">
      <a href="{{ route('semesters.create') }}">Tambah Semester</a>
  </x-empty-state>
  ```

### `<x-flag-badge>`
Badge peringatan penanda validasi otomatis di panel verifikasi admin.
- **Props:** `label` (wajib), `severity` (`'warning' | 'danger' | 'info'`, default `'warning'`).
- **Contoh:**
  ```blade
  <x-flag-badge label="KHS belum diunggah" severity="danger" />
  <x-flag-badge label="Total SKS tidak wajar (26 SKS)" severity="warning" />
  ```

### `<x-trend-chart>`
Grafik kurva tren SVG interaktif dengan tombol pindah seri (*Tren IPS* & *Skor Komposit*), garis target (Cum Laude `3.50` / Diamond `85.00`), crosshair, dan tooltip melayang.
- **Props:** `series` (array dari `DashboardController::buildTrendChartSeries()`), `id` (default `'gpa-trend-chart'`).
- **Contoh:**
  ```blade
  <x-trend-chart :series="$chartSeries" />
  ```

### `<x-apex-mascot>`
Ilustrasi SVG maskot *Apex Cyber-Academic Owl* dengan dukungan interaksi *eye tracking* dan efek 3D parallax (terhubung ke `resources/js/app.js`).
- **Contoh:**
  ```blade
  <x-apex-mascot class="w-72 sm:w-80" />
  ```

### Aset Emblem Universitas (`public/images/universities/`)
- Tersedia emblem SVG bawaan: `ums.svg`, `ugm.svg`, `uns.svg`.
- Resolusi otomatis dilakukan oleh `University::getLogoUrlAttribute()`: memakai file bawaan jika slug singkatan cocok, atau menghasilkan SVG monogram otomatis via `University::generateFallbackSvg()`.
