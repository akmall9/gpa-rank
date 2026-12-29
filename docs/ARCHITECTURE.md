# Arsitektur Sistem — GPA Rank

Dokumen ini menjelaskan arsitektur teknis, relasi database, model otorisasi multi-kampus, siklus hidup data verifikasi, algoritma perhitungan skor komposit, serta desain keamanan pada repository **GPA Rank**.

---

## 1. Gambaran Arsitektur Aplikasi

GPA Rank dibangun dengan pola **MVC + Service + Policy + Form Request** di atas **Laravel 11** dan **Blade + Tailwind CSS + Alpine.js**.

```mermaid
flowchart LR
    Browser["Browser (Guest / Mahasiswa / Admin)"] --> Router["Modular Routes (web, auth, academic, contributions)"]
    Router --> Middleware["Middleware (auth, verified, role)"]
    Middleware --> Requests["Form Requests (Validasi & Otorisasi)"]
    Requests --> Controllers["Controllers"]
    Controllers --> Policies["Policies (SemesterPolicy, ContributionPolicy)"]
    Controllers --> ScoreService["ScoreService (IPS, IPK, Skor Komposit, Tier)"]
    Controllers --> Models["Eloquent Models"]
    Models --> DB[("SQLite / MySQL")]
    Controllers --> PrivateDisk[("Private Storage: storage/app/private")]
    Controllers --> Views["Blade Views + Reusable UI Components"]
```

### Lapisan Utama
| Lapisan | Lokasi | Tanggung Jawab |
| --- | --- | --- |
| **Routing Modular** | `routes/web.php`, `routes/auth.php`, `routes/academic.php`, `routes/contributions.php` | Memisahkan endpoint publik/profil, autentikasi Breeze, modul akademik & leaderboard, serta kontribusi, verifikasi & master multi-kampus. |
| **Middleware** | `app/Http/Middleware/Role.php` (alias `role` di `bootstrap/app.php`) | Membatasi akses route berdasarkan peran (`role:mahasiswa`, `role:admin`) dan mengembalikan HTTP `403` bila tidak sesuai. |
| **Form Request** | `app/Http/Requests/*` | Validasi input ketat dan pencegahan mass-assignment (`$request->validated()`). |
| **Policies** | `app/Policies/SemesterPolicy.php`, `app/Policies/ContributionPolicy.php` | Otorisasi kepemilikan dokumen/data, kunci status (`draft`/`pending`/`approved`/`rejected`), dan isolasi Admin Kampus lintas universitas. |
| **Domain Service** | `app/Services/ScoreService.php` | Sumber kebenaran tunggal perhitungan IPS berbobot SKS, IPK, 4 komponen skor komposit, skor total, dan penetapan tier. |
| **Models** | `app/Models/*` | Relasi Eloquent, konstanta domain (`ROLE_*`, `STATUS_*`, `KATEGORI_*`, `TINGKAT_*`), helper otorisasi kampus (`isSuperAdmin`, `isCampusAdmin`, `canManageUniversity`), dan fallback emblem SVG universitas. |
| **Private Storage** | Disk `local` (`storage/app/private`) | Menyimpan dokumen sensitif (KHS & bukti kontribusi) yang tidak pernah diekspos secara publik. |

---

## 2. Entity-Relationship Diagram (ERD)

Seluruh skema didefinisikan melalui 11 migrasi di `database/migrations/` dan mendukung hierarki **Universitas → Fakultas → Program Studi**:

