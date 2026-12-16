# PRD — Sistem Manajemen Karyawan CutiKu

| Item | Nilai |
|---|---|
| Versi | 1.0 (draft untuk pengembangan) |
| Tanggal | 16 Desember 2026 |
| Status | Draft untuk review; acuan MVP setelah disetujui |
| Sumber analisis | `docs/ANALISIS_REPO.md`; kode `ADPL_UAS/cutiku/` |
| Stack | PHP 8.2+, Laravel 11/12, Blade, CSS, MySQL 8 (produksi) / SQLite (pengembangan) |
| Konvensi rujukan | Path kode relatif terhadap `ADPL_UAS/cutiku/`; `README:*` = `ADPL_UAS/cutiku/README.md`; `ANALISIS` = `docs/ANALISIS_REPO.md` |

## 1. Ringkasan

CutiKu saat ini adalah aplikasi pengajuan cuti berbasis Laravel yang sudah memiliki alur inti: login, pengajuan cuti, persetujuan dua tingkat, kalender divisi, laporan, dan administrasi dasar. Kode yang ada mencakup 20 route (`routes/web.php:6-35`), 5 controller, 1 middleware peran (`app/Http/Middleware/Peran.php:11-17`), 7 model, dan 10 tabel dalam satu migrasi (`database/migrations/0001_01_01_000000_create_users_table.php:6-51`). Repo berupa *overlay*: `composer.json`, `artisan`, `config/`, `public/index.php`, dan `vendor/` tidak ada (`README:3-7`; `ANALISIS` §1.2), sehingga aplikasi belum bisa dijalankan apa adanya.

Pengembangan ini mengubah CutiKu menjadi **sistem manajemen karyawan terintegrasi** dengan tiga peran — Karyawan, Atasan, Admin HRD — yang mencakup:

1. **Master karyawan dan organisasi** (data karyawan, divisi, atasan langsung, jenis cuti, hari libur, saldo).
2. **Absensi harian** (check-in/check-out, koreksi HRD, rekap bulanan) — modul yang saat ini **tidak ada sama sekali** (`ANALISIS` §5.3).
3. **Cuti berjenjang** Karyawan → Atasan → HRD dengan saldo yang akurat dan jejak audit.
4. **Pelaporan** cuti dan absensi untuk Atasan (tim sendiri) dan HRD (seluruh organisasi).

Semua modul memakai **satu database relasional** dan satu sumber kebenaran untuk data karyawan (`users`), sehingga cuti, absensi, dan laporan tidak memiliki data ganda. Stack dipertahankan; alasan dan batasannya ada di §1.3.

**MVP** adalah seluruh fitur bertanda "Ya" pada §4.1. Fitur di luar MVP ada di §4.3 dan tidak dikerjakan pada rilis pertama.

### 1.1 Kondisi awal vs kondisi target

| Aspek | Kondisi awal (repo) | Kondisi target (MVP) |
|---|---|---|
| Peran | 3 role string, RBAC per grup route (`routes/web.php:14-35`) | 3 role sama, ditambah pengecekan akun aktif di semua route terautentikasi |
| Karyawan | Tambah akun + aktif/nonaktif; belum ada edit/atasan eksplisit (`app/Http/Controllers/AdminController.php:14-27`) | CRUD karyawan, atasan langsung, jabatan, tanggal masuk/keluar, reset password |
| Absensi | Tidak ada | Check-in/out, koreksi HRD, rekap; terhubung ke cuti |
| Cuti | Sudah end-to-end, ada risiko race saldo (`app/Http/Controllers/PengajuanController.php:40-54`) | Alur sama, saldo dikunci dalam transaksi, pembatalan, unduh lampiran |
| Persetujuan | Dua tingkat berbasis role + divisi (`app/Models/PengajuanCuti.php:26-35`) | Dua tingkat berbasis atasan langsung (`users.atasan_id`), keputusan unik per level |
| Laporan | Cuti: filter + CSV + cetak (`app/Http/Controllers/LaporanController.php:10-32`) | Cuti + absensi; Atasan melihat tim, HRD melihat semua |
| Notifikasi | Daftar di dashboard, tanpa status baca (`database/migrations/0001_01_01_000000_create_users_table.php:49-51`) | Status baca, tautan ke objek, badge akurat |
| Keamanan | Hash, CSRF, lockout permanen, kredensial demo tampil (`login.blade.php:11`) | Lockout sementara, reset oleh HRD, kredensial demo dihapus, unduhan lampiran terotorisasi |
| Test/CI | Tidak ada | Test fitur alur kritis + CI (lihat §7, §9) |

### 1.2 Ruang lingkup

**Termasuk MVP:** master karyawan/divisi/jenis cuti/hari libur/saldo, autentikasi dan manajemen akun, absensi harian dan rekapnya, pengajuan–persetujuan–pembatalan cuti, lampiran, kalender, notifikasi dalam aplikasi, laporan cuti dan absensi (CSV/cetak), dashboard per peran.

**Tidak termasuk MVP:** penggajian, rekrutmen, penilaian kinerja, absensi biometrik/shift, aplikasi mobile native, email/push, PDF native, API publik, SSO, cuti lintas tahun, pengajuan cuti oleh akun HRD.

### 1.3 Keputusan stack

**Stack dipertahankan: PHP 8.2+, Laravel 11/12, Blade, CSS murni, session auth, MySQL 8/SQLite.** Alasan:

- Seluruh kode yang ada sudah Laravel/Blade dan lolos analisis tanpa temuan SQL injection atau mass assignment langsung dari request (`ANALISIS` §6.4). Menulis ulang menambah risiko tanpa manfaat produk.
- Kebutuhan aplikasi adalah CRUD dan alur persetujuan server-rendered; SPA/API terpisah tidak diperlukan dan akan menambah kompleksitas deployment.
- Tim sudah memiliki kode, istilah, dan pola di repo ini (`README:3`).
- Database relasional sudah menjadi sumber data tunggal; tidak perlu pindah engine.

Yang **ditambahkan** bukan penggantian framework: `composer.json` + lockfile, `config/`, `bootstrap/app.php`, `public/index.php`, `.env.example`, dan `tests/` agar repo bisa dijalankan serta diuji. Penambahan ini adalah kelengkapan scaffold, bukan migrasi teknologi.

## 2. Tujuan

### 2.1 Tujuan bisnis

| ID | Tujuan | Ukuran |
|---|---|---|
| B1 | Semua cuti karyawan dan atasan diproses lewat sistem, bukan kertas/chat | 100% pengajuan cuti karyawan/atasan tercatat di sistem pada kuartal pertama setelah rilis |
| B2 | Menghilangkan cuti melebihi saldo | 0 kasus over-quota per kuartal |
| B3 | Mempercepat persetujuan | Median waktu pengajuan→keputusan akhir ≤ 1 hari kerja |
| B4 | Menyediakan data kehadiran yang dapat dipertanggungjawabkan | Rekap absensi bulanan tersedia untuk 100% karyawan aktif |
| B5 | Mengurangi pekerjaan manual HRD | Waktu menyusun rekap bulanan turun menjadi ≤ 15 menit |

### 2.2 Tujuan produk

1. **Satu data karyawan** untuk login, absensi, cuti, dan laporan; tidak ada input ganda.
2. **Alur cuti yang dapat diaudit**: setiap keputusan menyimpan pemutus, level, waktu, dan catatan.
3. **Saldo yang benar**: kuota, terpakai, dan dalam proses selalu konsisten meski ada request bersamaan.
4. **Akses berbasis peran dan relasi**: Atasan hanya melihat timnya; HRD melihat seluruh organisasi; Karyawan hanya dirinya.
5. **Aksesibilitas dasar dan UI responsif** sesuai CSS yang sudah ada (`public/css/cutiku.css:5,13,50-51`).

### 2.3 Non-goals

- Menggantikan aplikasi payroll atau menghitung gaji dari absensi.
- Absensi berbasis perangkat biometrik, GPS, atau selfie.
- Rekrutmen, onboarding, penilaian kinerja, dan manajemen pelatihan.
- Aplikasi mobile native atau PWA offline.
- Integrasi email, WhatsApp, atau kalender eksternal pada MVP.

## 3. Peran dan Hak Akses

### 3.1 Definisi peran

| Peran (nilai `users.role`) | Deskripsi | Populasi |
|---|---|---|
| `karyawan` | Pegawai yang mengajukan cuti, mencatat absensi, melihat riwayat sendiri | Semua pegawai non-penyelia |
| `atasan` | Penyelia langsung yang menyetujui tingkat 1, memantau absensi dan cuti tim | Minimal satu per tim/divisi; ditunjuk HRD |
| `hrd` | Admin sistem: keputusan akhir cuti, master data, koreksi absensi, laporan global | Minimal satu akun aktif |

Atasan **juga** dapat mengajukan cuti (mewarisi hak Karyawan). Pengajuan Atasan melewati tingkat 1 dan langsung diputuskan HRD, sama seperti perilaku saat ini (`app/Http/Controllers/PengajuanController.php:55`; `app/Models/PengajuanCuti.php:31-33`). Akun HRD adalah akun administratif dan **tidak** mengajukan cuti atau absensi pada MVP; kebutuhan cuti staf HRD ditangani di luar sistem atau lewat akun `karyawan` terpisah (asumsi §9.3).

### 3.2 Matriks hak akses target

| Halaman/aksi | Karyawan | Atasan | HRD |
|---|---|---|---|
| Dashboard | ✓ (ringkasan sendiri) | ✓ (ringkasan sendiri + tim) | ✓ (ringkasan organisasi) |
| Profil & ubah password | ✓ | ✓ | ✓ |
| Ajukan cuti | ✓ | ✓ | — |
| Batalkan cuti (status `DIAJUKAN`) | ✓ milik sendiri | ✓ milik sendiri | — |
| Riwayat cuti | ✓ sendiri | ✓ sendiri + tim | ✓ semua |
| Unduh lampiran | ✓ milik sendiri | ✓ bawahan langsung | ✓ semua |
| Persetujuan cuti | — | ✓ tingkat 1 untuk bawahan langsung | ✓ tingkat 2/final untuk semua |
| Kalender cuti | — | ✓ divisi sendiri | ✓ semua divisi |
| Absensi check-in/out | ✓ | ✓ | — |
| Rekap absensi | ✓ sendiri | ✓ tim sendiri | ✓ semua + koreksi |
| Laporan cuti & absensi | — | ✓ tim sendiri | ✓ semua |
| Master karyawan/divisi | — | — | ✓ |
| Jenis cuti, hari libur, saldo | — | — | ✓ |
| Reset password/unlock akun | — | — | ✓ |
| Notifikasi | ✓ sendiri | ✓ sendiri | ✓ sendiri |

### 3.3 Aturan penegakan akses

