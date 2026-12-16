# Analisis Repo ADPL_UAS (CutiKu)

- **Tanggal analisis:** 16 Desember 2026
- **Metode:** pembacaan statis seluruh file sumber. Aplikasi **tidak dijalankan** (repo tidak berisi `vendor/`, `artisan`, maupun `composer.json`), sehingga perilaku runtime mengacu pada perilaku standar Laravel.
- **Konvensi rujukan:** path kode relatif terhadap `ADPL_UAS/cutiku/` (aplikasi Laravel). Path dokumen/diagram relatif terhadap root repo, contoh `ADPL_UAS/Laporan_ADPL_...md:123`.
- **Lingkup perubahan:** tidak ada file kode yang diubah/dibuat/dihapus. Dokumen ini adalah satu-satunya file baru.
- **Klaim ketiadaan** (mis. "tidak ada test/CI/reset password") diverifikasi dengan `git ls-files` dan pencarian teks pada seluruh file; hal yang memang tidak ada tidak punya nomor baris untuk dirujuk.
- **Singkatan rujukan:** `README:*` = `ADPL_UAS/cutiku/README.md`; `README.md:1` = README root repo.

---

## 1. Inventaris & Gambaran Umum

### 1.1 Struktur folder

```
ADPL_UAS/                                  (root repo, git)
├─ README.md                               (UTF-16LE, hanya "# ADPL_UAS")
├─ ADPL_UAS/
│  ├─ 01_usecase.puml
│  ├─ 02_class.puml
│  ├─ 03_activity_login_adrian.puml
│  ├─ 04_activity_pengajuan_ridho.puml
│  ├─ 05_activity_persetujuan_riza.puml
│  ├─ 06_activity_laporan_mahesa.puml
│  ├─ 07_sequence_login_adrian.puml
│  ├─ 08_sequence_pengajuan_ridho.puml
│  ├─ 09_sequence_persetujuan_riza.puml
│  ├─ 10_sequence_laporan_mahesa.puml
│  ├─ Laporan_ADPL_Sistem_Pengajuan_Cuti_Karyawan.md
│  ├─ Laporan_ADPL_Sistem_Pengajuan_Cuti_Karyawan.docx
│  ├─ sistem-cuti.html                     (prototipe statis, localStorage)
│  ├─ jpg_class_diagram/                   (10 gambar hasil render diagram)
│  └─ cutiku/                              (overlay aplikasi Laravel)
│     ├─ README.md
│     ├─ app/
│     │  ├─ Http/Controllers/{AdminController, AuthController,
│     │  │   LaporanController, PengajuanController, PersetujuanController}.php
│     │  ├─ Http/Middleware/Peran.php
│     │  └─ Models/{Divisi, JenisCuti, Notifikasi, PengajuanCuti,
│     │      PersetujuanCuti, SaldoCuti, User}.php
│     ├─ database/
│     │  ├─ migrations/0001_01_01_000000_create_users_table.php
│     │  └─ seeders/DatabaseSeeder.php
│     ├─ public/css/cutiku.css
│     ├─ resources/views/
│     │  ├─ layouts/app.blade.php
│     │  ├─ partials/{avatar, ico, illus, logo}.blade.php
│     │  ├─ {ajukan, dashboard, kalender, laporan, login,
│     │  │   persetujuan, profil, riwayat}.blade.php
│     │  └─ admin/{karyawan, jenis}.blade.php
│     └─ routes/web.php
```

Jumlah file terlacak git: **57** — 16 PHP non-view, 15 Blade, 1 CSS, 10 PlantUML, 1 HTML, 2 README, 1 laporan Markdown, 1 DOCX, 10 JPEG (`git ls-files`).

### 1.2 File kunci dan statusnya

| Item | Status | Bukti |
|---|---|---|
| README root | Ada, hanya judul | `README.md:1` |
| README aplikasi | Ada, berisi cara pasang, akun uji, catatan | `ADPL_UAS/cutiku/README.md:1-33` |
| `composer.json` | **Tidak ditemukan di repo** | `git ls-files` (tidak ada); versi dependency tidak terkunci |
| `package.json` | **Tidak ditemukan di repo** | tidak ada build frontend/Node |
| `.env.example` / `.env` | **Tidak ditemukan di repo** | konfigurasi diserahkan ke proyek scaffold (README:8-11) |
| `config/`, `bootstrap/`, `artisan`, `vendor/` | **Tidak ditemukan di repo** | repo berupa "overlay" (README:3-7) |
| `Dockerfile` | **Tidak ditemukan di repo** | — |
| Workflow CI (`.github/`) | **Tidak ditemukan di repo** | — |
| Folder `tests/` / `phpunit.xml` | **Tidak ditemukan di repo** | — |
| Migrasi | 1 file, berisi 10 tabel sekaligus | `database/migrations/0001_01_01_000000_create_users_table.php:6-57` |
| Seeder | 1 file | `database/seeders/DatabaseSeeder.php:8-46` |

### 1.3 Bahasa, framework, dan versi

| Aspek | Nilai | Bukti |
|---|---|---|
| Bahasa backend | PHP **8.2+** | `README:3` |
| Framework | **Laravel 11 atau 12** | `README:3` |
| Template | Blade | `resources/views/*.blade.php` |
| CSS | CSS murni (satu file) | `public/css/cutiku.css:1-51` |
| JavaScript | Vanilla, inline seperlunya | `resources/views/ajukan.blade.php:10` |
| Database | SQLite (default) atau MySQL (XAMPP) | `README:11` |
| Autentikasi | Session guard Laravel + hash password | `app/Http/Controllers/AuthController.php:29-30`, `app/Models/User.php:10` |
| Test / CI / container | Tidak ada | `git ls-files` |

> Versi pasti Laravel, PHP, driver hash, dan engine DB **tidak dapat dipastikan dari repo** karena manifest/config tidak ada. Angka 8.2+/11–12 berasal dari README.

### 1.4 Tujuan dan pengguna

Tujuan sistem: pengajuan cuti daring dengan validasi tanggal/jenis/lampiran/saldo, autentikasi dan hak akses per peran, persetujuan berjenjang Atasan → HRD, informasi ketersediaan personel divisi, serta rekapitulasi yang dapat difilter dan diekspor (`ADPL_UAS/Laporan_ADPL_Sistem_Pengajuan_Cuti_Karyawan.md:44-50`).

Tiga aktor:

| Aktor | Ringkasan hak | Bukti |
|---|---|---|
| Karyawan | Login, profil & saldo, ajukan cuti, unggah lampiran, riwayat sendiri | `ADPL_UAS/Laporan_ADPL_Sistem_Pengajuan_Cuti_Karyawan.md:103`; `routes/web.php:14-18` |
| Atasan/Manajer Divisi | Semua hak karyawan + persetujuan tingkat 1 + kalender divisi | laporan:104; `routes/web.php:20-24` |
| Admin HRD | Persetujuan final, laporan, kelola karyawan/divisi/jenis cuti/saldo | laporan:105; `routes/web.php:26-35` |

### 1.5 Gambaran fitur yang ada