```mermaid
erDiagram
    universities ||--o{ faculties : "memiliki"
    faculties ||--o{ prodis : "memiliki"
    prodis ||--o{ users : "beranggotakan (mahasiswa)"
    universities ||--o{ users : "menugaskan (admin kampus)"
    users ||--o{ semesters : "mengajukan"
    semesters ||--o{ course_grades : "berisi"
    users ||--o{ contributions : "mengajukan"

    universities {
        bigint id PK
        string nama UK
        string singkatan "nullable, max 30"
        string logo_path "nullable"
        timestamp created_at
        timestamp updated_at
    }

    faculties {
        bigint id PK
        bigint university_id FK "cascadeOnDelete"
        string nama "unique(university_id, nama)"
        timestamp created_at
        timestamp updated_at
    }

    prodis {
        bigint id PK
        bigint faculty_id FK "nullable, nullOnDelete"
        string nama "unique(faculty_id, nama)"
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        bigint prodi_id FK "nullable, nullOnDelete"
        bigint university_id FK "nullable, nullOnDelete"
        string name
        string email UK
        string password
        string role "mahasiswa | admin"
        smallint angkatan "nullable"
        boolean tampil_publik "default true"
    }

    semesters {
        bigint id PK
        bigint user_id FK "cascadeOnDelete"
        tinyint semester_ke "unique(user_id, semester_ke)"
        string status "draft | pending | approved | rejected"
        string khs_path "nullable (disk local)"
        text catatan_verifikator "nullable"
    }

    course_grades {
        bigint id PK
        bigint semester_id FK "cascadeOnDelete"
        string nama_mk
        tinyint sks
        string nilai "A | AB | B | BC | C | D | E"
    }

    contributions {
        bigint id PK
        bigint user_id FK "cascadeOnDelete"
        string judul
        string kategori "lomba | sertifikasi | organisasi | publikasi"
        string tingkat "kampus | nasional | internasional"
        string bukti_path "disk local"
        string status "pending | approved | rejected"
        text catatan_verifikator "nullable"
    }
```

### Catatan Relasi & Integritas Data
- **Nama Prodi Lintas Kampus:** `prodis` memakai constraint unik gabungan `(faculty_id, nama)` sehingga nama prodi yang sama (mis. *Teknik Informatika*) dapat dimiliki oleh lebih dari satu universitas/fakultas.
- **Identifikasi Peran Admin (`users`):**
  - `role = 'mahasiswa'` → Mahasiswa reguler (`prodi_id` menentukan fakultas & universitasnya melalui `effectiveUniversityId()`).
  - `role = 'admin'` & `university_id = null` → **Super Admin** (`isSuperAdmin()`).
  - `role = 'admin'` & `university_id != null` → **Admin Kampus** (`isCampusAdmin()`), hanya dapat mengelola/memverifikasi data dari universitas tersebut.
- **Penghapusan Aman:**
  - Menghapus `university` menghapus `faculties` terkait (`cascadeOnDelete`) dan menetralkan `users.university_id` (`nullOnDelete`).
  - Menghapus `faculty` menetralkan `prodis.faculty_id` (`nullOnDelete`).
  - Menghapus `prodi` menetralkan `users.prodi_id` (`nullOnDelete`).
  - Menghapus `user` menghapus seluruh `semesters` dan `contributions` miliknya (`cascadeOnDelete`).

---

## 3. Siklus Hidup Verifikasi (State Machine)

### A. Siklus Hidup Semester (`semesters.status`)

```mermaid
stateDiagram-v2
    [*] --> draft : Mahasiswa buat semester
    draft --> draft : Tambah/edit/hapus MK & upload KHS
    draft --> pending : Submit verifikasi (wajib >= 1 MK & KHS)
    pending --> approved : Admin Approve (terkunci, masuk ScoreService)
    pending --> rejected : Admin Reject (wajib catatan_verifikator)
    rejected --> rejected : Revisi MK / ganti KHS
    rejected --> pending : Ajukan ulang (catatan_verifikator direset)
    approved --> [*]
```

- Saat berstatus **`pending`** atau **`approved`**, mahasiswa **tidak dapat** mengubah/menghapus semester, mengubah mata kuliah, atau mengganti file KHS (`SemesterPolicy::update/delete/submit` mengembalikan `false` → HTTP `403`).
- Hanya semester **`approved`** yang masuk perhitungan `ScoreService` dan halaman Transkrip.