1. **Server-side, bukan kosmetik.** Menu boleh disembunyikan (`resources/views/layouts/app.blade.php:5-7`), tetapi setiap route wajib memiliki middleware `auth` + `Peran` dan setiap query wajib dibatasi kepemilikan/relasi. Pola scoping yang sudah ada dipertahankan (`app/Models/PengajuanCuti.php:26-35`; `app/Http/Controllers/PersetujuanController.php:19`).
2. **Akun nonaktif ditolak di semua route terautentikasi.** Saat ini pengecekan `aktif` hanya ada di middleware `Peran` (`app/Http/Middleware/Peran.php:14`), sedangkan `/dashboard` hanya memakai `auth` (`routes/web.php:12`). Target: middleware global `EnsureUserIsActive` untuk semua route `auth`, sehingga sesi lama akun yang dinonaktifkan langsung berakhir.
3. **Atasan hanya untuk bawahan langsung.** Relasi target `users.atasan_id` menggantikan pencarian "atasan mana pun di divisi yang sama". Scoping query: `pengajuan.user.atasan_id = auth()->id()`.
4. **HRD tidak dapat menyetujui pengajuannya sendiri** dan akun HRD tidak memiliki route pengajuan. Larangan self-approval yang sudah ada dipertahankan (`app/Models/PengajuanCuti.php:28`).
5. **Aksi administratif dilindungi:** HRD tidak dapat menonaktifkan dirinya sendiri, menonaktifkan HRD aktif terakhir, atau menonaktifkan atasan yang masih memiliki bawahan; target `toggle` wajib memeriksa peran target dan relasi bawahan (`app/Http/Controllers/AdminController.php:23-27` saat ini menerima ID apa pun).
6. **Role dan status adalah domain tertutup.** Nilai divalidasi di FormRequest; nilai yang tidak dikenal ditolak, bukan disimpan sebagai string bebas (`ANALISIS` §6.2 V6).
7. **Jejak perubahan minimal:** keputusan cuti dicatat permanen di `persetujuan_cutis`; koreksi absensi menyimpan `dicatat_oleh`, `keterangan`, dan `updated_at`; koreksi saldo menyimpan alasan, pelaku, dan waktu. Audit log umum untuk seluruh perubahan master berada di luar MVP (§4.3).

## 4. Fitur

### 4.1 Daftar fitur MVP

Legenda status: **(a)** sudah ada di repo, **(b)** perlu dimodifikasi, **(c)** perlu dibangun baru. Status gabungan (mis. `(a)+(b)`) berarti sebagian alur sudah ada dan sebagian harus diubah/ditambah; rinciannya ada di kolom perilaku.

| ID | Modul/fitur | Status | MVP | Perilaku target dan bukti kondisi awal |
|---|---|---|---|---|
| F-01 | Login, logout, sesi | (a)+(b) | Ya | Pertahankan `Hash::check`, regenerasi sesi, throttle (`app/Http/Controllers/AuthController.php:13-38`; `routes/web.php:8`). Tambah lockout sementara 15 menit dan cek akun aktif di semua route. |
| F-02 | Profil & ubah password | (b)+(c) | Ya | Profil saat ini hanya untuk karyawan/atasan (`routes/web.php:14-15`) dan hanya baca. Target: semua peran melihat profil; pengguna dapat mengubah password dengan verifikasi password lama. |
| F-03 | Reset & unlock akun oleh HRD | (c) | Ya | HRD membuat password sementara, menandai `must_change_password`, dan membuka lockout. Menggantikan tautan "lupa password" yang saat ini hanya `alert` (`resources/views/login.blade.php:10`). |
| F-04 | Master karyawan | (b) | Ya | Tambah karyawan sudah ada (`app/Http/Controllers/AdminController.php:14-22`). Tambah: edit data, jabatan, atasan langsung, tanggal masuk/keluar, reset password, nonaktifkan dengan pengaman. |
| F-05 | Divisi & penunjukan atasan | (c) | Ya | Saat ini hanya edit `min_hadir` (`AdminController.php:28-32`); belum ada CRUD divisi atau penunjukan atasan eksplisit. Target: CRUD divisi (nama unik) dan penunjukan atasan per karyawan. |
| F-06 | Jenis cuti | (b) | Ya | Saat ini hanya `kuota` yang dapat diubah (`AdminController.php:36-42`). Target: CRUD penuh (`nama`, `kuota`, `wajib_lampiran`, `memotong_saldo`, `tahunan`, `aktif`) dengan validasi. |
| F-07 | Saldo cuti | (b) | Ya | Inisialisasi tahunan sudah ada (`AdminController.php:43-47`). Tambah koreksi saldo manual oleh HRD dengan alasan, pelaku, dan waktu koreksi terakhir; audit lengkap menyusul (§4.3). Cegah saldo ganda (unique sudah ada, `migration:35`). |
| F-08 | Pengajuan cuti | (a)+(b) | Ya | Validasi tanggal, tumpang tindih, hari kerja, aturan 12 bulan, lampiran, saldo sudah ada (`app/Http/Controllers/PengajuanController.php:19-44`). Target: cek dan reservasi saldo di dalam transaksi dengan lock, tolak jenis nonaktif, tolak cuti lintas tahun. |
| F-09 | Lampiran cuti | (b) | Ya | Unggah sudah ada (`PengajuanController.php:52`), tetapi tidak ada route unduh dan halaman hanya menampilkan nama file (`resources/views/persetujuan.blade.php:8`). Target: simpan privat + route unduh terotorisasi (pemilik, atasan langsung, HRD). |
| F-10 | Persetujuan berjenjang | (a)+(b) | Ya | Dua level, penolakan wajib catatan, update saldo, notifikasi sudah ada (`app/Http/Controllers/PersetujuanController.php:13-40`). Target: routing lewat `atasan_id`, unique keputusan per level, fallback HRD bila atasan belum ditetapkan. |
| F-11 | Pembatalan pengajuan | (c) | Ya | Belum ada status `DIBATALKAN`. Target: karyawan/atasan dapat membatalkan pengajuan miliknya selama status `DIAJUKAN` dan belum ada keputusan; saldo `dalam_proses` dilepas. |
| F-12 | Riwayat cuti | (a)+(b) | Ya | Riwayat sendiri sudah ada (`app/Http/Controllers/PengajuanController.php:63-66`); target: pagination, filter status/tahun, tautan lampiran, tampilan tim untuk Atasan. |
| F-13 | Kalender cuti | (a)+(b) | Ya | Kalender divisi sudah ada (`app/Http/Controllers/PersetujuanController.php:43-56`). Target: jumlah personel hadir per hari dihitung per `user_id` (bukan nama, agar karyawan bernama sama tidak dihitung sekali), user nonaktif dikecualikan, perbaikan N+1 (saat ini query per hari, `app/Models/Divisi.php:12-21`), dan navigasi bulan. |
| F-14 | Absensi harian | (c) | Ya | **Baru.** Check-in/check-out satu kali per hari, status `HADIR`, blokir hari libur/akhir pekan dan tanggal cuti disetujui. |
| F-15 | Koreksi absensi | (c) | Ya | **Baru.** HRD dapat menambah/mengubah catatan absensi (HADIR, IZIN, SAKIT, DINAS_LUAR) dengan alasan; `ALPHA` tetap status turunan, bukan input. |
| F-16 | Rekap absensi | (c) | Ya | **Baru.** Ringkasan bulanan per karyawan/divisi; status CUTI diturunkan dari cuti disetujui, ALPHA dari hari kerja tanpa catatan. |
| F-17 | Laporan cuti & absensi | (a)+(b)+(c) | Ya | Laporan cuti + CSV + cetak sudah ada (`app/Http/Controllers/LaporanController.php:10-32`; `resources/views/laporan.blade.php:14`). Target: laporan absensi, cakupan tim untuk Atasan, filter dan pagination, serta total hari dihitung dari irisan periode. |
| F-18 | Notifikasi dalam aplikasi | (b) | Ya | Tabel dan daftar dashboard sudah ada (`migration:49-51`; `resources/views/layouts/app.blade.php:8`). Target: status baca, tandai semua dibaca, tautan ke pengajuan, badge hanya yang belum dibaca. |
| F-19 | Hari libur | (b) | Ya | Hanya data seed (`database/seeders/DatabaseSeeder.php:19-20`), belum ada UI. Target: CRUD hari libur oleh HRD; tanggal unik. |
| F-20 | Dashboard per peran | (a)+(b) | Ya | Sudah ada (`app/Http/Controllers/AuthController.php:40-52`). Target: tambah widget absensi hari ini dan antrean persetujuan. |
| F-21 | Audit log umum | (c) | Tidak | Belum ada. Dicatat sebagai kebutuhan rilis berikutnya; MVP memakai `persetujuan_cutis`, `absensis.dicatat_oleh`, dan metadata koreksi pada `saldo_cutis`. |
| F-22 | Ekspor PDF native | (c) | Tidak | Saat ini hanya `window.print()` (`laporan.blade.php:14`) dan CSV. PDF native ditunda; cetak browser mencukupi MVP. |
| F-23 | Notifikasi email/push | (c) | Tidak | Tidak ada infrastruktur email di repo. Ditunda sampai ada SMTP/queue. |
| F-24 | API publik / mobile | (c) | Tidak | Aplikasi server-rendered; tidak ada kebutuhan terverifikasi. |
| F-25 | Cuti lintas tahun | (b) | Tidak | Saat ini seluruh hari dibebankan ke tahun tanggal mulai (`PengajuanController.php:40-44`). MVP menolak pengajuan lintas tahun; pemecahan saldo per tahun ditunda. |

### 4.2 Ketentuan fungsional tambahan

**F-14 Absensi.**
- Satu baris per karyawan per tanggal; `UNIQUE(user_id, tanggal)`.
- Check-in hanya pada hari kerja (Senin–Jumat, bukan `hari_liburs`) dan bila tidak ada cuti `DISETUJUI` pada tanggal tersebut; cuti yang masih menunggu (`DIAJUKAN`/`DISETUJUI_ATASAN`) belum memblokir.
- Check-out hanya setelah check-in dan sebelum pergantian hari.
- Karyawan dapat melihat rekap dirinya; Atasan melihat tim langsung; HRD melihat semua.
- Koreksi HRD wajib menyertakan alasan dan identitas pencatat (`dicatat_oleh`).
- Status `HADIR` wajib memiliki `jam_masuk`; untuk status `IZIN`, `SAKIT`, `DINAS_LUAR`, jam masuk/keluar boleh kosong dan jam yang tidak relevan dikosongkan.

**F-15/F-16 Integrasi cuti–absensi.**
- Cuti yang disetujui **tidak** menulis baris absensi. Rekap menghitung tanggal cuti sebagai `CUTI` dengan join ke `pengajuan_cutis` berstatus `DISETUJUI`.
- Hari kerja yang sudah lewat, tanpa baris absensi, dan tanpa cuti disetujui dihitung `ALPHA` pada rekap.
- Hari sebelum `tanggal_masuk`, setelah `tanggal_keluar`, akhir pekan, dan hari libur tidak dihitung sebagai `ALPHA`.
- Bila ada baris absensi `HADIR` pada tanggal cuti disetujui, rekap menandainya sebagai **konflik** untuk ditinjau HRD; cuti tetap dihitung sebagai `CUTI` (cuti menang) dan konflik dihitung terpisah.
- Status absensi yang disimpan hanya `HADIR`, `IZIN`, `SAKIT`, `DINAS_LUAR`; `CUTI` dan `ALPHA` adalah status turunan.

**F-03 Reset password.**
- HRD memilih karyawan → sistem membuat password sementara acak → ditampilkan sekali kepada HRD → `must_change_password = true`.
- Pengguna dengan `must_change_password = true` hanya dapat membuka halaman ubah password sampai password diganti.
- Tidak ada email reset pada MVP; tabel `password_reset_tokens` dihapus dari skema target (§6.5).

**F-11 Pembatalan.**
- Hanya dari status `DIAJUKAN` dan belum ada baris `persetujuan_cutis`.
- Transisi atomik: status → `DIBATALKAN`, `dalam_proses` dikurangi sebesar `jumlah_hari`, notifikasi ke atasan/HRD bila perlu.
- Setelah `DISETUJUI_ATASAN`, pembatalan tidak tersedia pada MVP; HRD dapat menolak (yang melepas saldo) atau menangani di luar sistem.

