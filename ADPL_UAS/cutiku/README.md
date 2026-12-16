# CutiKu — Sistem Informasi Pengajuan Cuti & Absensi Karyawan

CutiKu adalah aplikasi web manajemen karyawan untuk satu organisasi dengan tiga peran: **Karyawan**, **Atasan**, dan **HRD**. Aplikasi mencakup cuti berjenjang, absensi harian, dashboard per peran, laporan periode dengan ekspor CSV/Excel, audit log, serta keamanan sesi dan otorisasi berbasis peran.

- Backend: Laravel 12 (PHP 8.2+), Blade, CSS murni (`public/css/cutiku.css`), vanilla JS (`public/js/cutiku.js`).
- Database: SQLite untuk pengembangan/test, MySQL 8 untuk produksi/Docker.
- Dokumen acuan: [`docs/PRD.md`](../../docs/PRD.md), [`docs/GAP_PLAN.md`](../../docs/GAP_PLAN.md), [`docs/ERD.md`](../../docs/ERD.md), [`docs/ANALISIS_REPO.md`](../../docs/ANALISIS_REPO.md).

## Fitur per peran

| Peran | Fitur |
|---|---|
| **Karyawan** | Login/logout, ganti password, dashboard pribadi (sisa cuti per jenis, status absen hari ini, 5 pengajuan terakhir), check-in/check-out dan riwayat absensi dengan filter bulan, ajukan cuti dengan lampiran, riwayat pengajuan, batalkan pengajuan selama belum `APPROVED`. |
| **Atasan** | Semua fitur Karyawan, ditambah dashboard tim (pengajuan menunggu, kehadiran bawahan langsung hari ini, bawahan yang sedang cuti), inbox persetujuan tahap 1 khusus bawahan langsung, rekap kehadiran tim, dan kalender divisi. |
| **HRD** | Dashboard global (karyawan aktif, hadir/telat/izin hari ini, cuti menunggu final, saldo cuti hampir habis), inbox persetujuan final + override beralasan, koreksi absensi manual beralasan, CRUD karyawan/departemen/jabatan/jenis cuti & jatah tahunan, aktif/nonaktif akun (soft delete), reset password/unlock, laporan rekap absensi & cuti dengan filter periode/departemen serta ekspor CSV/Excel (`.xlsx`). |
| **Lintas peran** | RBAC server-side (`role_required`), `can_access_employee` untuk semua endpoint data karyawan, proteksi CSRF, security headers, cookie sesi `HttpOnly`/`SameSite=Lax`, audit log seluruh perubahan status/data, batas percobaan login + lockout sementara 15 menit. |

## Akun demo

Akun demo dibuat oleh `php artisan db:seed` / `DatabaseSeeder` menggunakan password dari environment variable **`SEED_PASSWORD`** (wajib diisi; tidak ada password default di kode).

| Peran | Nama | Username |
|---|---|---|
| Admin HRD | Sinta Maharani | `hrd` |
| Atasan (Teknologi) | Budi Santoso | `budi` |
| Atasan (Keuangan) | Wulan Pratiwi | `wulan` |
| Karyawan (Teknologi) | Andi Pratama | `andi` |
| Karyawan (Teknologi) | Dewi Lestari | `dewi` |
| Karyawan (Teknologi) | Rian Hidayat | `rian` |
| Karyawan (Keuangan) | Tika Anggraini | `tika` |
| Karyawan (Keuangan) | Eko Saputra | `eko` |
| Karyawan (Keuangan) | Sari Melati | `sari` |

Password semua akun demo = nilai `SEED_PASSWORD` yang kamu isi di `.env`. Untuk Docker Compose mode demo default-nya `password` (dapat diganti lewat env `SEED_PASSWORD` sebelum `docker compose up`). Ganti password sebelum dipakai di luar lokal.

## Menjalankan secara lokal

Prasyarat: PHP 8.2+ (disarankan 8.3) dengan ekstensi `pdo_sqlite` (atau `pdo_mysql`), `mbstring`, dan `zip` (untuk ekspor Excel), serta Composer 2.

```bash
cd ADPL_UAS/cutiku

composer install
cp .env.example .env
php artisan key:generate

# isi SEED_PASSWORD di .env, misalnya:
# SEED_PASSWORD=password

# SQLite (default)
touch database/database.sqlite

php artisan migrate:fresh --seed
php artisan serve
```