### B. Siklus Hidup Kontribusi (`contributions.status`)

```mermaid
stateDiagram-v2
    [*] --> pending : Mahasiswa tambah kontribusi + upload bukti
    pending --> pending : Edit / hapus oleh pemilik
    pending --> approved : Admin Approve (terkunci, masuk ScoreService)
    pending --> rejected : Admin Reject (wajib catatan_verifikator)
    rejected --> pending : Mahasiswa edit revisi (status reset ke pending & catatan dihapus)
    approved --> [*]
```

- Setelah **`approved`**, kontribusi terkunci permanen bagi mahasiswa (`ContributionPolicy::update/delete` → `403`).

---

## 4. Matriks Otorisasi & RBAC Multi-Kampus

| Fitur / Aksi | Guest | Mahasiswa | Admin Kampus (`university_id != null`) | Super Admin (`university_id == null`) |
| --- | :---: | :---: | :---: | :---: |
| Landing page (`/`) | ✅ | ✅ | ✅ | ✅ |
| Leaderboard publik (`/leaderboard`) & Share (`/leaderboard/share/{user}`) | ✅ | ✅ | ✅ | ✅ |
| Dashboard (`/dashboard`) | ❌ (login) | ✅ (skor, tren, simulator, rekomendasi) | ✅ (statistik kampusnya) | ✅ (statistik semua kampus) |
| CRUD Semester, Nilai MK, KHS, Submit & Transkrip | ❌ | ✅ (milik sendiri; kunci saat `pending`/`approved`) | ❌ (`403`) | ❌ (`403`) |
| Download/Pratinjau KHS (`semesters.khs.download`) | ❌ | ✅ (milik sendiri) | ✅ (hanya mahasiswa kampusnya) | ✅ (semua kampus) |
| CRUD Kontribusi (`/contributions`) | ❌ | ✅ (milik sendiri; kunci saat `approved`) | ❌ (`403`) | ❌ (`403`) |
| Download/Pratinjau Bukti (`contributions.bukti.download`) | ❌ | ✅ (milik sendiri) | ✅ (hanya mahasiswa kampusnya) | ✅ (semua kampus) |
| Panel Verifikasi, Bulk Approve & Export CSV | ❌ | ❌ (`403`) | ✅ (terisolasi kampusnya) | ✅ (semua kampus) |
| CRUD Universitas (`/admin/universities`) | ❌ | ❌ (`403`) | ❌ (`403`) | ✅ |
| CRUD Fakultas (`/admin/faculties`) & Prodi (`/admin/prodis`) | ❌ | ❌ (`403`) | ✅ (terisolasi kampusnya) | ✅ (semua kampus) |
| Edit Profil & Privasi `tampil_publik` (`/profile`) | ❌ | ✅ | ✅ | ✅ |

---

## 5. Algoritma Perhitungan `ScoreService`

Implementasi berada di `app/Services/ScoreService.php`. Semua angka dibulatkan 2 desimal (`round(..., 2)`), rentang `0.00`–`100.00`, dan **hanya menghitung data berstatus `approved`**.

### Bobot & Konstanta
- **Huruf Mutu (`GRADE_WEIGHTS`):** `A = 4.0`, `AB = 3.5`, `B = 3.0`, `BC = 2.5`, `C = 2.0`, `D = 1.0`, `E = 0.0`.
- **Poin Kontribusi (`CONTRIBUTION_POINTS`):** `kampus = 10`, `nasional = 25`, `internasional = 50`.
- **Bobot Skor Komposit:** Akademik **40%**, Progres **25%**, Konsistensi **15%**, Kontribusi **20%**.