**F-08 Aturan pengajuan.**
- `mulai` dan `selesai` wajib berada pada tahun kalender yang sama; jika tidak, tolak dengan pesan "Cuti lintas tahun belum didukung".
- Tanggal mulai tidak boleh di masa lalu; `selesai >= mulai`; minimal satu hari kerja.
- Tidak boleh tumpang tindih dengan pengajuan lain berstatus `DIAJUKAN`, `DISETUJUI_ATASAN`, atau `DISETUJUI` milik user yang sama.
- Jenis cuti harus `aktif`.
- Cuti tahunan hanya boleh bila `tanggal_masuk` terisi dan selisihnya dengan tanggal mulai minimal 12 bulan; jika kosong, ditolak.
- Lampiran wajib bila `jenis_cutis.wajib_lampiran`; maksimal 5 MB; format PDF/JPG/PNG.
- Saldo dicek dan direservasi di dalam satu transaksi dengan lock per user (`lockForUpdate` pada baris `users` + baris `saldo_cutis`), sehingga dua request bersamaan tidak dapat melewati kuota.

### 4.3 Fitur di luar MVP

| Fitur | Alasan ditunda |
|---|---|
| Audit log umum | Jejak keputusan sudah ada; audit seluruh CRUD ditunda agar scope rilis pertama terkendali |
| PDF native | Cetak browser + CSV sudah memenuhi kebutuhan rekap |
| Email/push notification | Belum ada SMTP/queue dan tidak diminta untuk MVP |
| API publik/mobile app | Belum ada konsumen; UI web responsif cukup |
| Cuti lintas tahun | Butuh pemecahan saldo per tahun; sementara ditolak eksplisit |
| Edit pengajuan setelah dikirim | MVP memakai batalkan (selama `DIAJUKAN`) lalu ajukan ulang; edit langsung menambah kompleksitas audit |
| Pengajuan cuti oleh HRD | Tidak ada approver keempat; perlu kebijakan terpisah |
| Shift, lembur, absensi biometrik/GPS | Kompleksitas perangkat keras dan aturan kerja belum tersedia |
| Payroll, rekrutmen, penilaian kinerja | Di luar tujuan sistem cuti/absensi |
| Multi-perusahaan/multi-cabang | Satu organisasi pada MVP |
| SSO/LDAP | Autentikasi lokal sudah memadai |

## 5. Alur Utama

### 5.1 Login dan sesi

**Prasyarat:** akun ada, `aktif = true`, dan tidak sedang terkunci.

1. Pengguna membuka `GET /login`; bila sudah login diarahkan ke dashboard (`app/Http/Controllers/AuthController.php:10`).
2. Sistem membatasi percobaan per IP dengan `throttle:30,1` (`routes/web.php:8`).
3. Pengguna mengirim `username` + `password`; sistem memvalidasi keduanya wajib diisi (`AuthController.php:15-16`).
4. Sistem mencari user, menolak akun tidak ada/nonaktif dengan pesan generik, lalu memeriksa `Hash::check` (`AuthController.php:17-20`).
5. Jika salah: `percobaan_gagal` bertambah; pada 5 kegagalan akun dikunci **15 menit** (`terkunci_sampai`), bukan dinonaktifkan permanen seperti saat ini (`AuthController.php:21-25`). HRD dapat membuka kunci lebih cepat.
6. Jika benar: counter direset, `Auth::login`, sesi diregenerasi (`AuthController.php:28-30`), lalu redirect: `must_change_password` → halaman ubah password; selain itu → `/dashboard`.
7. Logout: `Auth::logout`, invalidasi sesi, regenerasi token (`AuthController.php:34-38`).

**Alur alternatif:** akun dinonaktifkan saat sesi berjalan → request berikutnya ditolak middleware aktif dan sesi diakhiri (target; saat ini hanya route ber-`Peran` yang memeriksa, `app/Http/Middleware/Peran.php:14`).

### 5.2 Alur cuti berjenjang Karyawan → Atasan → HRD

**Aktor:** Karyawan (pengaju), Atasan (pemutus level 1), HRD (pemutus final).

**Prasyarat:**
- Pengaju aktif, berperan `karyawan` atau `atasan`.
- Jenis cuti aktif dan saldo tahun berjalan tersedia.
- Atasan langsung sudah ditetapkan dan aktif (`users.atasan_id`) atau pengaju berperan `atasan`/tidak punya atasan aktif sehingga langsung ke HRD.

**Alur utama:**

1. **Pengajuan.** Karyawan membuka `/ajukan`; sistem menampilkan jenis cuti aktif, sisa saldo tahun berjalan, dan tanggal cuti yang sudah diajukan/disetujui (`app/Http/Controllers/PengajuanController.php:10-14`).
2. **Validasi input.** Sistem menolak: tanggal kosong/terbalik, tanggal mulai lampau, lintas tahun, tumpang tindih, jenis tidak aktif, lampiran wajib yang tidak ada, dan cuti tahunan sebelum 12 bulan masa kerja (`PengajuanController.php:19-44`; aturan 12 bulan di `:36-37`).
3. **Reservasi saldo (atomik).** Dalam satu transaksi: kunci baris user, ulangi cek tumpang tindih, hitung hari kerja, kunci baris `saldo_cutis`, hitung `tersedia = kuota - terpakai - dalam_proses`; bila kurang → rollback dengan pesan. Bila cukup → `dalam_proses += jumlah_hari`, simpan pengajuan `DIAJUKAN`, simpan notifikasi ke pemutus, commit (`PengajuanController.php:48-58`; target menambahkan lock yang saat ini belum ada, `ANALISIS` §6.1 S2).
4. **Routing pemutus.**
   - Karyawan dengan `atasan_id` terisi dan atasannya aktif → pemutus level 1 = atasan tersebut; status tetap `DIAJUKAN`.
   - Atasan nonaktif diperlakukan seperti tidak punya atasan → langsung HRD.
   - Atasan yang mengajukan, atau karyawan tanpa `atasan_id` → langsung HRD (jalur tanpa level 1); status tetap `DIAJUKAN` dan antrean HRD mendeteksinya dari role pengaju atau `atasan_id` yang kosong. Saat HRD memutuskan, baris `persetujuan_cutis` disimpan dengan `level = 2`.
5. **Antrean Atasan.** Atasan membuka `/persetujuan`; query hanya menampilkan `DIAJUKAN` milik bawahan langsung yang berrole `karyawan` (`pengajuan.user.atasan_id = auth()->id()`), bukan seluruh divisi seperti saat ini (`app/Models/PengajuanCuti.php:29-30`). Pengajuan milik atasan tetap langsung ke HRD. Detail menampilkan jumlah hari, sisa saldo, personel hadir, cuti bersamaan, dan lampiran.
6. **Keputusan Atasan.**
   - **Setujui:** dalam transaksi, kunci pengajuan, pastikan masih `DIAJUKAN`, simpan `persetujuan_cutis` level 1 (`keputusan = DISETUJUI`, `catatan` opsional), ubah status → `DISETUJUI_ATASAN`, kirim notifikasi ke HRD, commit.
   - **Tolak:** catatan wajib; simpan keputusan level 1 `DITOLAK`, ubah status → `DITOLAK`, lepaskan `dalam_proses`, notifikasi ke karyawan, commit (`app/Http/Controllers/PersetujuanController.php:16-28`).
7. **Antrean HRD.** HRD melihat `DISETUJUI_ATASAN` dari semua karyawan **dan** `DIAJUKAN` dari pengaju berrole `atasan` atau dari karyawan yang tidak punya atasan aktif (`atasan_id` NULL atau atasannya nonaktif). Pola saat ini ada di `PengajuanCuti.php:31-33`, disesuaikan dengan `atasan_id`. HRD dapat melihat seluruh riwayat persetujuan level 1 dan lampiran.
8. **Keputusan HRD (final).**
   - **Setujui:** kunci pengajuan, pastikan status `DISETUJUI_ATASAN` (atau `DIAJUKAN` untuk jalur langsung), simpan keputusan level 2, ubah status → `DISETUJUI`, pindahkan saldo `dalam_proses → terpakai` sebesar `jumlah_hari`, notifikasi ke karyawan dan atasan, commit (`PersetujuanController.php:20-38`).
   - **Tolak:** catatan wajib; status → `DITOLAK`, lepaskan `dalam_proses`, notifikasi, commit.
9. **Pasca-keputusan.** Pengajuan `DISETUJUI` tampil di riwayat, kalender, laporan cuti, dan rekap absensi sebagai `CUTI`. Check-in pada tanggal tersebut ditolak. Pengajuan `DITOLAK`/`DIBATALKAN` tidak memblokir absensi.

**Alur alternatif:**

| Kode | Kondisi | Perilaku |
|---|---|---|
| A1 | Saldo tidak cukup | Transaksi rollback; pesan menyebut sisa saldo; tidak ada baris pengajuan/notifikasi |
| A2 | Tumpang tindih | Ditolak di validasi dan dicek ulang di dalam transaksi; pesan menyebut rentang yang bentrok |
| A3 | Lampiran wajib tidak ada / > 5 MB / format salah | Ditolak sebelum transaksi; file tidak disimpan |
| A4 | Atasan belum ditetapkan | Pengajuan langsung ke HRD (jalur tanpa level 1); tidak menggantung |
| A5 | Atasan mengajukan cuti | Langsung ke HRD; tidak ada keputusan level 1 |
| A6 | Karyawan membatalkan saat `DIAJUKAN` | Status → `DIBATALKAN`, saldo dilepas, notifikasi ke pemutus |
| A7 | Dua pemutus memproses bersamaan | `lockForUpdate` + cek status + unique `(pengajuan_cuti_id, level)`; yang kalah mendapat pesan "sudah diproses" |
| A8 | Akun dinonaktifkan di tengah alur | Request ditolak middleware aktif; pengajuan tetap di antrean dan dapat diproses HRD |
| A9 | Baris saldo tidak ada (mis. tahun baru) | Transaksi gagal dengan pesan "saldo belum diinisialisasi"; HRD harus menjalankan inisialisasi |

**Transisi status:**

| Status | Arti | Transisi berikutnya |
|---|---|---|
| `DIAJUKAN` | Menunggu Atasan atau HRD (jalur langsung) | `DISETUJUI_ATASAN`, `DISETUJUI`, `DITOLAK`, `DIBATALKAN` |
| `DISETUJUI_ATASAN` | Lolos level 1, menunggu HRD | `DISETUJUI`, `DITOLAK` |
| `DISETUJUI` | Final disetujui; saldo terpakai | — (terminal) |
| `DITOLAK` | Ditolak Atasan/HRD; saldo dilepas | — (terminal) |
| `DIBATALKAN` | Dibatalkan pengaju sebelum keputusan | — (terminal) |

```mermaid
stateDiagram-v2
    [*] --> DIAJUKAN: Karyawan mengirim (saldo direservasi)
    DIAJUKAN --> DISETUJUI_ATASAN: Atasan setuju (level 1)
    DIAJUKAN --> DISETUJUI: HRD setuju (jalur atasan/tanpa atasan)
    DIAJUKAN --> DITOLAK: Atasan/HRD tolak (saldo dilepas)
    DIAJUKAN --> DIBATALKAN: Pengaju batalkan (saldo dilepas)
    DISETUJUI_ATASAN --> DISETUJUI: HRD setuju (final, saldo terpakai)
    DISETUJUI_ATASAN --> DITOLAK: HRD tolak (saldo dilepas)
    DISETUJUI --> [*]
    DITOLAK --> [*]
    DIBATALKAN --> [*]
```

### 5.3 Alur absensi harian

**Check-in:**
1. Karyawan/Atasan membuka `/absensi`; sistem menampilkan status hari ini dan riwayat singkat.
2. Sistem menolak check-in bila: hari Sabtu/Minggu, tanggal ada di `hari_liburs`, sudah check-in, atau ada cuti `DISETUJUI` pada tanggal tersebut.
3. Check-in menyimpan `user_id`, `tanggal = hari ini`, `jam_masuk`, `status = HADIR`, `dicatat_oleh = user_id`.