Sistem mencakup alur cuti inti: login → dashboard → pengajuan → persetujuan dua tingkat → laporan, ditambah kalender divisi dan administrasi dasar (`routes/web.php:6-35`; rincian status di bagian 5). Prototipe UI statis `ADPL_UAS/sistem-cuti.html` juga ada, tetapi **tidak terhubung** ke aplikasi Laravel (data disimpan di `localStorage`, `sistem-cuti.html:90-93`).

---

## 2. Arsitektur, Entry Point, Route, Controller, dan View

### 2.1 Pola arsitektur

- **MVC tipis khas Laravel:** route → controller → Eloquent model → Blade. Tidak ada folder `Services`, `Repositories`, `Policies`, `Events`, atau `Jobs` (tidak ditemukan di repo).
- Logika bisnis tersebar di controller dan model:
  - Hitung hari kerja, deteksi tumpang tindih, daftar menunggu → `app/Models/PengajuanCuti.php:26-49`.
  - Saldo & inisialisasi → `app/Models/SaldoCuti.php:10-17`.
  - Ketersediaan personel divisi → `app/Models/Divisi.php:12-21`.
  - Validasi & transaksi → controller (mis. `app/Http/Controllers/PengajuanController.php:19-59`).
- Tidak ada API; seluruh interaksi lewat form HTML dan redirect (server-rendered). Tidak ada build tool frontend (`package.json` tidak ada).

### 2.2 Entry point

| Entry point | Keterangan | Bukti |
|---|---|---|
| HTTP | **Tidak ada `public/index.php` di repo** (overlay). Definisi endpoint ada di `routes/web.php` | `README:5-7`, `routes/web.php:6-35` |
| Seeder | `DatabaseSeeder::run()` | `database/seeders/DatabaseSeeder.php:10-45` |
| Prototipe statis | `sistem-cuti.html` dibuka langsung di browser | `ADPL_UAS/sistem-cuti.html:1-6` |
| Console/API | Tidak ditemukan | — |

### 2.3 Daftar route/endpoint

Semua route di `routes/web.php`.

| # | Method | Path | Middleware | Handler | Fungsi |
|---|---|---|---|---|---|
| 1 | GET | `/` | web | redirect | Alihkan ke `/dashboard` (`web.php:6`) |
| 2 | GET | `/login` | web | `AuthController@formLogin` | Form login; redirect bila sudah login (`web.php:7`; `AuthController.php:10`) |
| 3 | POST | `/login` | web, `throttle:30,1` | `AuthController@login` | Verifikasi kredensial, kunci akun 5x gagal (`web.php:8`; `AuthController.php:13-32`) |
| 4 | POST | `/logout` | auth | `AuthController@logout` | Logout + invalidasi sesi (`web.php:11`; `AuthController.php:34-38`) |
| 5 | GET | `/dashboard` | auth | `AuthController@dashboard` | Dashboard per peran (`web.php:12`; `AuthController.php:40-52`) |
| 6 | GET | `/profil` | auth, `Peran:karyawan,atasan` | `AuthController@profil` | Profil & saldo tahun berjalan (`web.php:15`; `AuthController.php:55`) |
| 7 | GET | `/ajukan` | auth, `Peran:karyawan,atasan` | `PengajuanController@form` | Form pengajuan + sisa saldo (`web.php:16`; `PengajuanController.php:10-14`) |
| 8 | POST | `/ajukan` | auth, `Peran:karyawan,atasan` | `PengajuanController@ajukan` | Validasi + simpan pengajuan (`web.php:17`; `PengajuanController.php:17-60`) |
| 9 | GET | `/riwayat` | auth, `Peran:karyawan,atasan` | `PengajuanController@riwayat` | Riwayat pengajuan sendiri (`web.php:18`; `PengajuanController.php:63-66`) |
| 10 | GET | `/persetujuan` | auth, `Peran:atasan,hrd` | `PersetujuanController@daftar` | Antrean persetujuan sesuai peran (`web.php:21`; `PersetujuanController.php:10`) |
| 11 | POST | `/persetujuan/{id}` | auth, `Peran:atasan,hrd` | `PersetujuanController@proses` | Setujui/tolak, update status & saldo (`web.php:22`; `PersetujuanController.php:13-40`) |
| 12 | GET | `/kalender` | auth, `Peran:atasan` | `PersetujuanController@kalender` | Kalender cuti divisi per bulan (`web.php:24`; `PersetujuanController.php:43-56`) |
| 13 | GET | `/laporan` | auth, `Peran:hrd` | `LaporanController@index` | Rekap periode/divisi/status + ekspor CSV (`web.php:27`; `LaporanController.php:10-32`) |
| 14 | GET | `/admin/karyawan` | auth, `Peran:hrd` | `AdminController@karyawan` | Daftar karyawan & divisi (`web.php:28`; `AdminController.php:10-13`) |
| 15 | POST | `/admin/karyawan` | auth, `Peran:hrd` | `AdminController@simpanKaryawan` | Tambah karyawan + saldo tahun ini & depan (`web.php:29`; `AdminController.php:14-22`) |
| 16 | POST | `/admin/karyawan/{id}/toggle` | auth, `Peran:hrd` | `AdminController@toggle` | Aktif/nonaktifkan akun (`web.php:30`; `AdminController.php:23-27`) |
| 17 | POST | `/admin/divisi/{id}` | auth, `Peran:hrd` | `AdminController@divisi` | Ubah `min_hadir` divisi (`web.php:31`; `AdminController.php:28-32`) |
| 18 | GET | `/admin/jenis` | auth, `Peran:hrd` | `AdminController@jenis` | Daftar jenis cuti & form saldo (`web.php:32`; `AdminController.php:35`) |
| 19 | POST | `/admin/jenis/{id}` | auth, `Peran:hrd` | `AdminController@simpanJenis` | Ubah kuota jenis cuti (`web.php:33`; `AdminController.php:36-42`) |
| 20 | POST | `/admin/saldo` | auth, `Peran:hrd` | `AdminController@inisialisasi` | Inisialisasi saldo satu tahun (`web.php:34`; `AdminController.php:43-47`) |

Tidak ada route API, route cancel pengajuan, route unduh lampiran, route reset/ubah password, route kelola hari libur, atau route CRUD divisi/jenis cuti (tidak ditemukan di `routes/web.php`).

### 2.4 Controller dan middleware

| Kelas | Method (baris) | Tanggung jawab |
|---|---|---|
| `AuthController` | `formLogin` (10), `login` (13-32), `logout` (34-38), `dashboard` (40-52), `profil` (55) | Autentikasi, kunci akun, dashboard, profil |
| `PengajuanController` | `form` (10-14), `ajukan` (17-60), `riwayat` (63-66) | Form, validasi, simpan pengajuan, riwayat |
| `PersetujuanController` | `daftar` (10), `proses` (13-40), `kalender` (43-56) | Antrean, keputusan dua tingkat, kalender |
| `LaporanController` | `index` (10-22), `csv` privat (24-32) | Filter laporan, ringkasan, ekspor CSV |
| `AdminController` | `karyawan` (10-13), `simpanKaryawan` (14-22), `toggle` (23-27), `divisi` (28-32), `jenis` (35), `simpanJenis` (36-42), `inisialisasi` (43-47) | Administrasi karyawan/divisi/jenis/saldo |
| `Peran` (middleware) | `handle` (11-17) | Tolak akun nonaktif, batasi role, 403 bila tidak berhak |