Buka <http://127.0.0.1:8000>. Untuk Windows PowerShell gunakan `Copy-Item .env.example .env` dan `New-Item database/database.sqlite` bila perlu.

Untuk MySQL lokal, ubah `.env`: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=cutiku`, `DB_USERNAME`, `DB_PASSWORD`, lalu buat database `cutiku` dan jalankan `php artisan migrate:fresh --seed`.

## Menjalankan dengan Docker

Docker Compose menjalankan **aplikasi (app)** dan **database MySQL 8 (db)** sekaligus. Entrypoint container otomatis membuat `.env`, membuat `APP_KEY`, menjalankan migrasi, dan menjalankan seeder demo (`DEMO_SEED=true` secara default).

```bash
cd ADPL_UAS/cutiku

docker compose up --build
# atau di background:
docker compose up -d --build

docker compose ps          # cek status healthy app & db
docker compose logs -f app # lihat log migrasi/seed
```

Buka <http://localhost:8000>. Healthcheck tersedia di `GET /up` untuk aplikasi dan `mysqladmin ping` untuk database.

Variabel yang dapat dioverride saat menjalankan Compose:

| Variabel | Default demo | Keterangan |
|---|---|---|
| `SEED_PASSWORD` | `password` | Password akun demo (hanya untuk seed lokal) |
| `DEMO_SEED` | `true` | Set `false` untuk melewati seed otomatis |
| `DB_PASSWORD` | `cutiku` | Password user MySQL aplikasi |
| `DB_ROOT_PASSWORD` | `root` | Password root MySQL |
| `JAM_BATAS_MASUK` | `09:00` | Batas jam masuk sebelum status `TELAT` |
| `SALDO_MENIPIS` | `2` | Ambang sisa cuti dianggap hampir habis |

Reset data Docker: `docker compose down -v`.

## Menjalankan tes & coverage

```bash
cd ADPL_UAS/cutiku

# seluruh test
php artisan test

# laporan coverage dengan ambang minimum 80%
php artisan test --coverage --min=80

# lint
vendor/bin/pint --test
```

Coverage membutuhkan driver Xdebug atau PCOV. Alternatif tanpa memasang ekstensi di host: gunakan target `test` pada Dockerfile.

```bash
docker build --target test -t cutiku-test .
# Linux/macOS:
docker run --rm -e APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')" cutiku-test php artisan test --coverage --min=80
```

Hasil terakhir: **182 tes, 1.055 assertion**, coverage baris **94.5%** (ambang minimum 80% lulus).

### CI (GitHub Actions)

Workflow ada di `.github/workflows/ci.yml` (root repo) dan menjalankan tiga job:

1. **Lint** — `php -l` seluruh file PHP dan `vendor/bin/pint --test`.
2. **Test & Coverage** — `php artisan test --coverage --min=80` dengan PCOV.
3. **Build Docker Image** — `docker build`, validasi `docker compose config`, dan smoke test `docker compose up` (migrasi + seed otomatis).

## Screenshot

Gambar UI/dokumentasi yang tersedia di folder `ADPL_UAS/jpg_class_diagram/`:

<p>
<img src="../jpg_class_diagram/gambar%203.3.1%20login%20%26%20cek%20saldo%20cuti.jpg.jpeg" alt="Login dan cek saldo cuti" width="600">
</p>
<p>
<img src="../jpg_class_diagram/gambar%203.3.2%20pengajuan%20cuti%20karyawan.jpg.jpeg" alt="Pengajuan cuti karyawan" width="600">
</p>
<p>
<img src="../jpg_class_diagram/gambar%203.3.3%20persetujuan%20%26%20penolakan%20cuti.jpg.jpeg" alt="Persetujuan dan penolakan cuti" width="600">
</p>
<p>
<img src="../jpg_class_diagram/gambar%203.3.4%20laporan%20rekapitulasi.jpg.jpeg" alt="Laporan rekapitulasi" width="600">
</p>

## Catatan keamanan & operasional

- Password akun demo wajib berasal dari env `SEED_PASSWORD`; jangan commit `.env`.
- Lampiran cuti disimpan di disk privat (`storage/app/private/lampiran`), tidak disajikan langsung ke publik.
- Ekspor Excel membutuhkan ekstensi PHP `zip` (sudah terpasang di image Docker).
- `docker compose` memakai kredensial default khusus demo lokal; ganti `DB_PASSWORD`, `DB_ROOT_PASSWORD`, dan `SEED_PASSWORD` untuk lingkungan lain.