**Check-out:**
1. Tombol check-out hanya aktif bila sudah check-in dan belum check-out.
2. Sistem menyimpan `jam_keluar`; menolak jam keluar lebih kecil dari jam masuk.

**Koreksi HRD:**
1. HRD memfilter karyawan/tanggal → memilih "Tambah/Koreksi".
2. HRD mengisi status (`HADIR`, `IZIN`, `SAKIT`, `DINAS_LUAR`), jam (opsional), alasan, dan `dicatat_oleh = HRD`.
3. Perubahan disimpan pada baris `(user_id, tanggal)` yang sama (upsert), maksimal satu baris per hari.

**Rekap:**
1. Untuk setiap hari kerja dalam periode: bila ada cuti `DISETUJUI` → `CUTI`; bila ada baris absensi → status baris; bila tidak ada dan tanggal sudah lewat → `ALPHA`; bila tanggal futuro → kosong.
2. Bila baris `HADIR` bertepatan dengan cuti `DISETUJUI` → tampilkan `CUTI` + tanda konflik; HRD menindaklanjuti.
3. Rekap dapat difilter bulan/divisi/karyawan dan diekspor CSV.

### 5.4 Alur administrasi karyawan (HRD)

1. HRD membuka `/admin/karyawan` → daftar karyawan dengan filter divisi/status/role.
2. **Tambah:** isi nama, username, NIK, email (opsional), role, divisi, atasan langsung, jabatan, tanggal masuk, password awal. Sistem membuat baris `users` + saldo tahun berjalan dan tahun depan (pola `AdminController.php:14-22`), dengan `must_change_password = true`.
3. **Edit:** ubah data non-kritis; perubahan role/divisi/atasan langsung memengaruhi routing pengajuan baru dan pengajuan `DIAJUKAN` yang belum diputuskan; keputusan yang sudah tercatat tidak berubah. Waktu perubahan terlihat dari `updated_at`.
4. **Nonaktifkan:** tidak boleh untuk diri sendiri, HRD aktif terakhir, atau atasan yang masih memiliki bawahan; `aktif = false`, sesi pengguna dihentikan, riwayat tetap tersimpan.
5. **Reset password/unlock:** HRD menghasilkan password sementara atau membuka `terkunci_sampai`.
6. **Divisi:** CRUD nama + `min_hadir`; divisi yang masih memiliki karyawan tidak dapat dihapus.
7. **Jenis cuti:** CRUD seluruh atribut; jenis yang sudah dipakai tidak dihapus, hanya dinonaktifkan (`aktif = false`). Perubahan `kuota` berlaku untuk saldo yang dibuat setelahnya; saldo berjalan dikoreksi manual bila diperlukan (pola saat ini, `app/Http/Controllers/AdminController.php:41`).
8. **Hari libur:** CRUD tanggal + keterangan; tanggal unik.
9. **Saldo:** inisialisasi massal per tahun; koreksi manual per karyawan dengan alasan wajib. Koreksi hanya boleh mengubah `kuota` dan/atau `terpakai`; `dalam_proses` dikelola sistem dan tidak dapat diedit manual.

### 5.5 Alur pelaporan

1. **Karyawan** tidak memiliki halaman laporan; data dirinya tersedia di riwayat cuti dan rekap absensi.
2. **Atasan** membuka laporan cuti/absensi tim; query dibatasi `users.atasan_id = auth()->id()`. Filter: periode, status, jenis, karyawan.
3. **HRD** membuka laporan global; filter: periode, divisi, status, jenis, karyawan. Ringkasan per divisi + rincian.
4. **Ekspor:** CSV diunduh langsung; cetak memakai stylesheet cetak. Nama file memuat periode.
5. **Konsistensi:** total hari cuti di laporan dihitung dari irisan hari kerja pengajuan dengan periode filter, bukan total `jumlah_hari` pengajuan penuh; total absensi = HADIR + IZIN + SAKIT + DINAS_LUAR + CUTI + ALPHA.

### 5.6 Matriks akses per langkah alur cuti

| Langkah | Karyawan | Atasan | HRD |
|---|---|---|---|
| Membuat pengajuan | ✓ diri sendiri | ✓ diri sendiri | — |
| Melihat detail pengajuan | ✓ milik sendiri | ✓ bawahan langsung | ✓ semua |
| Keputusan level 1 | — | ✓ hanya bawahan langsung | — |
| Keputusan level 2/final | — | — | ✓ semua kecuali milik sendiri |
| Membatalkan | ✓ milik sendiri, status `DIAJUKAN` | ✓ milik sendiri, status `DIAJUKAN` | — |
| Mengunduh lampiran | ✓ milik sendiri | ✓ bawahan langsung | ✓ semua |

## 6. Desain Database

### 6.1 Konvensi

- **Produksi:** MySQL 8.0+ (InnoDB, `utf8mb4`, `utf8mb4_unicode_ci`). **Pengembangan/test:** SQLite 3, sesuai `README:11`.
- **Nama tabel** plural snake_case; **model** singular PascalCase; **foreign key** `<tabel>_id`. Mengikuti konvensi Laravel dan kode saat ini.
- **Primary key:** `BIGINT UNSIGNED AUTO_INCREMENT`, kolom `id`.
- **Timestamp:** `created_at`/`updated_at` nullable (bawaan `timestamps()`), kecuali `sessions` (bawaan Laravel tanpa timestamps) dan `hari_liburs` yang timestamps-nya ditambahkan pada target.
- **FK:** `BIGINT UNSIGNED`; aksi default `RESTRICT`, kecuali disebutkan lain.
- **Status/role** disimpan sebagai `VARCHAR` (bukan `ENUM`) agar portabel SQLite/MySQL; domain ditegakkan di FormRequest dan daftar konstanta model. Ini mempertahankan konvensi yang ada (`database/migrations/0001_01_01_000000_create_users_table.php:14,43`).
- **Tanpa soft delete.** Penghapusan data master yang sudah dipakai diganti status `aktif = false`; riwayat cuti/absensi tidak boleh hilang.
- **Satu database** untuk seluruh modul. Tidak ada tabel karyawan terpisah: `users` adalah satu-satunya identitas karyawan, dan absensi/cuti/persetujuan/notifikasi mengacu ke `users.id`.
- **Zona waktu aplikasi:** `Asia/Jakarta`; tanggal absensi dihitung dari waktu lokal aplikasi, bukan UTC.

### 6.2 Ringkasan tabel target

| # | Tabel | Status | Fungsi |
|---|---|---|---|
| 1 | `divisis` | dipertahankan, nama unik | Unit organisasi |
| 2 | `users` | dimodifikasi | Identitas karyawan, role, atasan langsung, status akun |
| 3 | `absensis` | **baru** | Catatan kehadiran harian |
| 4 | `jenis_cutis` | dipertahankan, nama unik | Master jenis cuti dan kuota |
| 5 | `saldo_cutis` | dipertahankan | Saldo per karyawan/jenis/tahun |
| 6 | `hari_liburs` | dimodifikasi (timestamps) | Kalender hari libur |
| 7 | `pengajuan_cutis` | dimodifikasi | Pengajuan cuti dan statusnya |
| 8 | `persetujuan_cutis` | dimodifikasi (unique) | Jejak keputusan per level |
| 9 | `notifikasis` | dimodifikasi | Notifikasi dalam aplikasi |
| 10 | `sessions` | dipertahankan | Sesi login (driver database) |

Tabel `password_reset_tokens` **dihapus** karena tidak terpakai (`ANALISIS` §3.1; `users.email` tidak ada pada skema lama) dan reset password dilakukan HRD. Tabel framework lain (`cache`, `jobs`, `failed_jobs`) tidak dibuat pada MVP karena cache memakai file dan queue berjalan `sync`.

### 6.3 Detail kolom

#### 6.3.1 `divisis`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | auto | PK |
| `nama` | VARCHAR(255) | tidak | — | **UNIQUE** (baru); panjang mengikuti kolom lama |
| `min_hadir` | TINYINT UNSIGNED | tidak | 2 | Minimum personel hadir; dipakai peringatan pengajuan |
| `created_at` | TIMESTAMP | ya | NULL | — |
| `updated_at` | TIMESTAMP | ya | NULL | — |

Atasan divisi **tidak** disimpan di tabel ini; atasan per karyawan ada di `users.atasan_id` agar satu divisi dapat memiliki lebih dari satu penyelia dan routing tetap per orang. Perubahan dari skema lama: unique `nama` (`migration:9-11`).

#### 6.3.2 `users`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | auto | PK |
| `name` | VARCHAR(255) | tidak | — | Nama lengkap |
| `username` | VARCHAR(255) | tidak | — | **UNIQUE**, untuk login; panjang mengikuti kolom lama |
| `email` | VARCHAR(255) | ya | NULL | **UNIQUE**; kontak, belum dipakai email otomatis |
| `nik` | VARCHAR(255) | ya | NULL | **UNIQUE**; nomor induk karyawan; panjang mengikuti kolom lama |
| `password` | VARCHAR(255) | tidak | — | Hash (cast `hashed`, `app/Models/User.php:10`) |
| `role` | VARCHAR(255) | tidak | `karyawan` | Domain: `karyawan`, `atasan`, `hrd`; panjang mengikuti kolom lama |
| `divisi_id` | BIGINT UNSIGNED | ya | NULL | FK → `divisis.id`, `RESTRICT` |
| `atasan_id` | BIGINT UNSIGNED | ya | NULL | **BARU** FK → `users.id`, `SET NULL`; penyelia langsung |
| `jabatan` | VARCHAR(100) | ya | NULL | **BARU**; jabatan fungsional |
| `tanggal_masuk` | DATE | ya | NULL | Dasar aturan 12 bulan cuti tahunan |
| `tanggal_keluar` | DATE | ya | NULL | **BARU**; diisi saat karyawan keluar |
| `aktif` | BOOLEAN | tidak | true | Akun dapat login |
| `must_change_password` | BOOLEAN | tidak | false | **BARU**; paksa ganti password |
| `percobaan_gagal` | TINYINT UNSIGNED | tidak | 0 | Counter login gagal |
| `terkunci_sampai` | TIMESTAMP | ya | NULL | **BARU**; lockout sementara |
| `remember_token` | VARCHAR(100) | ya | NULL | Dipertahankan; belum dipakai |
| `created_at` | TIMESTAMP | ya | NULL | — |
| `updated_at` | TIMESTAMP | ya | NULL | — |

Index: `role`, `divisi_id`, `atasan_id`, `aktif`, `(atasan_id, aktif)`. Aturan aplikasi: `atasan_id ≠ id`; atasan harus `role = atasan` dan `aktif = true`; rantai atasan tidak boleh membentuk siklus; atasan yang masih memiliki bawahan tidak dapat dinonaktifkan atau diturunkan role-nya sampai semua bawahan dipindahkan; minimal satu HRD aktif harus tersisa.

#### 6.3.3 `absensis` (baru)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | auto | PK |
| `user_id` | BIGINT UNSIGNED | tidak | — | FK → `users.id`, `CASCADE` |
| `tanggal` | DATE | tidak | — | Tanggal lokal |
| `jam_masuk` | TIME | ya | NULL | Diisi saat check-in |
| `jam_keluar` | TIME | ya | NULL | Diisi saat check-out |
| `status` | VARCHAR(20) | tidak | `HADIR` | Domain: `HADIR`, `IZIN`, `SAKIT`, `DINAS_LUAR` |
| `keterangan` | VARCHAR(255) | ya | NULL | Alasan izin/sakit/koreksi |
| `dicatat_oleh` | BIGINT UNSIGNED | ya | NULL | FK → `users.id`, `SET NULL`; pengisi (self/HRD) |
| `created_at` | TIMESTAMP | ya | NULL | — |
| `updated_at` | TIMESTAMP | ya | NULL | — |