**Service layer:** tidak ada. Logika yang biasanya di service berada di controller/model (lihat 2.1). **Middleware kustom:** hanya `Peran`; middleware `auth`, `web`, `throttle` berasal dari framework (registrasinya tidak ada di repo).

### 2.5 View/template UI dan alurnya

| View | Dipakai oleh | Isi |
|---|---|---|
| `layouts/app.blade.php` | semua halaman login-required | Shell, menu per peran (`:3-9`), badge notifikasi (`:8`, `:13`), flash message (`:14-15`) |
| `login.blade.php` | `GET /login` | Form login, CSRF, tautan "lupa password" berupa alert, akun demo (`:5-11`) |
| `dashboard.blade.php` | `GET /dashboard` | Statistik berbeda per peran, tombol ajukan, 6 notifikasi terbaru (`:3-8`) |
| `profil.blade.php` | `GET /profil` | Identitas, divisi, tanggal masuk, tabel saldo (`:4-12`) |
| `ajukan.blade.php` | `GET/POST /ajukan` | Pilihan jenis + sisa saldo, tanggal, alasan, lampiran; JS tampil/sembunyi field lampiran (`:2-10`) |
| `riwayat.blade.php` | `GET /riwayat` | Tabel pengajuan + status + catatan keputusan (`:2-4`) |
| `persetujuan.blade.php` | `GET /persetujuan` | Kartu pengajuan, personel hadir, cuti bersamaan, lampiran (nama file), form setuju/tolak (`:4-12`) |
| `kalender.blade.php` | `GET /kalender` | Grid bulan, hari libur, nama anggota cuti (`:2-7`) |
| `laporan.blade.php` | `GET /laporan` | Filter, ringkasan per divisi, rincian, ekspor CSV/cetak (`:3-14`) |
| `admin/karyawan.blade.php` | `GET /admin/karyawan` | Form tambah karyawan, daftar + toggle, edit `min_hadir` (`:3-11`) |
| `admin/jenis.blade.php` | `GET /admin/jenis` | Edit kuota per jenis, info flag, inisialisasi saldo (`:2-5`) |
| `partials/*` | semua | Logo/ikon/avatar/ilustrasi SVG statis |

Alur UI:

1. Login → `/dashboard`; menu tampil berdasarkan role (`layouts/app.blade.php:7`).
2. Karyawan: dashboard → profil/saldo → ajukan (validasi server; error/flash di layout) → riwayat.
3. Atasan: menu karyawan + persetujuan (antrean tingkat 1) + kalender divisi.
4. HRD: menu persetujuan (tingkat 2), laporan, data karyawan/divisi, jenis cuti/saldo; HRD **tidak** memiliki halaman profil (`routes/web.php:14-15`).

---

## 3. Skema Database

### 3.1 Daftar tabel

Semua tabel dibuat dalam satu migrasi (`database/migrations/0001_01_01_000000_create_users_table.php:6-57`). Tipe mengikuti pemetaan Laravel (MySQL): `id()` = BIGINT UNSIGNED PK AUTO_INCREMENT; `string()` = VARCHAR(255); `foreignId()` = BIGINT UNSIGNED; `timestamps()` = `created_at`/`updated_at` nullable.

#### `divisis` (`migration:9-11`)

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK, auto increment |
| `nama` | varchar(255) | not null |
| `min_hadir` | tinyint unsigned | default 2 |
| `created_at`, `updated_at` | timestamp | nullable |

#### `users` (`migration:12-18`)

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `name` | varchar(255) | not null |
| `username` | varchar(255) | **unique**, not null |
| `nik` | varchar(255) | **unique**, nullable |
| `password` | varchar(255) | not null (hash) |
| `role` | varchar(255) | default `karyawan`; komentar `karyawan|atasan|hrd` (tanpa CHECK/enum) |
| `divisi_id` | bigint unsigned | **FK → divisis.id**, nullable, tanpa cascade |
| `tanggal_masuk` | date | nullable |
| `aktif` | boolean | default true |
| `percobaan_gagal` | tinyint unsigned | default 0 |
| `remember_token` | varchar(100) | nullable (tidak dipakai) |
| `created_at`, `updated_at` | timestamp | nullable |

#### `password_reset_tokens` (`migration:19-21`)

| Kolom | Tipe | Constraint |
|---|---|---|
| `email` | varchar(255) | **PK** |
| `token` | varchar(255) | not null |
| `created_at` | timestamp | nullable |

> Tabel ini tidak terpakai: `users` tidak punya kolom `email` (`migration:12-18`) dan tidak ada route reset password (`routes/web.php`).

#### `sessions` (`migration:22-25`)

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | varchar(255) | **PK** |
| `user_id` | bigint unsigned | nullable, **index**, bukan FK |
| `ip_address` | varchar(45) | nullable |
| `user_agent` | text | nullable |
| `payload` | longtext | not null |
| `last_activity` | int | **index** |

#### `jenis_cutis` (`migration:26-30`)

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `nama` | varchar(255) | not null |
| `kuota` | smallint unsigned | default 0 |
| `wajib_lampiran` | boolean | default false |
| `memotong_saldo` | boolean | default true |
| `tahunan` | boolean | default false |
| `aktif` | boolean | default true |
| `created_at`, `updated_at` | timestamp | nullable |

#### `saldo_cutis` (`migration:31-36`)

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `user_id` | bigint unsigned | **FK → users.id**, `cascadeOnDelete` |
| `jenis_cuti_id` | bigint unsigned | **FK → jenis_cutis.id** |
| `tahun` | smallint unsigned | not null |
| `kuota` | smallint unsigned | not null |
| `terpakai` | smallint unsigned | default 0 |
| `dalam_proses` | smallint unsigned | default 0 |
| `created_at`, `updated_at` | timestamp | nullable |
| — | — | **UNIQUE (`user_id`,`jenis_cuti_id`,`tahun`)** |

#### `hari_liburs` (`migration:37-39`)

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `tanggal` | date | **unique**, not null |
| `keterangan` | varchar(255) | nullable |

> Tanpa `timestamps`; tidak ada model Eloquent, diakses via `DB::table` (`app/Models/PengajuanCuti.php:40`; `app/Http/Controllers/PersetujuanController.php:53`).

#### `pengajuan_cutis` (`migration:40-44`)

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `user_id` | bigint unsigned | **FK → users.id** |
| `jenis_cuti_id` | bigint unsigned | **FK → jenis_cutis.id** |
| `mulai` | date | not null |
| `selesai` | date | not null |
| `jumlah_hari` | smallint unsigned | not null |
| `alasan` | text | not null |
| `status` | varchar(255) | default `DIAJUKAN` (tanpa CHECK/enum) |
| `lampiran_path` | varchar(255) | nullable |
| `created_at`, `updated_at` | timestamp | nullable |