### Contoh Perhitungan Konkret
Misalkan seorang mahasiswa memiliki:
- **Semester 1 (`approved`):** IPS = `3.50` (total 20 SKS, total bobot `70.0`)
- **Semester 2 (`approved`):** IPS = `3.70` (total 20 SKS, total bobot `74.0`)
- **Semester 3 (`pending`):** diabaikan karena belum `approved`.
- **Kontribusi (`approved`):** 1 Nasional (`25`) + 1 Internasional (`50`) = `75` poin.

Maka perhitungan sistem:
1. **Akademik (40%):**
   - $\text{IPK} = (70.0 + 74.0) / (20 + 20) = 144.0 / 40 = 3.60$
   - $\text{akademik} = (3.60 / 4.0) \times 100 = 90.00$
2. **Progres (25%):**
   - $\text{progres} = \min(2 / 8, 1) \times 100 = 25.00$
3. **Konsistensi (15%):**
   - $\text{mean IPS} = (3.50 + 3.70) / 2 = 3.60$
   - $\sigma = \sqrt{((3.50 - 3.60)^2 + (3.70 - 3.60)^2) / 2} = \sqrt{0.01} = 0.10$
   - $\text{konsistensi} = \text{clamp}(100 - (0.10 \times 100), 0, 100) = 90.00$
4. **Kontribusi (20%):**
   - $\text{kontribusi} = \min(75, 100) = 75.00$
5. **Total Skor Komposit:**
   - $\text{total} = 0.40(90.00) + 0.25(25.00) + 0.15(90.00) + 0.20(75.00) = 36.00 + 6.25 + 13.50 + 15.00 = \mathbf{70.75}$
6. **Tier:** `70.75 >= 70.00` → **Gold**.

### Aturan Tie-Breaker Peringkat Leaderboard
Saat dua mahasiswa memiliki skor `total` sama persis (atau sama pada komponen sortir yang dipilih):
1. Bandingkan skor `total` (descending).
2. Jika masih sama, bandingkan skor `akademik` (descending).
3. Jika masih sama, urutkan berdasarkan `name` secara alfabetis (ascending).

---

## 6. Desain Keamanan

1. **Storage Private untuk Dokumen Sensitif:**
   - File KHS (`khs/{user_id}/semester-{semester_ke}-{uuid}.{ext}`) dan bukti kontribusi (`contributions/{user_id}/{uuid}.{ext}`) disimpan di disk `'local'` (`storage/app/private`).
   - Tidak ada symlink publik menuju dokumen sensitif; setiap pratinjau (`?inline=1`) atau unduhan harus melewati controller yang memverifikasi `Gate::authorize('view', ...)`.
   - File lama otomatis dihapus dari disk saat mahasiswa mengganti file atau menghapus entri.
2. **Perlindungan Mass-Assignment:**
   - Kolom `role` dan `university_id` pada `User` tidak pernah diterima dari Form Request profil maupun registrasi (`ProfileUpdateRequest` & `RegisteredUserController` hanya menerima field tervalidasi, dan registrasi selalu menetapkan `role = 'mahasiswa'`).
3. **Validasi Lintas Resource (IDOR Prevention):**
   - `CourseGradeController::update/destroy` memeriksa `$courseGrade->semester_id === $semester->id` (mengembalikan `404` jika tidak cocok).
   - `VerifikasiController`, `FacultyController`, `ProdiController`, `SemesterPolicy`, dan `ContributionPolicy` memverifikasi `canManageUniversity()` agar Admin Kampus tidak bisa mengakses atau memodifikasi data universitas lain (`403`).
4. **Validasi Upload File:**
   - Hanya menerima `pdf, jpg, jpeg, png` dengan batas ukuran maksimum `2048` KB (2 MB), disimpan dengan nama file berbasis UUID untuk menghindari path traversal dan tabrakan nama file.
5. **Privasi Mahasiswa (`tampil_publik`):**
   - Mahasiswa dengan `tampil_publik = false` disembunyikan dari `/leaderboard`, landing page `/`, dan halaman share `/leaderboard/share/{user}` (mengembalikan `404`).