Constraint: **UNIQUE (`user_id`, `tanggal`)**; index `tanggal`, `(user_id, tanggal)` (tercakup unique), `dicatat_oleh`. `CUTI` dan `ALPHA` **tidak** disimpan; dihitung saat rekap (§4.2, §5.3).

#### 6.3.4 `jenis_cutis`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | auto | PK |
| `nama` | VARCHAR(255) | tidak | — | **UNIQUE** (baru); panjang mengikuti kolom lama |
| `kuota` | SMALLINT UNSIGNED | tidak | 0 | Kuota hari per tahun |
| `wajib_lampiran` | BOOLEAN | tidak | false | Wajib unggah bukti |
| `memotong_saldo` | BOOLEAN | tidak | true | Apakah mengurangi saldo |
| `tahunan` | BOOLEAN | tidak | false | Tunduk aturan 12 bulan |
| `aktif` | BOOLEAN | tidak | true | Hanya jenis aktif yang dapat dipilih |
| `created_at` | TIMESTAMP | ya | NULL | — |
| `updated_at` | TIMESTAMP | ya | NULL | — |

#### 6.3.5 `saldo_cutis`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | auto | PK |
| `user_id` | BIGINT UNSIGNED | tidak | — | FK → `users.id`, `CASCADE` |
| `jenis_cuti_id` | BIGINT UNSIGNED | tidak | — | FK → `jenis_cutis.id`, `RESTRICT` |
| `tahun` | SMALLINT UNSIGNED | tidak | — | Tahun kalender |
| `kuota` | SMALLINT UNSIGNED | tidak | — | Kuota efektif tahun itu |
| `terpakai` | SMALLINT UNSIGNED | tidak | 0 | Hari cuti final |
| `dalam_proses` | SMALLINT UNSIGNED | tidak | 0 | Hari cuti yang menunggu keputusan |
| `alasan_koreksi` | VARCHAR(255) | ya | NULL | **BARU**; alasan koreksi manual terakhir |
| `dikoreksi_oleh` | BIGINT UNSIGNED | ya | NULL | **BARU** FK → `users.id`, `SET NULL`; HRD yang mengoreksi |
| `dikoreksi_pada` | TIMESTAMP | ya | NULL | **BARU**; waktu koreksi terakhir |
| `created_at` | TIMESTAMP | ya | NULL | — |
| `updated_at` | TIMESTAMP | ya | NULL | — |

Constraint: **UNIQUE (`user_id`, `jenis_cuti_id`, `tahun`)** (sudah ada, `migration:35`). Invariant aplikasi: `terpakai + dalam_proses ≤ kuota`; semua perubahan dilakukan dalam transaksi dengan `lockForUpdate`. Metadata koreksi hanya menyimpan koreksi terakhir; riwayat lengkap koreksi belum disimpan pada MVP (audit log menyusul).

#### 6.3.6 `hari_liburs`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | auto | PK |
| `tanggal` | DATE | tidak | — | **UNIQUE** |
| `keterangan` | VARCHAR(255) | ya | NULL | Nama hari libur |
| `created_at` | TIMESTAMP | ya | NULL | **BARU** |
| `updated_at` | TIMESTAMP | ya | NULL | **BARU** |

#### 6.3.7 `pengajuan_cutis`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | auto | PK |
| `user_id` | BIGINT UNSIGNED | tidak | — | FK → `users.id`, `RESTRICT` |
| `jenis_cuti_id` | BIGINT UNSIGNED | tidak | — | FK → `jenis_cutis.id`, `RESTRICT` |
| `mulai` | DATE | tidak | — | Tanggal mulai |
| `selesai` | DATE | tidak | — | Tanggal selesai, harus ≥ `mulai`, tahun sama |
| `jumlah_hari` | SMALLINT UNSIGNED | tidak | — | Hari kerja efektif (tanpa akhir pekan/libur) |
| `alasan` | TEXT | tidak | — | Alasan pengajuan |
| `status` | VARCHAR(255) | tidak | `DIAJUKAN` | Domain: `DIAJUKAN`, `DISETUJUI_ATASAN`, `DISETUJUI`, `DITOLAK`, `DIBATALKAN`; panjang mengikuti kolom lama |
| `lampiran_path` | VARCHAR(255) | ya | NULL | Path privat, bukan URL publik |
| `dibatalkan_pada` | TIMESTAMP | ya | NULL | **BARU**; waktu pembatalan |
| `created_at` | TIMESTAMP | ya | NULL | — |
| `updated_at` | TIMESTAMP | ya | NULL | — |

Index: `(user_id, status)`, `status`, `(mulai, selesai)`, `jenis_cuti_id`.

#### 6.3.8 `persetujuan_cutis`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | auto | PK |
| `pengajuan_cuti_id` | BIGINT UNSIGNED | tidak | — | FK → `pengajuan_cutis.id`, `CASCADE` |
| `user_id` | BIGINT UNSIGNED | tidak | — | FK → `users.id`, `RESTRICT`; pemutus |
| `level` | TINYINT UNSIGNED | tidak | — | `1` = atasan, `2` = HRD |
| `keputusan` | VARCHAR(255) | tidak | — | Domain: `DISETUJUI`, `DITOLAK`; panjang mengikuti kolom lama |
| `catatan` | TEXT | ya | NULL | Wajib saat menolak |
| `created_at` | TIMESTAMP | ya | NULL | Waktu keputusan |
| `updated_at` | TIMESTAMP | ya | NULL | — |

Constraint: **UNIQUE (`pengajuan_cuti_id`, `level`)** (baru); index `user_id`, `keputusan`. Baris keputusan tidak diubah setelah dibuat.

#### 6.3.9 `notifikasis`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | auto | PK |
| `user_id` | BIGINT UNSIGNED | tidak | — | FK → `users.id`, `CASCADE`; penerima |
| `pengajuan_cuti_id` | BIGINT UNSIGNED | ya | NULL | **BARU** FK → `pengajuan_cutis.id`, `SET NULL`; tautan objek |
| `teks` | VARCHAR(255) | tidak | — | Isi notifikasi |
| `dibaca_pada` | TIMESTAMP | ya | NULL | **BARU**; NULL = belum dibaca |
| `created_at` | TIMESTAMP | ya | NULL | — |
| `updated_at` | TIMESTAMP | ya | NULL | — |

Index: `(user_id, dibaca_pada)`, `created_at`.

#### 6.3.10 `sessions`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | VARCHAR(255) | tidak | — | PK |
| `user_id` | BIGINT UNSIGNED | ya | NULL | Index; tanpa FK (bawaan Laravel) |
| `ip_address` | VARCHAR(45) | ya | NULL | — |
| `user_agent` | TEXT | ya | NULL | — |
| `payload` | LONGTEXT | tidak | — | Data sesi |
| `last_activity` | INT | tidak | — | Unix timestamp; index |

### 6.4 ERD target

Kolom lengkap ada di §6.3; ERD menampilkan kunci dan kolom domain utama.

```mermaid
erDiagram
    DIVISIS |o--o{ USERS : "divisi_id (opsional)"
    USERS |o--o{ USERS : "atasan_id (opsional)"
    USERS ||--o{ ABSENSIS : "user_id"
    USERS |o--o{ ABSENSIS : "dicatat_oleh (opsional)"
    USERS ||--o{ SALDO_CUTIS : "user_id"
    USERS |o--o{ SALDO_CUTIS : "dikoreksi_oleh (opsional)"
    JENIS_CUTIS ||--o{ SALDO_CUTIS : "jenis_cuti_id"
    USERS ||--o{ PENGAJUAN_CUTIS : "user_id"
    JENIS_CUTIS ||--o{ PENGAJUAN_CUTIS : "jenis_cuti_id"
    PENGAJUAN_CUTIS ||--o{ PERSETUJUAN_CUTIS : "pengajuan_cuti_id"
    USERS ||--o{ PERSETUJUAN_CUTIS : "user_id (pemutus)"
    USERS ||--o{ NOTIFIKASIS : "user_id"
    PENGAJUAN_CUTIS |o--o{ NOTIFIKASIS : "pengajuan_cuti_id (opsional)"

    DIVISIS {
        bigint id PK
        varchar nama UK
        tinyint min_hadir
    }
    USERS {
        bigint id PK
        varchar name
        varchar username UK
        varchar email UK
        varchar nik UK
        varchar password
        varchar role
        bigint divisi_id FK
        bigint atasan_id FK
        varchar jabatan
        date tanggal_masuk
        date tanggal_keluar
        boolean aktif
        boolean must_change_password
        tinyint percobaan_gagal
        timestamp terkunci_sampai
    }
    ABSENSIS {
        bigint id PK
        bigint user_id FK
        date tanggal
        time jam_masuk
        time jam_keluar
        varchar status
        varchar keterangan
        bigint dicatat_oleh FK
    }
    JENIS_CUTIS {
        bigint id PK
        varchar nama UK
        smallint kuota
        boolean wajib_lampiran
        boolean memotong_saldo
        boolean tahunan
        boolean aktif
    }
    SALDO_CUTIS {
        bigint id PK
        bigint user_id FK
        bigint jenis_cuti_id FK
        smallint tahun
        smallint kuota
        smallint terpakai
        smallint dalam_proses
        bigint dikoreksi_oleh FK
        varchar alasan_koreksi
        timestamp dikoreksi_pada
    }
    HARI_LIBURS {
        bigint id PK
        date tanggal UK
        varchar keterangan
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
        timestamp dibatalkan_pada
    }
    PERSETUJUAN_CUTIS {
        bigint id PK
        bigint pengajuan_cuti_id FK
        bigint user_id FK
        tinyint level
        varchar keputusan
        text catatan
    }
    NOTIFIKASIS {
        bigint id PK
        bigint user_id FK
        bigint pengajuan_cuti_id FK
        varchar teks
        timestamp dibaca_pada
    }
    SESSIONS {
        varchar id PK
        bigint user_id
        varchar ip_address
        text user_agent
        longtext payload
        int last_activity
    }
```

Catatan ERD:

- **Self-relation `USERS → USERS`** adalah atasan langsung. Relasi ini menggantikan pencarian atasan berdasarkan divisi dan role (`app/Models/PengajuanCuti.php:29-30`).
- **`SESSIONS`** tidak memiliki FK ke `USERS` (bawaan Laravel); relasi hanya logis.
- **`HARI_LIBURS`** tidak berelasi langsung; dipakai oleh perhitungan hari kerja dan kalender (`app/Models/PengajuanCuti.php:38-44`).
- **`ABSENSIS` dan cuti** tidak berbagi tabel. Integrasi dilakukan lewat `user_id` + tanggal saat rekap, sehingga cuti yang disetujui tidak menduplikasi baris kehadiran.
- **`PERSETUJUAN_CUTIS`** menyimpan pemutus aktual; perubahan `users.atasan_id` setelah pengajuan dibuat tidak mengubah jejak keputusan lama.
- Kombinasi **UNIQUE** penting: `(user_id, tanggal)` pada absensi, `(user_id, jenis_cuti_id, tahun)` pada saldo, `(pengajuan_cuti_id, level)` pada persetujuan.

### 6.5 Daftar perubahan dari skema saat ini ke skema target

#### 6.5.1 Tabel baru

| Tabel | Kolom | Constraint | Alasan |
|---|---|---|---|
| `absensis` | `id`, `user_id`, `tanggal`, `jam_masuk`, `jam_keluar`, `status`, `keterangan`, `dicatat_oleh`, timestamps | PK `id`; FK `user_id` → `users.id` cascade; FK `dicatat_oleh` → `users.id` set null; UNIQUE (`user_id`,`tanggal`); index `tanggal`, `dicatat_oleh` | Modul absensi belum ada sama sekali; dibutuhkan untuk check-in/out, koreksi, dan rekap |