#### `persetujuan_cutis` (`migration:45-48`)

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `pengajuan_cuti_id` | bigint unsigned | **FK → pengajuan_cutis.id**, `cascadeOnDelete` |
| `user_id` | bigint unsigned | **FK → users.id** (pemutus) |
| `level` | tinyint unsigned | 1 (atasan) / 2 (HRD) |
| `keputusan` | varchar(255) | `DISETUJUI` / `DITOLAK` |
| `catatan` | text | nullable |
| `created_at`, `updated_at` | timestamp | nullable |

#### `notifikasis` (`migration:49-51`)

| Kolom | Tipe | Constraint |
|---|---|---|
| `id` | bigint unsigned | PK |
| `user_id` | bigint unsigned | **FK → users.id**, `cascadeOnDelete` |
| `teks` | varchar(255) | not null |
| `created_at`, `updated_at` | timestamp | nullable |

Tidak ada kolom status baca/`read_at`.

### 3.2 Relasi Eloquent

| Relasi | Definisi | Bukti |
|---|---|---|
| Divisi 1—N User | `Divisi::users()` / `User::divisi()` | `app/Models/Divisi.php:9`; `app/Models/User.php:12` |
| User 1—N SaldoCuti | `User::saldo()` | `app/Models/User.php:13` |
| SaldoCuti N—1 JenisCuti | `SaldoCuti::jenis()` | `app/Models/SaldoCuti.php:9` |
| User 1—N PengajuanCuti | `User::pengajuan()` / `PengajuanCuti::user()` | `app/Models/User.php:14`; `app/Models/PengajuanCuti.php:17` |
| PengajuanCuti N—1 JenisCuti | `PengajuanCuti::jenis()` | `app/Models/PengajuanCuti.php:18` |
| PengajuanCuti 1—N PersetujuanCuti | `PengajuanCuti::persetujuan()` | `app/Models/PengajuanCuti.php:19` |
| PersetujuanCuti N—1 User | `PersetujuanCuti::user()` | `app/Models/PersetujuanCuti.php:9` |
| User 1—N Notifikasi | **Tidak ada relasi Eloquent**; query langsung `Notifikasi::where('user_id', ...)` | `app/Models/Notifikasi.php:6-8`; `app/Http/Controllers/AuthController.php:50` |

### 3.3 ERD

```mermaid
erDiagram
    DIVISIS ||--o{ USERS : "divisi_id (FK, nullable)"
    USERS ||--o{ SALDO_CUTIS : "user_id (FK, cascade)"
    JENIS_CUTIS ||--o{ SALDO_CUTIS : "jenis_cuti_id (FK)"
    USERS ||--o{ PENGAJUAN_CUTIS : "user_id (FK)"
    JENIS_CUTIS ||--o{ PENGAJUAN_CUTIS : "jenis_cuti_id (FK)"
    PENGAJUAN_CUTIS ||--o{ PERSETUJUAN_CUTIS : "pengajuan_cuti_id (FK, cascade)"
    USERS ||--o{ PERSETUJUAN_CUTIS : "user_id (FK, pemutus)"
    USERS ||--o{ NOTIFIKASIS : "user_id (FK, cascade)"

    DIVISIS {
        bigint id PK
        varchar nama
        tinyint min_hadir
        timestamp created_at
        timestamp updated_at
    }
    USERS {
        bigint id PK
        varchar name
        varchar username UK
        varchar nik UK
        varchar password
        varchar role
        bigint divisi_id FK
        date tanggal_masuk
        boolean aktif
        tinyint percobaan_gagal
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }
    JENIS_CUTIS {
        bigint id PK
        varchar nama
        smallint kuota
        boolean wajib_lampiran
        boolean memotong_saldo
        boolean tahunan
        boolean aktif
        timestamp created_at
        timestamp updated_at
    }
    SALDO_CUTIS {
        bigint id PK
        bigint user_id FK
        bigint jenis_cuti_id FK
        smallint tahun
        smallint kuota
        smallint terpakai
        smallint dalam_proses
        timestamp created_at
        timestamp updated_at
    }
    PENGAJUAN_CUTIS {
        bigint id PK
        bigint user_id FK
        bigint jenis_cuti_id FK
        date mulai
        date selesai
        smallint jumlah_hari
        text alasan
        varchar status
        varchar lampiran_path
        timestamp created_at
        timestamp updated_at
    }
    PERSETUJUAN_CUTIS {
        bigint id PK
        bigint pengajuan_cuti_id FK
        bigint user_id FK
        tinyint level
        varchar keputusan
        text catatan
        timestamp created_at
        timestamp updated_at
    }
    HARI_LIBURS {
        bigint id PK
        date tanggal UK
        varchar keterangan
    }
    NOTIFIKASIS {
        bigint id PK
        bigint user_id FK
        varchar teks
        timestamp created_at
        timestamp updated_at
    }
    SESSIONS {
        varchar id PK
        bigint user_id
        varchar ip_address
        text user_agent
        text payload
        int last_activity
    }
    PASSWORD_RESET_TOKENS {
        varchar email PK
        varchar token
        timestamp created_at
    }
```

Catatan ERD:

- `SALDO_CUTIS` unik per (`user_id`, `jenis_cuti_id`, `tahun`) (`migration:35`) — mencegah saldo ganda.
- `SESSIONS.user_id` hanya index, tanpa FK (`migration:23`); `PASSWORD_RESET_TOKENS` tidak berelasi ke `USERS` karena `users.email` tidak ada.
- Tidak ada tabel/model untuk `LampiranDokumen`, `LaporanCuti`, atau `HariLibur` meskipun ketiganya ada di class diagram (`ADPL_UAS/02_class.puml:83-87,106-114,127-140`): lampiran disimpan sebagai string `lampiran_path` (`migration:43`), laporan dihitung langsung di controller (`LaporanController.php:16-18`), hari libur via query builder.
- Tidak ada unique constraint pada `persetujuan_cutis` per (`pengajuan_cuti_id`,`level`); pencegahan keputusan ganda mengandalkan filter status di query `menunggu` + `lockForUpdate` (`PersetujuanController.php:19`).

---

## 4. Peran Pengguna dan Hak Akses

### 4.1 Cara login bekerja

1. `GET /login` menampilkan form; jika sudah login diarahkan ke dashboard (`AuthController.php:10`).
2. `POST /login` divalidasi wajib diisi (`AuthController.php:15-16`), dibatasi `throttle:30,1` per IP (`routes/web.php:8`).
3. User dicari berdasarkan `username`; akun tidak ada atau `aktif=false` ditolak dengan pesan generik (`AuthController.php:17-19`).
4. Password dicek dengan `Hash::check` (`AuthController.php:20`); password disimpan sebagai hash karena cast `hashed` (`app/Models/User.php:10`) dan disembunyikan dari serialisasi (`User.php:9`).
5. Password salah → `percobaan_gagal` naik; pada 5 kali akun dinonaktifkan (`AuthController.php:21-25`). Password benar → counter direset (`:28`).
6. `Auth::login` + `session()->regenerate()` mencegah session fixation (`AuthController.php:29-30`).
7. Logout: `Auth::logout`, invalidasi sesi, regenerasi token (`AuthController.php:34-38`).

