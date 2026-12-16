# AGENTS.md — CutiKu

## Ringkasan proyek

CutiKu adalah aplikasi web manajemen karyawan untuk satu organisasi dengan tiga peran: `karyawan`, `atasan`, dan `hrd`. Fokus MVP adalah cuti berjenjang (Karyawan → Atasan → HRD) dan absensi harian, dengan kalender, notifikasi, serta laporan per periode.

- Root repo: `C:\Users\LENOVO\Documents\cutiku\ADPL_UAS` (git).
- Aplikasi Laravel: `ADPL_UAS/cutiku/`.
- Bentuk repo saat ini: **overlay**. `composer.json`, `artisan`, `bootstrap/`, `config/`, `public/index.php`, `tests/`, `vendor/`, dan `.env.example` belum ada (`README:3-7`; `docs/ANALISIS_REPO.md` §1.2).
- Acuan kerja: `docs/PRD.md` (perilaku target dan acceptance criteria), `docs/GAP_PLAN.md` (selisih dan urutan kerja), `docs/ANALISIS_REPO.md` (kondisi awal dan bukti kode).

Jangan mengganti framework, bahasa, atau menambah build tool frontend tanpa keputusan eksplisit. PRD menang atas asumsi implementasi; jika kode dan PRD berbeda, catat gap-nya.

## Tech stack

| Area | Nilai |
|---|---|
| Bahasa | PHP 8.2+ (Laravel 11/12) |
| Backend | Laravel MVC: route → controller → Eloquent model |
| View | Blade, server-rendered |
| CSS | CSS murni di `public/css/cutiku.css`; tanpa Tailwind/build Node |
| JavaScript | Vanilla, inline seperlunya |
| Database | MySQL 8 produksi, SQLite 3 pengembangan/test |
| Autentikasi | Session guard Laravel, password hash (`bcrypt`/`Argon2id`), middleware peran `Peran` |
| Test | PHPUnit/Pest dari scaffold Laravel; **belum ada suite di repo** |
| CI | Belum ada |

Versi pasti Laravel/PHP tidak terkunci karena manifest belum ada. Jangan menaikkan atau menurunkan versi mayor tanpa persetujuan.

## Perintah install, run, test, dan lint

Jalankan dari `ADPL_UAS/cutiku/`. Perintah `composer`/`artisan` baru bekerja setelah scaffold Laravel dilengkapi sesuai `README:5-13`.

```powershell
# Scaffold sekali di luar repo; lengkapi ADPL_UAS/cutiku/ dengan file
# scaffold yang belum ada sesuai README:5-13
composer create-project laravel/laravel "$env:TEMP\cutiku-scaffold"

# Dependency
composer install

# Konfigurasi lokal
Copy-Item .env.example .env
php artisan key:generate

# Database lokal (destruktif; jangan di produksi)
php artisan migrate:fresh --seed

# Jalankan aplikasi
php artisan serve
```

```powershell
# Test seluruh suite
php artisan test

# Test satu file/filter
php artisan test --filter=NamaTest
```

```powershell
# Lint (jika Laravel Pint tersedia dari scaffold)
vendor\bin\pint.bat --test

# Fallback cek sintaks tanpa Pint
Get-ChildItem app,database,routes -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Untuk MySQL, isi `.env` seperti di `README:11` (`DB_CONNECTION=mysql`, `DB_DATABASE=cutiku`, `DB_USERNAME`, `DB_PASSWORD`). Jangan pernah menjalankan `migrate:fresh` pada database produksi.

## Struktur folder

```text
.
├─ AGENTS.md
├─ README.md
├─ docs/
│  ├─ ANALISIS_REPO.md
│  ├─ PRD.md
│  └─ GAP_PLAN.md
└─ ADPL_UAS/
   ├─ *.puml, laporan, sistem-cuti.html
   └─ cutiku/
      ├─ app/Http/Controllers/       # 5 controller saat ini
      ├─ app/Http/Middleware/Peran.php
      ├─ app/Models/                # 7 model saat ini
      ├─ database/migrations/
      ├─ database/seeders/
      ├─ public/css/cutiku.css
      ├─ resources/views/
      │  ├─ layouts/app.blade.php
      │  ├─ partials/
      │  ├─ admin/
      │  └─ *.blade.php
      └─ routes/web.php