#### 6.5.2 Kolom baru

| Tabel | Kolom | Tipe | Null | Default | Alasan |
|---|---|---|---|---|---|
| `users` | `email` | VARCHAR(255) | ya | NULL | Kontak karyawan; unique; belum dipakai email otomatis |
| `users` | `atasan_id` | BIGINT UNSIGNED | ya | NULL | Routing persetujuan level 1 yang eksplisit; FK self `SET NULL` |
| `users` | `jabatan` | VARCHAR(100) | ya | NULL | Data master karyawan |
| `users` | `tanggal_keluar` | DATE | ya | NULL | Riwayat masa kerja; karyawan nonaktif tidak dihapus |
| `users` | `must_change_password` | BOOLEAN | tidak | false | Wajib ganti password setelah reset HRD/akun baru |
| `users` | `terkunci_sampai` | TIMESTAMP | ya | NULL | Lockout sementara, menggantikan nonaktif permanen |
| `pengajuan_cutis` | `dibatalkan_pada` | TIMESTAMP | ya | NULL | Jejak waktu pembatalan |
| `saldo_cutis` | `alasan_koreksi` | VARCHAR(255) | ya | NULL | Alasan koreksi manual terakhir |
| `saldo_cutis` | `dikoreksi_oleh` | BIGINT UNSIGNED | ya | NULL | Pelaku koreksi; FK `SET NULL` |
| `saldo_cutis` | `dikoreksi_pada` | TIMESTAMP | ya | NULL | Waktu koreksi terakhir |
| `notifikasis` | `pengajuan_cuti_id` | BIGINT UNSIGNED | ya | NULL | Tautan notifikasi ke pengajuan; FK `SET NULL` |
| `notifikasis` | `dibaca_pada` | TIMESTAMP | ya | NULL | Status baca; badge hanya menghitung NULL |
| `hari_liburs` | `created_at`, `updated_at` | TIMESTAMP | ya | NULL | Konsistensi audit CRUD hari libur |

#### 6.5.3 Relasi baru

| Relasi | Kardinalitas | Aksi FK | Alasan |
|---|---|---|---|
| `users.atasan_id → users.id` | N:1 (self) | SET NULL | Atasan langsung untuk routing persetujuan |
| `absensis.user_id → users.id` | N:1 | CASCADE | Absensi milik karyawan |
| `absensis.dicatat_oleh → users.id` | N:1 | SET NULL | Pelaku pengisian (self/HRD) |
| `saldo_cutis.dikoreksi_oleh → users.id` | N:1 | SET NULL | Pelaku koreksi saldo |
| `notifikasis.pengajuan_cuti_id → pengajuan_cutis.id` | N:1 | SET NULL | Tautan notifikasi ke pengajuan |

Relasi lama (`divisis–users`, `users–saldo_cutis`, `jenis_cutis–saldo_cutis`, `users–pengajuan_cutis`, `jenis_cutis–pengajuan_cutis`, `pengajuan_cutis–persetujuan_cutis`, `users–persetujuan_cutis`, `users–notifikasis`) tidak berubah.

#### 6.5.4 Constraint dan index baru

| Tabel | Perubahan | Alasan |
|---|---|---|
| `divisis` | UNIQUE (`nama`) | Cegah divisi ganda |
| `jenis_cutis` | UNIQUE (`nama`) | Cegah jenis cuti ganda |
| `users` | UNIQUE (`email`) | Satu email per karyawan (bila diisi) |
| `users` | Index `role`, `divisi_id`, `atasan_id`, `(atasan_id, aktif)` | Mempercepat scoping dan daftar |
| `pengajuan_cutis` | Index `(user_id, status)`, `status`, `(mulai, selesai)`, `jenis_cuti_id` | Mempercepat antrean, riwayat, laporan, cek tumpang tindih |
| `persetujuan_cutis` | UNIQUE (`pengajuan_cuti_id`, `level`) | Satu keputusan per level; mencegah double approval |
| `persetujuan_cutis` | Index `user_id`, `keputusan` | Jejak pemutus dan rekap |
| `absensis` | UNIQUE (`user_id`, `tanggal`) | Satu catatan per hari |
| `notifikasis` | Index `(user_id, dibaca_pada)`, `created_at` | Badge dan daftar notifikasi |

#### 6.5.5 Tabel/kolom yang dihapus atau dipertahankan

| Objek | Aksi | Alasan |
|---|---|---|
| `password_reset_tokens` | **DROP** | Tidak dipakai; `users` lama tidak punya email dan tidak ada route reset (`ANALISIS` §3.1). Reset password dilakukan HRD |
| `users.remember_token` | **Dipertahankan** | Belum dipakai, tetapi aman untuk auth Laravel; tidak perlu migrasi destruktif |
| `sessions` | **Dipertahankan** | Diperlukan bila `SESSION_DRIVER=database`; tanpa FK |

#### 6.5.6 Backfill dan urutan migrasi

1. **Prasyarat:** backup database; jalankan di salinan terlebih dahulu. Periksa duplikat sebelum menambah unique:
   - `divisis.nama`, `jenis_cutis.nama`, `users.email` (abaikan NULL), dan `persetujuan_cutis (pengajuan_cuti_id, level)`.
   - Bila ada duplikat, migrasi **berhenti** dan menampilkan daftarnya; keputusan digabung/diubah manual, tidak dihapus otomatis.
2. Tambah kolom baru `users` (nullable/default), `pengajuan_cutis.dibatalkan_pada`, metadata koreksi `saldo_cutis`, kolom baru `notifikasis`, dan timestamps `hari_liburs`.
3. Buat tabel `absensis`.
4. Backfill `users.atasan_id`:
   - Untuk setiap karyawan `role = karyawan`, cari atasan aktif (`role = atasan`) di divisi yang sama.
   - Bila tepat satu → isi `atasan_id`.
   - Bila nol atau lebih dari satu → biarkan NULL dan catat di laporan migrasi; HRD menetapkan manual. Pengajuan karyawan tanpa atasan langsung ke HRD (§5.2 A4), jadi tidak ada pengajuan yang menggantung.
   - Data seed saat ini (dua divisi, satu atasan per divisi) dapat dipetakan otomatis; verifikasi manual setelah migrasi.
5. Set `must_change_password = true` untuk akun demo/hasil seeder; di lingkungan non-lokal, nonaktifkan akun demo dan hapus kredensial dari halaman login (`resources/views/login.blade.php:11`) serta README.
6. Tambah unique dan index setelah pemeriksaan duplikat bersih.
7. Hapus `password_reset_tokens` setelah memastikan tidak ada kode yang merujuknya.
8. Jalankan `php artisan migrate --force`, lalu `php artisan config:clear` dan `php artisan cache:clear`. Untuk produksi, gunakan prosedur deploy yang menghentikan aplikasi sebentar atau migrasi online yang kompatibel.
9. **Rollback:** drop `absensis`, hapus kolom baru, buat ulang `password_reset_tokens`; data absensi dan status baca notifikasi **hilang** — backup wajib.

#### 6.5.7 Data seed target

| Lingkungan | Isi seed |
|---|---|
| Produksi | 1 akun HRD awal (password dari env/secret manager, `must_change_password = true`), divisi default, jenis cuti default, hari libur nasional tahun berjalan. **Tanpa** akun demo dan tanpa password pola `username+123` (`database/seeders/DatabaseSeeder.php:22-30`) |
| Lokal/test | Sama seperti produksi + akun karyawan/atasan contoh dan pengajuan contoh; `must_change_password = false` agar pengujian cepat; idempoten (`firstOrCreate`/`updateOrCreate`) |

### 6.6 Aturan integritas dan transaksi

#### 6.6.1 Aksi foreign key

| FK | Aksi | Efek |
|---|---|---|
| `users.divisi_id → divisis.id` | RESTRICT | Divisi tidak dapat dihapus selama masih ada karyawan |
| `users.atasan_id → users.id` | SET NULL | Atasan dihapus → bawahan jatuh ke jalur HRD; tidak menggantung |
| `absensis.user_id → users.id` | CASCADE | Menghapus user (jarang) menghapus absensinya |
| `absensis.dicatat_oleh → users.id` | SET NULL | Jejak pencatat opsional; baris absensi tetap ada |
| `saldo_cutis.user_id → users.id` | CASCADE | Saldo milik user |
| `saldo_cutis.jenis_cuti_id → jenis_cutis.id` | RESTRICT | Jenis yang sudah dipakai tidak dihapus |
| `saldo_cutis.dikoreksi_oleh → users.id` | SET NULL | Koreksi tetap tercatat walau akun HRD dihapus |
| `pengajuan_cutis.user_id → users.id` | RESTRICT | Riwayat cuti tidak boleh hilang; nonaktifkan user |
| `pengajuan_cutis.jenis_cuti_id → jenis_cutis.id` | RESTRICT | Sama |
| `persetujuan_cutis.pengajuan_cuti_id → pengajuan_cutis.id` | CASCADE | Keputusan ikut pengajuan |
| `persetujuan_cutis.user_id → users.id` | RESTRICT | Pemutus harus ada |
| `notifikasis.user_id → users.id` | CASCADE | Notifikasi milik user |
| `notifikasis.pengajuan_cuti_id → pengajuan_cutis.id` | SET NULL | Notifikasi lama tetap ada walau objek hilang |

#### 6.6.2 Transaksi wajib

| Operasi | Yang dikunci/diubah | Urutan lock |
|---|---|---|
| Buat pengajuan | Cek tumpang tindih, reservasi `dalam_proses`, insert pengajuan + notifikasi | `users` → `saldo_cutis` → `pengajuan_cutis` |
| Setujui/tolak level 1 | Cek status, insert persetujuan, status, notifikasi | `users` → `pengajuan_cutis` |
| Setujui/tolak level 2 | Cek status, insert persetujuan, pindah saldo, status, notifikasi | `users` → `saldo_cutis` → `pengajuan_cutis` |
| Batalkan | Cek status tanpa keputusan, status, lepas saldo, notifikasi | `users` → `saldo_cutis` → `pengajuan_cutis` |
| Koreksi absensi | Upsert baris + alasan | `users` → `absensis` |

Urutan lock seragam mencegah deadlock. Semua operasi memakai `DB::transaction` dan `lockForUpdate`; kegagalan di tengah rollback penuh.

#### 6.6.3 Invariant data

1. `terpakai + dalam_proses ≤ kuota` untuk setiap baris saldo.
2. Maksimal satu keputusan per (`pengajuan_cuti_id`, `level`).
3. Maksimal satu baris absensi per (`user_id`, `tanggal`).
4. Tidak ada dua pengajuan aktif yang tumpang tindih untuk user yang sama; dicek di validasi dan diulang di dalam transaksi.
5. Hanya transisi status pada §5.2 yang diizinkan; status lain ditolak.
6. Lampiran disimpan di disk privat; tidak ada URL publik langsung. Unduhan melewati route berotorisasi.
7. User dengan riwayat cuti/absensi tidak dihapus; gunakan `aktif = false` dan `tanggal_keluar`.
8. Pemeriksaan berkala (query manual/command) untuk: saldo negatif, saldo ganda, persetujuan ganda, absensi ganda, dan pengajuan aktif yang tumpang tindih.