Tidak ada: registrasi mandiri, reset password, ubah password, atau "remember me" (kolom `remember_token` ada tetapi tidak dipakai; tautan lupa password hanya `alert`, `login.blade.php:10`).

### 4.2 Matriks hak akses route

| Halaman/aksi | Karyawan | Atasan | HRD | Bukti |
|---|---|---|---|---|
| Dashboard | ✓ | ✓ | ✓ | `web.php:12` |
| Profil & saldo | ✓ | ✓ | — | `web.php:14-15` |
| Ajukan cuti | ✓ | ✓ | — | `web.php:14-17` |
| Riwayat sendiri | ✓ | ✓ | — | `web.php:18` |
| Persetujuan | — | ✓ (level 1) | ✓ (level 2) | `web.php:20-22` |
| Kalender divisi | — | ✓ | — | `web.php:24` |
| Laporan | — | — | ✓ | `web.php:26-27` |
| Admin karyawan/divisi | — | — | ✓ | `web.php:28-31` |
| Admin jenis cuti/saldo | — | — | ✓ | `web.php:32-34` |

### 4.3 Titik pengecekan hak akses

- **Middleware `Peran`**: akun nonaktif dipaksa logout (`app/Http/Middleware/Peran.php:14`); role di luar daftar → HTTP 403 (`Peran.php:15`). Dipasang per grup route (`routes/web.php:14,20,24,26`).
- **Pembatasan data di query**: `PengajuanCuti::menunggu()` membatasi antrean:
  - Atasan: hanya pengajuan berstatus `DIAJUKAN` milik user role `karyawan` di divisi yang sama (`app/Models/PengajuanCuti.php:29-30`).
  - HRD: `DISETUJUI_ATASAN`, atau `DIAJUKAN` milik atasan (`PengajuanCuti.php:31-33`).
  - Semua peran: pengajuan sendiri dikeluarkan (`PengajuanCuti.php:28`), sehingga tidak bisa menyetujui sendiri.
- **Scoping objek**: `proses()` mencari pengajuan lewat `menunggu($u)->lockForUpdate()->findOrFail($id)` sehingga ID pengajuan orang lain → 404 (`PersetujuanController.php:19`).
- **Riwayat** hanya query milik sendiri (`PengajuanController.php:65`).
- **Menu** disembunyikan sesuai role (`layouts/app.blade.php:5-7`) — kosmetik, bukan kontrol.
- Tidak ada `Gate`, `Policy`, atau `$this->authorize()` di repo (grep) — otorisasi murni middleware + scoping query.

### 4.4 Catatan otorisasi

- `/dashboard` hanya memakai middleware `auth`, bukan `Peran` (`routes/web.php:12`). Akun yang dinonaktifkan saat sesinya masih hidup **masih bisa membuka dashboard** sampai sesi berakhir, karena pengecekan `aktif` hanya ada di `Peran.php:14`.
- `POST /admin/karyawan/{id}/toggle` menerima ID apa pun tanpa memverifikasi target (`AdminController.php:23-27`); daftar di UI memang menyembunyikan HRD (`AdminController.php:12`), tetapi HRD lain/atasan tetap bisa dinonaktifkan lewat request langsung.
- Role disimpan sebagai string bebas di DB (`migration:14`); nilai selain tiga role akan lolos dari semua grup route (403) tetapi juga bisa merusak asumsi tampilan.

---

## 5. Status Fitur

### 5.1 Sudah jadi (end-to-end menurut kode)

1. **Login/logout, kunci 5x, redirect dashboard** — `AuthController.php:13-38`; `routes/web.php:7-8,11-12`.
2. **RBAC per grup route** — `Peran.php:11-17`; `routes/web.php:10-35`.
3. **Dashboard per peran** dengan statistik, saldo tahunan, notifikasi 6 terbaru — `AuthController.php:40-52`; `dashboard.blade.php:3-8`.
4. **Profil & saldo per jenis cuti** — `AuthController.php:55`; `profil.blade.php:4-12`; `User::saldoTahun` (`User.php:15`).
5. **Pengajuan cuti** dengan validasi tanggal, tumpang tindih, hari kerja, aturan 12 bulan cuti tahunan, kewajiban lampiran, cek saldo, peringatan personel divisi, transaksi DB, dan notifikasi — `PengajuanController.php:19-59`; `PengajuanCuti.php:26-49`.
6. **Riwayat & status + catatan keputusan** — `PengajuanController.php:63-66`; `riwayat.blade.php:2-4`.
7. **Persetujuan dua tingkat** dengan audit `persetujuan_cutis`, update saldo atomik dalam transaksi, penolakan wajib catatan, notifikasi — `PersetujuanController.php:13-40`.
8. **Kalender cuti divisi** per bulan, termasuk hari libur — `PersetujuanController.php:43-56`; `kalender.blade.php:2-7`.
9. **Laporan** filter periode/divisi/status, ringkasan per divisi, rincian, ekspor CSV, cetak — `LaporanController.php:10-32`; `laporan.blade.php:3-14`.
10. **Admin dasar**: tambah karyawan, aktif/nonaktif, edit `min_hadir`, edit kuota jenis cuti, inisialisasi saldo tahunan — `AdminController.php:10-47`.
11. **Seeder demo** dua divisi, empat jenis cuti, tujuh user, tiga pengajuan contoh — `DatabaseSeeder.php:12-44`.

### 5.2 Setengah jadi

1. **Lampiran**: diunggah (`PengajuanController.php:52`) tetapi **tidak ada route/unduhan**; halaman persetujuan hanya menampilkan nama file (`persetujuan.blade.php:8`), riwayat tidak menampilkan apa pun.
2. **Notifikasi**: hanya daftar di dashboard; tidak ada status baca, halaman notifikasi, atau email (`layouts/app.blade.php:8`; `migration:49-51`; `README:33`).
3. **FR-05 Kelola karyawan & divisi**: baru tambah + toggle + edit `min_hadir`; tidak ada edit data karyawan, penetapan role/atasan, atau CRUD divisi (`AdminController.php:14-32`; `admin/karyawan.blade.php:3-11`).
4. **FR-06 Kelola jenis cuti & saldo**: hanya `kuota` yang bisa diubah; `wajib_lampiran`, `memotong_saldo`, `tahunan`, `aktif` tidak bisa diedit/dibuat dari UI (`AdminController.php:36-42`; `admin/jenis.blade.php:3`).
5. **Laporan PDF**: belum ada generator PDF; tombol "Cetak / Simpan PDF" memakai `window.print()` (`laporan.blade.php:14`), ekspor nyata hanya CSV (`LaporanController.php:19,31`).
6. **Lupa/reset password**: pesan "hubungi Admin HRD" ada (`login.blade.php:10`), tetapi fitur reset tidak ada dan `password_reset_tokens` tidak terpakai (`migration:19-21`; `routes/web.php`).
7. **Master hari libur**: hanya data seed (`DatabaseSeeder.php:19-20`); tidak ada UI pengelolaan, sehingga kalender/perhitungan hari bergantung pada edit DB manual.
8. **Profil pengguna**: hanya baca; tidak ada edit profil/password (`profil.blade.php:4-12`; `routes/web.php:15`).
9. **Keselarasan class diagram**: `LampiranDokumen`, `LaporanCuti`, `HariLibur`, dan subclass `Karyawan/Atasan/AdminHRD` tidak diimplementasikan sebagai kelas; modelnya datar + `role` string (`ADPL_UAS/02_class.puml:15-48,83-87,106-114,127-140` vs `app/Models/*`; `migration:14`).
10. **Error page kustom**: tidak ada; 403 dari middleware memakai halaman default framework (tidak ditemukan di `resources/views`).