```

Scaffold Laravel yang belum ada (`bootstrap/`, `config/`, `public/index.php`, `tests/`, `phpunit.xml`) menyusul; jangan membuat struktur aplikasi alternatif.

## Konvensi penamaan dan gaya kode

| Objek | Aturan | Contoh di repo |
|---|---|---|
| Controller | PascalCase + `Controller`; method camelCase, kata kerja Indonesia | `AdminController::simpanKaryawan` |
| Model | Singular PascalCase | `PengajuanCuti`, `SaldoCuti` |
| Tabel | Plural snake_case Indonesia | `pengajuan_cutis`, `saldo_cutis` |
| Kolom | Snake_case Indonesia | `tanggal_masuk`, `dalam_proses` |
| Foreign key | `<model>_id` | `user_id`, `jenis_cuti_id` |
| Route | Path Indonesia; grup `auth` + middleware `Peran` | `/ajukan`, `/admin/karyawan` |
| View | Lowercase `.blade.php`; admin di `admin/`, partial di `partials/` | `admin/karyawan.blade.php` |
| Status | UPPER_SNAKE, konstan di model | `DIAJUKAN`, `DISETUJUI_ATASAN` |
| Role | Lowercase | `karyawan`, `atasan`, `hrd` |
| Test | `*Test.php`; nama method deskriptif | `test_karyawan_tanpa_atasan_langsung_ke_hrd` |

Gaya kode:

- **PHP:** PSR-12, indentasi 4 spasi, tanpa `?>` di akhir file, satu kelas per file. Ikuti gaya ringkas yang sudah ada (relasi model satu baris, grouped `use`) selama tetap terbaca.
- **Validasi:** selalu di server. Form sederhana boleh memakai `$request->validate()` seperti controller saat ini; form baru yang kompleks gunakan FormRequest. Pesan error berbahasa Indonesia.
- **Otorisasi:** middleware `Peran` untuk gerbang role, ditambah pengecekan kepemilikan/scoping di query. Menu yang disembunyikan bukan kontrol akses.
- **Database:** perubahan skema hanya lewat migrasi; satu migrasi per perubahan logis; gunakan foreign key, unique, dan index. Status/role tetap `VARCHAR` dengan domain di validasi/konstanta model, bukan `ENUM`, agar SQLite/MySQL portabel.
- **Model:** untuk kode baru gunakan `$fillable` eksplisit atau hanya array hasil validasi; jangan menambah `$guarded = []`. Target PRD menghapus pola tersebut dari model lama.
- **Blade:** escape output pengguna dengan `{{ }}`; `{!! !!}` hanya untuk markup statis/internal. Setiap form POST wajib `@csrf`; setiap input punya `<label>`.
- **UI:** pertahankan CSS murni dan kelas yang ada (`btn`, `card`, `sm`, `mu`), layout responsif, tanpa menambah dependensi frontend. Format tanggal tampilan `dd-mm-yyyy`, zona waktu `Asia/Jakarta`.
- **Logika domain:** letakkan perhitungan hari kerja, saldo, dan tumpang tindih di model/helper yang sudah ada. Jika dipakai lebih dari satu tempat, ekstrak ke service/action; jangan membuat lapisan baru untuk satu pemakaian.
- **Test:** setiap fitur baru/perubahan perilaku punya feature test yang menguji jalur sukses, penolakan, dan otorisasi. Gunakan `RefreshDatabase` dan factory. Alur kritis (auth, cuti, persetujuan, saldo, absensi, RBAC) wajib punya test.

## Aturan kerja

1. **Ikuti stack dan konvensi yang sudah ada; jangan ganti framework.** Tambahan library harus disetujui dan dijelaskan alasannya.
2. **Setiap perubahan skema database harus lewat migrasi.** Jangan mengubah database manual atau menyunting migrasi yang sudah dipakai bersama tanpa strategi rollback/backfill.
3. **Otorisasi selalu dicek di sisi server.** Uji setiap peran dan kepemilikan objek; jangan mengandalkan tampilan menu.
4. **Setiap fitur wajib punya tes.** Jalankan `php artisan test` dan lint sebelum menandai pekerjaan selesai.
5. **Jangan commit secret; gunakan `.env`.** Jangan commit `.env`, kredensial demo, token, atau file unggahan pengguna. Kredensial demo hanya untuk seed lokal.

Sebelum mengubah kode: baca PRD dan GAP_PLAN, cari semua pemakai yang terdampak (route, controller, model, view, test), lalu buat perubahan terkecil yang menyelesaikan seluruh alur. Jangan memperluas scope tanpa persetujuan. Mulai pekerjaan fitur dari branch `develop`; jangan merge ke `main` tanpa instruksi.

Definisi selesai: migrasi naik/turun berhasil, test terkait lulus, otorisasi teruji, tidak ada secret baru, dan dokumen diperbarui bila perilaku berubah.