## 7. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan | Cara verifikasi |
|---|---|---|---|
| NFR-SEC-01 | Keamanan | Password disimpan sebagai hash (bcrypt/Argon2id); semua form POST memakai CSRF; sesi diregenerasi saat login/logout | Test fitur + review konfigurasi; pola saat ini di `app/Models/User.php:10`, `app/Http/Controllers/AuthController.php:29-38` |
| NFR-SEC-02 | Keamanan | Otorisasi dicek di server pada setiap route dan query; menu tersembunyi bukan kontrol akses | Test per peran untuk seluruh matriks §3.2; scoping `atasan_id` |
| NFR-SEC-03 | Keamanan | 5 login gagal mengunci akun 15 menit; HRD dapat membuka kunci; akun nonaktif langsung kehilangan sesi | Test lockout, unlock, dan deaktivasi di tengah sesi |
| NFR-SEC-04 | Keamanan | Lampiran maksimal 5 MB, hanya PDF/JPG/PNG, disimpan di disk privat, diunduh lewat route berotorisasi | Test unggah format/ukuran dan akses pemilik/atasan/HRD/orang lain |
| NFR-SEC-05 | Keamanan | Tidak ada kredensial atau secret di repo/UI; kredensial demo hanya untuk lokal | Pemeriksaan repo + test bahwa halaman login tidak menampilkan akun demo |
| NFR-SEC-06 | Keamanan | Jejak keputusan cuti immutable; koreksi absensi dan saldo menyimpan pelaku, waktu, alasan | Review skema + test |
| NFR-SEC-07 | Keamanan | Produksi memakai HTTPS, cookie `Secure`/`HttpOnly`/`SameSite=Lax`, sesi idle 30 menit | Konfigurasi deployment + test sesi kedaluwarsa |
| NFR-SEC-08 | Keamanan | Mass assignment dikendalikan dengan `$fillable` eksplisit atau hanya array hasil validasi; tidak ada `$guarded = []`; query memakai binding Eloquent/query builder; output pengguna di-escape Blade tanpa `{!! !!}` | Review model/controller + test input berbahaya (XSS/injeksi) |
| NFR-PERF-01 | Kinerja | p95 waktu respons halaman ≤ 2 detik pada data 200 karyawan, 24 bulan cuti/absensi, 20 pengguna aktif bersamaan | Uji beban dengan dataset sintetis |
| NFR-PERF-02 | Kinerja | Kalender dan laporan menjalankan ≤ 15 query per halaman; tidak ada N+1 | Query log/test; perbaiki `app/Models/Divisi.php:12-21` dan `resources/views/persetujuan.blade.php:4` |
| NFR-PERF-03 | Kinerja | Semua daftar memakai pagination (default 25, opsi 50/100); filter memakai index | Review + test query |
| NFR-REL-01 | Keandalan | Backup harian, retensi 30 hari; restore diuji setiap kuartal; RPO ≤ 24 jam, RTO ≤ 4 jam | Latihan restore terjadwal |
| NFR-REL-02 | Keandalan | Ketersediaan ≥ 99,5% pada jam kerja; transaksi cuti/absensi tidak menghasilkan data parsial | Monitoring + test rollback |
| NFR-REL-03 | Keandalan | Migrasi dapat dijalankan pada salinan data produksi tanpa kehilangan data | Uji migrasi naik/turun di MySQL dan SQLite |
| NFR-USA-01 | Usability | Layout responsif hingga lebar 360 px; navigasi dapat dioperasikan keyboard; fokus terlihat | Review CSS + uji manual; `public/css/cutiku.css:5,13,50-51` |
| NFR-USA-02 | Usability | Kontras teks memenuhi WCAG AA; setiap input memiliki label; pesan error jelas dan menempel pada field | Audit aksesibilitas + test validasi |
| NFR-USA-03 | Usability | Bahasa Indonesia, zona waktu `Asia/Jakarta`, tanggal ditampilkan `dd-mm-yyyy`, angka memakai pemisah ribuan Indonesia | Review UI + test format |
| NFR-COMP-01 | Kompatibilitas | Chrome, Edge, Firefox, Safari versi terkini dan satu versi sebelumnya; MySQL 8 produksi, SQLite 3 pengembangan | Matriks uji browser + CI dua driver |
| NFR-MNT-01 | Maintainability | Tetap PHP 8.2+/Laravel 11/12/Blade; PSR-12; logika domain di service/action terpusat; tidak ada framework baru | Review arsitektur + linter |
| NFR-MNT-02 | Maintainability | Test otomatis untuk alur kritis (auth, cuti, persetujuan, saldo, absensi, RBAC) berjalan di CI pada setiap PR | Pipeline CI; target coverage baris ≥ 70% untuk kode domain, 100% alur kritis |
| NFR-PRIV-01 | Privasi | Hanya data karyawan yang diperlukan; akses dibatasi peran; data pribadi tidak diekspor ke pihak ketiga; retensi mengikuti kebijakan HR | Review data + dokumentasi retensi (UU PDP) |
| NFR-LOG-01 | Operasional | Log aplikasi mencatat error, kegagalan login, dan aksi admin tanpa menulis password/lampiran; log disimpan ≥ 30 hari | Review log + test redaksi |

## 8. Metrik Keberhasilan

Baseline diukur pada dua minggu pertama setelah rilis; sebelum itu nilainya "belum diukur" dan tidak boleh dianggap nol.

| ID | Metrik | Baseline | Target | Sumber |
|---|---|---|---|---|
| M-01 | Persentase cuti karyawan/atasan yang diajukan lewat sistem | Belum diukur | 100% pada kuartal pertama | Jumlah pengajuan vs catatan HRD |
| M-02 | Median waktu pengajuan → keputusan akhir | Belum diukur | ≤ 1 hari kerja | `pengajuan_cutis.created_at` vs `persetujuan_cutis` level final |
| M-03 | Persentase pengajuan selesai ≤ 2 hari kerja | Belum diukur | ≥ 90% | Query laporan |
| M-04 | Kasus cuti melebihi saldo | Belum diukur | 0 per kuartal | Pemeriksaan invariant `terpakai + dalam_proses ≤ kuota` |
| M-05 | Cakupan absensi hari kerja | Belum diukur | ≥ 95% pada bulan ke-3 | Baris absensi / hari kerja karyawan aktif |
| M-06 | Waktu HRD menyusun rekap bulanan | Belum diukur | ≤ 15 menit | Observasi/UAT |
| M-07 | p95 waktu respons halaman | Belum diukur | ≤ 2 detik | APM/uji beban |
| M-08 | Tingkat error request 5xx | Belum diukur | < 1% | Log server |
| M-09 | Temuan keamanan kritis sebelum rilis | Belum diukur | 0 terbuka | Review keamanan/uji penetrasi ringan |
| M-10 | Alur kritis lulus test otomatis | 0 (belum ada test) | 100% di CI | Pipeline |
| M-11 | Konflik absensi vs cuti disetujui | Belum diukur | < 1% hari cuti | Rekap konflik |
| M-12 | Pengguna aktif bulanan | Belum diukur | ≥ 90% karyawan aktif | Log login/sesi |

## 9. Acceptance Criteria

### 9.1 Definisi selesai (Definition of Done)

Sebuah fitur dianggap selesai bila:

1. Seluruh acceptance criteria terkait lulus sebagai test otomatis (kecuali yang secara eksplisit hanya bisa diuji manual, seperti tampilan).
2. Migrasi naik dan turun berhasil di MySQL 8 dan SQLite pada salinan data.
3. Tidak ada bug terbuka tingkat kritis/tinggi; tidak ada data cuti/saldo/absensi yang hilang saat pengujian.
4. Review kode selesai dan tidak ada secret/kredensial demo di repo.
5. UAT disetujui oleh perwakilan Karyawan, Atasan, dan HRD.
6. Dokumentasi pengguna singkat (cara mengajukan, menyetujui, check-in, koreksi, ekspor) tersedia.

### 9.2 Kriteria per modul

#### Autentikasi dan hak akses

| ID | Kriteria |
|---|---|
| AC-A01 | **Diberikan** akun aktif dengan password benar, **ketika** login, **maka** sesi dibuat ulang dan pengguna diarahkan ke dashboard sesuai perannya |
| AC-A02 | **Diberikan** 5 kali password salah, **ketika** mencoba login lagi dengan password benar sebelum 15 menit, **maka** login ditolak; setelah 15 menit atau setelah HRD membuka kunci, login berhasil |
| AC-A03 | **Diberikan** akun dinonaktifkan saat masih login, **ketika** membuka route terautentikasi mana pun (termasuk `/dashboard`), **maka** sesi diakhiri dan pengguna diarahkan ke login |
| AC-A04 | **Diberikan** matriks §3.2, **ketika** setiap peran mengakses route terlarang, **maka** ditolak 403; Atasan hanya melihat pengajuan bawahan langsung, bukan seluruh divisi |
| AC-A05 | **Diberikan** form POST tanpa token CSRF, **ketika** dikirim, **maka** ditolak 419; seluruh form nyata memiliki `@csrf` |
| AC-A06 | **Diberikan** HRD mereset password, **ketika** karyawan login dengan password sementara, **maka** diarahkan wajib ganti password dan tidak dapat membuka halaman lain sampai password diganti; password lama tidak berlaku |
| AC-A07 | **Diberikan** pengguna membuka ubah password, **ketika** password lama salah, **maka** ditolak; bila benar dan password baru valid, **maka** password tersimpan sebagai hash dan login berikutnya memakai password baru |

#### Master karyawan dan organisasi

| ID | Kriteria |
|---|---|
| AC-E01 | **Diberikan** HRD menambah karyawan valid, **ketika** disimpan, **maka** satu baris `users` dibuat, saldo tahun berjalan dan tahun depan dibuat, `must_change_password = true`, dan karyawan muncul di daftar |
| AC-E02 | **Diberikan** karyawan diubah atasannya, **ketika** ia mengajukan cuti baru atau pengajuan lamanya masih `DIAJUKAN`, **maka** atasan baru yang menerima; pengajuan yang sudah memiliki keputusan dan jejaknya tidak berubah |
| AC-E03 | **Diberikan** HRD mencoba menonaktifkan dirinya sendiri atau HRD aktif terakhir, **ketika** disimpan, **maka** ditolak; menonaktifkan karyawan lain mengakhiri sesi karyawan tersebut |
| AC-E04 | **Diberikan** input dengan `username`, `nik`, atau `email` yang sudah dipakai, atau role di luar domain, **ketika** disimpan, **maka** validasi menolak dan tidak ada baris baru |
| AC-E05 | **Diberikan** HRD mengelola divisi, **ketika** nama duplikat disimpan, **maka** ditolak; divisi yang masih memiliki karyawan tidak dapat dihapus |
| AC-E06 | **Diberikan** HRD mengelola jenis cuti, **ketika** seluruh atribut diubah, **maka** tersimpan dan tervalidasi; jenis nonaktif tidak muncul di form pengajuan dan tidak dapat dipakai lewat request langsung; jenis yang sudah dipakai tidak dapat dihapus |
| AC-E07 | **Diberikan** HRD menambah hari libur, **ketika** tanggal duplikat disimpan, **maka** ditolak; tanggal libur tidak dihitung sebagai hari kerja pada pengajuan dan rekap |
| AC-E08 | **Diberikan** HRD menginisialisasi saldo dua kali untuk tahun yang sama, **ketika** proses kedua berjalan, **maka** tidak membuat baris ganda; koreksi saldo hanya mengubah `kuota`/`terpakai`, wajib beralasan, menyimpan pelaku dan waktu, serta ditolak bila membuat `terpakai + dalam_proses > kuota` |
| AC-E09 | **Diberikan** daftar karyawan lebih dari 25 baris, **ketika** dibuka, **maka** memakai pagination dan filter divisi/role/status bekerja |
| AC-E10 | **Diberikan** atasan masih memiliki bawahan, **ketika** HRD mencoba menonaktifkannya atau mengubah role-nya, **maka** ditolak sampai seluruh bawahan dipindahkan ke atasan lain |

#### Pengajuan dan persetujuan cuti