### 5.3 Belum ada / tidak ditemukan di repo

1. **Modul absensi** — tidak ditemukan sama sekali (tidak ada route, model, tabel, atau view absensi).
2. Batal/edit pengajuan oleh karyawan; tidak ada status `DIBATALKAN` (`PengajuanCuti.php:12-15`).
3. Notifikasi email.
4. Pagination/pencarian di daftar karyawan, riwayat, laporan, notifikasi.
5. Reset/ubah password dan registrasi.
6. CRUD divisi, CRUD jenis cuti, penetapan atasan divisi, edit karyawan.
7. Kelola hari libur.
8. API/endpoint JSON.
9. Audit log umum (hanya jejak persetujuan).
10. Test otomatis, CI, Docker, linter/formatter config, `composer.json`/lockfile.
11. Backup/restore (NFR-04), konfigurasi HTTPS, dan konfigurasi sesi 30 menit — tidak ada di repo (hanya instruksi README:9).
12. Multi-approver per divisi (dukungan lebih dari satu atasan secara bersamaan); jika ada dua atasan satu divisi, keduanya melihat antrean dan keputusan pertama menang (yang kedua mendapat 404 karena status berubah) — perilaku turunan query `menunggu` (`PengajuanCuti.php:29-30`) + `findOrFail` (`PersetujuanController.php:19`).

### 5.4 Sejauh mana per modul

**Karyawan**
- Selesai: login, dashboard, profil/saldo, ajukan cuti (validasi lengkap), riwayat + catatan.
- Kurang: lihat/unduh lampiran sendiri, batal/edit pengajuan, ubah password, absensi (tidak ada).

**Atasan/Manajer**
- Selesai: seluruh hak karyawan, antrean persetujuan tingkat 1 khusus divisi, info personel hadir & cuti bersamaan, kalender divisi.
- Kurang: riwayat/laporan tim, persetujuan multi-atasan, pratinjau lampiran; kalender hanya menampilkan nama, bukan jumlah personel hadir (jumlah hadir ada di halaman persetujuan, `persetujuan.blade.php:9`).

**Admin HRD**
- Selesai: persetujuan final, laporan + CSV + cetak, tambah karyawan, toggle akun, edit `min_hadir`, edit kuota, inisialisasi saldo.
- Kurang: reset password (meski login menyuruh menghubungi HRD, `login.blade.php:10`), edit karyawan/role, CRUD divisi/jenis cuti, kelola hari libur, laporan PDF asli, kelola lampiran.

### 5.5 Pemetaan FR/UC/BR

| Kode | Deskripsi | Status | Bukti |
|---|---|---|---|
| FR-01 | Autentikasi, RBAC, profil & saldo | **Selesai** (tanpa reset/ubah password) | `AuthController.php:13-55`; `Peran.php:11-17` |
| FR-02 | Pengajuan cuti | **Selesai** (lampiran hanya unggah) | `PengajuanController.php:17-60` |
| FR-03 | Persetujuan/penolakan | **Selesai** | `PersetujuanController.php:13-40` |
| FR-04 | Rekap & laporan | **Selesai sebagian** (CSV + print, bukan PDF native) | `LaporanController.php:10-32`; `laporan.blade.php:14` |
| FR-05 | Kelola karyawan & divisi | **Sebagian** | `AdminController.php:10-32` |
| FR-06 | Kelola jenis cuti & saldo | **Sebagian** | `AdminController.php:35-47` |
| FR-07 | Riwayat & status | **Selesai** | `PengajuanController.php:63-66` |
| FR-08 | Kalender divisi | **Selesai sebagian** (jadwal; jumlah hadir ada di halaman persetujuan) | `PersetujuanController.php:43-56`; `persetujuan.blade.php:9` |
| BR-01 | Kuota tahunan ≥ 12, hak setelah 12 bulan | **Selesai** (kuota diperiksa; eligibility dari `tanggal_masuk`) | `AdminController.php:39`; `PengajuanController.php:36-37` |
| BR-02 | Hari kerja tanpa weekend/libur | **Selesai** (data libur terbatas seed) | `PengajuanCuti.php:38-44`; `DatabaseSeeder.php:19-20` |
| BR-03 | Cuti sakit wajib lampiran | **Selesai** (unggah; lihat lampiran belum) | `DatabaseSeeder.php:15`; `PengajuanController.php:38` |
| BR-04 | Cek sisa saldo | **Selesai**, ada risiko race | `PengajuanController.php:40-44` |
| BR-05 | Dua tingkat; atasan langsung HRD; tanpa self-approve | **Selesai** | `PengajuanController.php:55`; `PengajuanCuti.php:28-33`; `PersetujuanController.php:20` |
| BR-06 | Tolak wajib catatan; saldo dilepas saat tolak | **Selesai** | `PersetujuanController.php:16-17,25-28` |
| BR-07 | Tanggal tidak boleh lewat & tidak tumpang tindih | **Selesai** (cek di luar transaksi) | `PengajuanController.php:21,33`; `PengajuanCuti.php:46-49` |

---

## 6. Masalah dan Risiko

### 6.1 Keamanan

| # | Tingkat | Temuan | Bukti | Dampak |
|---|---|---|---|---|
| S1 | **Tinggi** | Kredensial demo lemah `username+123` di seeder, ditampilkan di halaman login dan README | `DatabaseSeeder.php:22-30`; `login.blade.php:11`; `README:15-21` | Jika dipakai di produksi, akun HRD/atasan mudah ditebak |
| S2 | **Tinggi** | Cek saldo di luar transaksi; `dalam_proses` dinaikkan tanpa lock baris saldo → dua request bersamaan bisa lolos cek dan melebihi kuota | `PengajuanController.php:40-44` vs `:48-54` | Over-booking cuti; saldo negatif logis |
| S3 | Sedang | Semua model `$guarded = []` (mass assignment terbuka) | `User.php:8`; `Divisi.php:8`; `JenisCuti.php:8`; `Notifikasi.php:8`; `PengajuanCuti.php:10`; `SaldoCuti.php:8`; `PersetujuanCuti.php:8` | Aman saat ini karena controller memakai array tervalidasi, tetapi rawan eskalasi role jika ada kode baru yang meneruskan input mentah |
| S4 | Sedang | Akun nonaktif hanya dicek di middleware `Peran`; `/dashboard` tidak memakainya | `routes/web.php:12`; `Peran.php:14` | Sesi lama akun nonaktif tetap bisa melihat dashboard sampai sesi habis |
| S5 | Sedang | `toggle` akun menerima ID apa pun, termasuk HRD/atasan, tanpa validasi target/self-protection | `AdminController.php:23-27`; daftar hanya menyembunyikan HRD di `:12` | HRD bisa mengunci akun HRD lain atau atasannya |
| S6 | Sedang | Tidak ada reset/ubah password; pesan login menyuruh HRD, tetapi fitur tidak ada | `login.blade.php:10`; `migration:19-21`; `routes/web.php` | Akun terkunci hanya bisa diaktifkan ulang dengan password lama; user yang lupa password tidak tertolong |
| S7 | Rendah | Enumerasi username: pesan "akun tidak ditemukan/nonaktif" berbeda dengan "password salah" | `AuthController.php:19` vs `:26` | Penyerang bisa memastikan username valid |
| S8 | Rendah | Lockout permanen tanpa timer; 5 percobaan salah (kapan pun) mengunci akun | `AuthController.php:21-24` | DoS ke akun tertentu; pulih hanya lewat HRD |
| S9 | Rendah | CSV dapat mengandung formula injection (nama/divisi diawali `=`, `+`, `-`, `@`) | `LaporanController.php:29` | Risiko saat file dibuka di Excel |
| S10 | Rendah | Lampiran tidak dapat diakses sama sekali; jika nanti dibuat route unduh, wajib dicek kepemilikan/role | `PengajuanController.php:52`; `persetujuan.blade.php:8`; `routes/web.php` | Data bukti cuti tidak bisa ditinjau; potensi IDOR saat fitur ditambah |
| S11 | Info | Tidak ada konfigurasi HTTPS, APP_KEY, session lifetime di repo; semuanya bergantung scaffold | `README:3-13`; tidak ada `config/`/`.env.example` | Klaim keamanan NFR-01 tidak dapat diverifikasi |

Sisi positif: seluruh form POST memakai `@csrf` (`login.blade.php:5`; `ajukan.blade.php:2`; `persetujuan.blade.php:5`; `layouts/app.blade.php:12`; `admin/karyawan.blade.php:3,10,11`; `admin/jenis.blade.php:3,5`; form laporan memakai GET); output Blade di-escape (kecuali ikon SVG statis, `ico.blade.php:11`); password di-hash; sesi diregenerasi; query terotorisasi dengan scoping.

### 6.2 Validasi dan logika

| # | Tingkat | Temuan | Bukti | Dampak |
|---|---|---|---|---|
| V1 | Sedang | Cek tumpang tindih + saldo di luar transaksi; dua pengajuan bersamaan bisa lolos | `PengajuanController.php:33,40-44` vs `:48-58` | Duplikasi/overlap pengajuan |
| V2 | Rendah | `jenis_cuti_id` hanya divalidasi `exists`, tidak `aktif`; form hanya menampilkan yang aktif | `PengajuanController.php:13` vs `:20` | Request langsung bisa memakai jenis nonaktif |
| V3 | Rendah | Tahun saldo diambil dari 4 karakter pertama string tanggal | `PengajuanController.php:40` | Format tanggal non-`Y-m-d` (mis. lewat API) bisa salah tahun |
| V4 | Rendah | Cuti lintas tahun: semua hari dibebankan ke saldo tahun tanggal mulai | `PengajuanController.php:40-44`; `PengajuanCuti.php:38-44` | Alokasi saldo tahun berikutnya bisa keliru |
| V5 | Rendah | `hadir()` mengurangi jumlah user aktif dengan nama unik yang cuti lalu `-1`; nama karyawan kembar dihitung sekali, dan user nonaktif yang cuti tetap mengurangi | `Divisi.php:15,18-21` | Perkiraan personel hadir bisa salah |
| V6 | Rendah | Status/role berupa string bebas; accessor `label` mengindeks `STATUS[$this->status]` | `migration:14,43`; `PengajuanCuti.php:20-21` | Nilai tak dikenal → error/undefined index |
| V7 | Rendah | `min_hadir` tanpa batas atas; `kuota` tanpa batas atas | `AdminController.php:30,38` | Konfigurasi tidak masuk akal bisa diterima |
| V8 | Rendah | Filter status laporan tidak divalidasi terhadap daftar status | `LaporanController.php:18` | Hasil kosong membingungkan, bukan celah |
| V9 | Info | Laporan memakai seluruh `jumlah_hari` pengajuan yang beririsan periode, bukan hari yang jatuh di periode | `LaporanController.php:16,29` | Total hari bisa lebih besar dari jumlah hari dalam periode |
| V10 | Info | Atasan yang mengajukan cuti hanya punya jejak level 2 (tidak ada level 1), berbeda dari class diagram `1..2` | `PengajuanController.php:55`; `PersetujuanController.php:20`; `ADPL_UAS/02_class.puml:171` | Ketidaksesuaian dokumentasi, bukan bug fungsional |

### 6.3 Performa dan skala

| # | Tingkat | Temuan | Bukti |
|---|---|---|---|
| P1 | Sedang | Tanpa pagination: riwayat, laporan, daftar karyawan memuat semua baris | `PengajuanController.php:65`; `LaporanController.php:18`; `AdminController.php:12` |
| P2 | Sedang | Kalender menjalankan query per hari (plus eager load `user`), jadi puluhan query per halaman lewat `cutiNama()` | `PersetujuanController.php:49-52`; `Divisi.php:14-15` |
| P3 | Rendah | Halaman persetujuan memanggil `hadir()` dan `cutiNama()` per kartu pengajuan (N+1) | `persetujuan.blade.php:4` |
| P4 | Rendah | Tidak ada index khusus untuk `pengajuan_cutis(status)`, `(user_id,status)`, atau rentang tanggal | `migration:40-44` |
| P5 | Rendah | Hitungan notifikasi dijalankan di setiap render layout | `layouts/app.blade.php:8` |
| P6 | Info | Notifikasi tidak pernah dibersihkan/ditandai baca; badge menghitung seluruh riwayat | `layouts/app.blade.php:8`; `migration:49-51` |

### 6.4 Kualitas kode dan maintainability