| ID | Kriteria |
|---|---|
| AC-L01 | **Diberikan** pengajuan valid, **ketika** dikirim, **maka** status `DIAJUKAN`, `dalam_proses` bertambah sesuai hari kerja, notifikasi dikirim ke pemutus yang benar, dan pengajuan hanya muncul di antrean pemutus tersebut |
| AC-L02 | **Diberikan** saldo tersisa 2 hari dan pengajuan 3 hari, **ketika** dikirim, **maka** ditolak, tidak ada baris pengajuan/notifikasi, dan saldo tidak berubah |
| AC-L03 | **Diberikan** dua request bersamaan yang totalnya melebihi kuota, **ketika** keduanya diproses (diuji pada MySQL 8), **maka** tepat satu berhasil dan invariant `terpakai + dalam_proses ≤ kuota` tetap benar |
| AC-L04 | **Diberikan** pengajuan aktif yang tumpang tindih, **ketika** pengajuan baru dibuat, **maka** ditolak; tanggal yang bersambung tanpa overlap diterima |
| AC-L05 | **Diberikan** rentang yang memuat Sabtu/Minggu/hari libur, **ketika** dihitung, **maka** `jumlah_hari` hanya menghitung hari kerja dan nilai yang ditampilkan sama dengan yang disimpan |
| AC-L06 | **Diberikan** karyawan dengan masa kerja kurang dari 12 bulan atau `tanggal_masuk` kosong, **ketika** mengajukan cuti tahunan, **maka** ditolak; tepat 12 bulan diterima; jenis non-tahunan tidak terpengaruh |
| AC-L07 | **Diberikan** jenis cuti wajib lampiran, **ketika** lampiran tidak ada, salah format, atau > 5 MB, **maka** ditolak; bila valid, file tidak dapat diakses lewat URL publik dan hanya pemilik, atasan langsung, serta HRD yang dapat mengunduhnya |
| AC-L08 | **Diberikan** pengajuan `DIAJUKAN`, **ketika** atasan menyetujui, **maka** status `DISETUJUI_ATASAN`, satu baris `persetujuan_cutis` level 1 dibuat, HRD mendapat notifikasi, dan `terpakai` belum berubah |
| AC-L09 | **Diberikan** atasan menolak tanpa catatan, **ketika** disimpan, **maka** ditolak; dengan catatan, **maka** status `DITOLAK`, `dalam_proses` dilepas, dan karyawan mendapat notifikasi |
| AC-L10 | **Diberikan** pengajuan `DISETUJUI_ATASAN` atau jalur langsung, **ketika** HRD menyetujui, **maka** status `DISETUJUI`, keputusan level 2 tercatat, `dalam_proses` berkurang dan `terpakai` bertambah sesuai hari, karyawan dan atasan diberi notifikasi |
| AC-L11 | **Diberikan** HRD menolak, **ketika** disimpan dengan catatan, **maka** status `DITOLAK`, seluruh `dalam_proses` dilepas, dan karyawan serta atasan diberi notifikasi; tanpa catatan ditolak |
| AC-L12 | **Diberikan** atasan mengajukan cuti, atau karyawan tanpa atasan/atasan nonaktif, **ketika** pengajuan dikirim, **maka** pengajuan masuk antrean HRD dan tidak memiliki keputusan level 1 |
| AC-L13 | **Diberikan** pengajuan `DIAJUKAN`, **ketika** pemilik membatalkan, **maka** status `DIBATALKAN`, `dibatalkan_pada` terisi, dan saldo dilepas; setelah `DISETUJUI_ATASAN`, pembatalan ditolak |
| AC-L14 | **Diberikan** dua pemutus memproses pengajuan yang sama bersamaan, **ketika** keputusan kedua dikirim, **maka** ditolak dengan pesan "sudah diproses", hanya ada satu baris keputusan per level, dan saldo hanya berubah sekali |
| AC-L15 | **Diberikan** input lintas tahun, tanggal lampau, `selesai < mulai`, atau jenis nonaktif, **ketika** dikirim (termasuk lewat request langsung), **maka** ditolak dengan pesan validasi |
| AC-L16 | **Diberikan** akun HRD, **ketika** membuka `/ajukan` atau mengirim pengajuan, **maka** ditolak 403 |
| AC-L17 | **Diberikan** ID pengajuan milik orang lain, **ketika** pengguna mencoba menyetujui/membatalkan lewat request langsung, **maka** ditolak 403/404 dan tidak ada perubahan data |

#### Absensi

| ID | Kriteria |
|---|---|
| AC-AT01 | **Diberikan** hari kerja dan belum check-in, **ketika** check-in, **maka** satu baris `HADIR` dengan jam masuk dibuat; check-in kedua pada hari yang sama ditolak |
| AC-AT02 | **Diberikan** Sabtu/Minggu atau hari libur, **ketika** check-in, **maka** ditolak |
| AC-AT03 | **Diberikan** cuti `DISETUJUI` pada hari ini, **ketika** check-in, **maka** ditolak; cuti yang masih menunggu tidak memblokir |
| AC-AT04 | **Diberikan** belum check-in, **ketika** check-out, **maka** ditolak; setelah check-in valid, check-out menyimpan jam keluar dan check-out kedua ditolak |
| AC-AT05 | **Diberikan** HRD mengoreksi absensi, **ketika** disimpan, **maka** baris `(user_id, tanggal)` di-upsert dengan status valid, alasan, dan `dicatat_oleh`; `HADIR` tanpa jam masuk atau status di luar domain ditolak; Karyawan/Atasan tidak dapat mengoreksi |
| AC-AT06 | **Diberikan** rekap bulanan, **ketika** dihitung, **maka** cuti disetujui menjadi `CUTI`, hari kerja lampau tanpa catatan/cuti menjadi `ALPHA`, hari futuro kosong, hari di luar masa kerja/akhir pekan/libur tidak dihitung, dan total per status konsisten |
| AC-AT07 | **Diberikan** baris `HADIR` pada tanggal cuti disetujui, **ketika** rekap dibuka, **maka** ditandai konflik, dihitung sebagai `CUTI` (tidak dobel), dan jumlah konflik terlihat oleh HRD |
| AC-AT08 | **Diberikan** tiga peran, **ketika** membuka rekap, **maka** Karyawan hanya melihat dirinya, Atasan hanya bawahan langsung, HRD melihat semua |

#### Laporan dan notifikasi

| ID | Kriteria |
|---|---|
| AC-R01 | **Diberikan** filter periode/divisi/status/jenis, **ketika** laporan cuti dibuka, **maka** ringkasan dan rincian sesuai filter; total hari sama dengan jumlah hari kerja pengajuan yang beririsan dengan periode (bukan total pengajuan penuh) |
| AC-R02 | **Diberikan** Atasan membuka laporan, **ketika** data dimuat, **maka** hanya tim langsungnya; HRD melihat semua; Karyawan mendapat 403 |
| AC-R03 | **Diberikan** laporan absensi, **ketika** dihitung, **maka** total tiap status sama dengan rekap dan tidak ada hari yang dihitung dua kali |
| AC-R04 | **Diberikan** nilai sel diawali `=`, `+`, `-`, atau `@`, **ketika** CSV diekspor, **maka** nilai dinetralkan agar tidak dieksekusi sebagai formula; file berformat UTF-8 dan nama memuat periode |
| AC-R05 | **Diberikan** lebih dari 25 baris, **ketika** laporan/riwayat/daftar dibuka, **maka** pagination bekerja dan filter tetap terbawa |
| AC-R06 | **Diberikan** dua karyawan bernama sama dan satu karyawan nonaktif, **ketika** kalender divisi dihitung, **maka** kedua karyawan aktif dihitung sebagai dua orang dan karyawan nonaktif tidak mengurangi jumlah hadir |
| AC-N01 | **Diberikan** pengajuan baru atau keputusan, **ketika** transaksi selesai, **maka** notifikasi hanya dikirim ke pihak terkait (pemutus, karyawan, atasan) tanpa duplikat |
| AC-N02 | **Diberikan** notifikasi belum dibaca, **ketika** pengguna menandai satu/semua dibaca, **maka** `dibaca_pada` terisi dan badge berkurang; pengguna tidak dapat mengubah notifikasi milik orang lain |
| AC-N03 | **Diberikan** notifikasi bertautan, **ketika** diklik, **maka** membuka pengajuan yang benar; bila objek tidak ada, halaman menampilkan pesan yang aman |

#### Non-fungsional

| ID | Kriteria |
|---|---|
| AC-NF01 | **Diberikan** dataset 200 karyawan dan 24 bulan data, **ketika** uji beban 20 pengguna bersamaan, **maka** p95 ≤ 2 detik dan halaman kalender/laporan ≤ 15 query |
| AC-NF02 | **Diberikan** backup harian, **ketika** simulasi restore, **maka** data pulih dengan RPO ≤ 24 jam dan RTO ≤ 4 jam; migrasi naik/turun berhasil di MySQL dan SQLite |
| AC-NF03 | **Diberikan** audit aksesibilitas, **ketika** diuji keyboard, pembaca layar dasar, dan kontras, **maka** semua input berlabel, fokus terlihat, dan kontras AA |
| AC-NF04 | **Diberikan** pull request, **ketika** CI berjalan, **maka** lint dan seluruh test lulus; test alur kritis (auth, cuti, persetujuan, saldo, absensi, RBAC) termasuk di dalamnya |
| AC-NF05 | **Diberikan** repo dan halaman login, **ketika** diperiksa, **maka** tidak ada password/secret demo; seeder produksi hanya membuat akun HRD awal tanpa kredensial pola `username+123` |
| AC-NF06 | **Diberikan** seluruh model dan endpoint tulis, **ketika** direview/diuji dengan field tambahan (mis. `role`) dan input `<script>`, **maka** tidak ada model `$guarded = []`, field di luar validasi tidak tersimpan, dan output ditampilkan ter-escape |

### 9.3 Asumsi dan ketergantungan

1. **Satu atasan langsung per karyawan.** Jika `atasan_id` kosong, pengajuan langsung ke HRD (tidak menggantung). Jika organisasi membutuhkan lebih dari satu penyelia, skema perlu tabel penghubung tersendiri.
2. **Akun HRD bersifat administratif** dan tidak mengajukan cuti/absensi pada MVP. Jika staf HRD juga harus tercatat sebagai karyawan, gunakan akun `karyawan` terpisah atau tambahkan approver keempat pada rilis berikutnya.
3. **Satu organisasi, satu zona waktu.** Multi-cabang/multi-perusahaan tidak termasuk MVP.
4. **Reset password tanpa email.** Kebijakan keamanan menerima HRD sebagai jalur reset; bila kelak ada SMTP, alur token email dapat ditambahkan tanpa mengubah tabel inti.
5. **Hari libur dipelihara manual** oleh HRD; integrasi kalender nasional otomatis tidak termasuk MVP.
6. **Cuti lintas tahun ditolak** pada MVP; pemecahan saldo per tahun adalah pekerjaan rilis berikutnya.
7. **Data performa** diasumsikan 200 karyawan dan 24 bulan riwayat; bila proyeksi berbeda, target NFR-PERF-01 harus dihitung ulang.
8. **Kepatuhan retensi data** (mis. berapa lama data karyawan keluar disimpan) ditetapkan oleh kebijakan HR/legal; PRD ini hanya mewajibkan akses terbatas dan larangan hard delete.
9. **Deployment** menyediakan HTTPS, backup, monitoring, dan scheduler di luar repo; ini bukan fitur aplikasi.
10. **Repo saat ini adalah overlay.** Sebelum pengembangan dimulai, scaffold Laravel (composer, config, public, tests) harus dilengkapi; tanpa itu acceptance criteria tidak dapat dijalankan.
11. **Riwayat perpindahan divisi/jabatan tidak dilacak** pada MVP; laporan memakai divisi/jabatan karyawan saat ini. Jika audit organisasi dibutuhkan, tambahkan tabel riwayat penempatan pada rilis berikutnya.