| # | Tingkat | Temuan | Bukti |
|---|---|---|---|
| K1 | Sedang | Tidak ada test otomatis, CI, atau linter config | `git ls-files`; tidak ada `tests/`, `phpunit.xml`, `.github/` |
| K2 | Rendah | Logika bisnis tersebar di controller/model tanpa service; aturan saldo muncul di dua controller | `PengajuanController.php:40-44`; `PersetujuanController.php:22,35` |
| K3 | Rendah | `$guarded = []` di semua model (lihat S3) | model-model |
| K4 | Rendah | Aturan bisnis diduplikasi antara aplikasi PHP dan prototipe JS (`hitungHari`, `hadir`, login) | `sistem-cuti.html:100-104,107-110` vs `PengajuanCuti.php:38-44`, `Divisi.php:18-21`, `AuthController.php:13-32` |
| K5 | Rendah | Data demo prototipe berbeda dari seeder (mis. Andi Wijaya/NIK 3001 vs Andi Pratama/NIK KRY-001; ada user `joko` hanya di prototipe) | `sistem-cuti.html:74-81` vs `DatabaseSeeder.php:24-30` |
| K6 | Rendah | Seeder tidak idempoten: `create` divisi/jenis dan `insert` hari libur unik akan gagal bila dijalankan dua kali | `DatabaseSeeder.php:12-20` |
| K7 | Info | Nama migrasi `create_users_table` padahal membuat 10 tabel | `migration:1,7-51` |
| K8 | Info | Markup navigasi membungkus `<button>` di dalam `<a>` (interactive nesting tidak valid) | `layouts/app.blade.php:11` |
| K9 | Info | Font eksternal Google Fonts tanpa fallback lokal/SRI | `layouts/app.blade.php:2`; `login.blade.php:2` |
| K10 | Info | README root hanya judul dan berenkode UTF-16LE | `README.md:1` |
| K11 | Info | Prototipe menyimpan password plaintext di objek JS/localStorage | `sistem-cuti.html:74-81,90-93` |

**Query tidak aman:** tidak ditemukan SQL injection. Semua akses data memakai Eloquent/query builder dengan binding; satu-satunya `whereRaw` bernilai konstanta (`1=0`, `PengajuanCuti.php:34`), dan `DB::table('hari_liburs')` memakai `whereBetween` terikat (`PengajuanCuti.php:40`; `PersetujuanController.php:53`).

### 6.5 Kepatuhan NFR (berdasarkan kode)

| NFR | Status | Catatan/bukti |
|---|---|---|
| NFR-01 Keamanan | **Sebagian** | Hash, kunci 5x, CSRF, RBAC, batas unggah ada (`User.php:10`; `AuthController.php:20-24`; semua form @csrf; `Peran.php:15`; `PengajuanController.php:24`). HTTPS, sesi 30 menit, reset password, dan sanitasi kredensial demo tidak ada/tidak dapat diverifikasi (`README:9`; `login.blade.php:11`) |
| NFR-02 Kinerja | **Tidak terbukti** | Tidak ada test beban; N+1, tanpa pagination/index (P1-P5) |
| NFR-03 Usability | **Sebagian** | Responsif, dark mode, focus-visible, print CSS (`cutiku.css:5,13,50,51`), label form; navigasi nested invalid (K8); tanpa pagination |
| NFR-04 Ketersediaan/backup | **Tidak ada di repo** | Tidak ada konfigurasi deployment/backup |
| NFR-05 Integritas data | **Sebagian** | Transaksi, FK, unique, audit ada (`PersetujuanController.php:18-38`; `migration:35,45-48`); race saldo (S2) dan status string bebas (V6) |

### 6.6 Ringkasan prioritas perbaikan

1. **Sebelum deploy:** hapus kredensial demo dari UI/README, ganti password seed, paksa reset; kunci saldo (`lockForUpdate`) di transaksi pengajuan; batasi `toggle` ke target non-HRD/self.
2. **Fungsional:** route unduh lampiran dengan otorisasi; reset/ubah password; edit karyawan/role; CRUD divisi/jenis; kelola hari libur; pagination.
3. **Kualitas:** test fitur untuk alur cuti + saldo + RBAC; CI; index DB; hilangkan duplikasi aturan dengan prototipe.

---

## 7. Asumsi dan Hal yang Tidak Bisa Dipastikan dari Kode

1. **Repo adalah overlay, bukan aplikasi utuh.** File framework (`composer.json`, `artisan`, `bootstrap/app.php`, `config/`, `public/index.php`, `vendor/`) tidak ada; aplikasi diasumsikan disalin ke proyek Laravel baru sesuai `README:3-7`. Karena itu versi persis Laravel/PHP, driver hash, disk penyimpanan, timezone, dan session driver tidak dapat dipastikan.
2. **Perilaku framework dianggap default Laravel:** middleware `web` (CSRF, sesi), guard `web`, rate limiter `throttle`, dan disk `local` untuk `store('lampiran')` (`PengajuanController.php:52`). README menyebut lampiran di `storage/app/private` (`README:32`), tetapi default disk tidak tertulis di kode.
3. **Klaim sesi 30 menit** hanya instruksi `.env` (`README:9`); tidak ada bukti konfigurasi.
4. **Kredensial demo** (`hrd/hrd123`, dst.) diasumsikan memang untuk UAS, bukan produksi. Jika aplikasi dipakai nyata, ini temuan kritis.
5. **Database** diasumsikan SQLite (default) atau MySQL; tipe kolom di laporan mengikuti pemetaan MySQL. Perilaku `unsigned`/`tinyint` di SQLite berbeda secara teknis.
6. **Seeder dijalankan sekali** lewat `migrate:fresh --seed` (`README:12`); seeder tidak idempoten (K6), jadi asumsi ini penting.
7. **Dua atasan dalam satu divisi:** kode mengizinkan keduanya melihat antrean; diasumsikan kebijakan bisnis hanya satu atasan per divisi. Jika tidak, perlu aturan approver tunggal.
8. **Atasan yang mengajukan cuti** memang dimaksudkan langsung ke HRD (laporan:58,93), sehingga jejak level 1 tidak ada; ini dianggap sesuai kebutuhan, meski class diagram menyebut 1..2 persetujuan (`02_class.puml:171`).
9. **Lampiran belum bisa dilihat** bukan karena role, tetapi karena fitur unduhnya belum dibuat; belum ada keputusan desain apakah file boleh diakses karyawan/atasan/HRD.
10. **Hari libur** hanya 3 tanggal seed (`DatabaseSeeder.php:19-20`); kelengkapan kalender nasional/cuti bersama di luar repo tidak diketahui.
11. **Role** hanya tiga nilai berdasarkan komentar migrasi (`migration:14`); tidak ada constraint DB, jadi konsistensi bergantung pada kode dan seeder.
12. **`password_reset_tokens`** kemungkinan sisa migrasi default Laravel; tidak ada alur yang memakainya.
13. **Prototipe `sistem-cuti.html`** adalah artefak demo terpisah (localStorage, `sistem-cuti.html:90-93`), bukan bagian runtime aplikasi; hubungannya dengan UI Laravel tidak dapat dipastikan selain kemiripan tampilan.
14. **Penilaian UI/aksesibilitas** dilakukan dari kode statis; belum diuji di browser, pembaca layar, atau perangkat mobile nyata.
15. **Tidak ada eksekusi test/HTTP**, sehingga klaim "selesai" berarti alur kode lengkap dan konsisten secara statis, bukan hasil uji runtime.
16. **Laporan akademik** (`ADPL_UAS/Laporan_...md`) dipakai sebagai sumber kebutuhan/desain; klaim di dalamnya (mis. HTTPS, backup, 99% uptime) tidak otomatis benar untuk implementasi dan tidak diverifikasi.
