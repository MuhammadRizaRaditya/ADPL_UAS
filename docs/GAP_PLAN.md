# GAP_PLAN — CutiKu

- **Tanggal:** 16 Desember 2026
- **Branch baseline:** `develop`
- **Sumber:** `docs/PRD.md`, `docs/ANALISIS_REPO.md`, kode `ADPL_UAS/cutiku/`
- **Sifat:** rencana selisih dan urutan kerja. Tidak ada kode aplikasi yang diubah pada fase ini.

## Cara membaca

| Status | Arti |
|---|---|
| **Ada** | Sudah ada dan sejalan dengan PRD; pekerjaan tinggal verifikasi atau regression test. |
| **Perlu diubah** | Sudah ada sebagian, tetapi perilaku, skema, UI, atau keamanannya belum sesuai PRD. |
| **Belum ada** | Belum ada implementasi sama sekali. |

| Ukuran | Perkiraan | Arti |
|---|---|---|
| **S** | ≤ 1 hari | Perubahan kecil, 1–3 file, tanpa alur baru yang besar. |
| **M** | 2–5 hari | Beberapa route/view/model, kemungkinan migrasi, perlu test alur. |
| **L** | > 5 hari | Modul/alur lintas layer, transaksi, laporan, atau perubahan skema besar. |

Perkiraan untuk satu developer dan sudah termasuk test fitur, tetapi bukan komitmen jadwal. Untuk baris **Ada**, ukuran berarti verifikasi/regression test saja.

## Ringkasan per modul

| Modul | Ada | Perlu diubah | Belum ada | Ukuran | Catatan |
|---|---:|---:|---:|---|---|
| Auth | 1 | 3 | 2 | M | Lockout sementara dan reset oleh HRD menjadi fondasi. |
| Master data | 1 | 4 | 6 | L | `users.atasan_id` adalah prasyarat routing cuti. |
| Absensi | 0 | 0 | 5 | L | Modul baru, termasuk rekap turunan cuti/alpha. |
| Cuti | 1 | 8 | 1 | L | Alur inti sudah ada; transaksi saldo dan routing perlu diperbaiki. |
| Dashboard | 1 | 0 | 2 | S | Widget mengikuti modul absensi dan persetujuan. |
| Laporan | 0 | 2 | 2 | L | Laporan absensi dan cakupan atasan belum ada. |
| Audit log | 1 | 0 | 3 | M | Audit umum di luar MVP; metadata koreksi masuk MVP. |
| Lintas modul | 0 | 4 | 2 | L | Scaffold, test/CI, migrasi, dan keamanan. |
| **Total** | **5** | **21** | **23** | — | 49 butir. |

## 1. Auth

| ID | Kondisi repo saat ini | Target PRD | Status | Ukuran |
|---|---|---|---|---|
| A-01 | Login/logout, hash password, regenerasi sesi, dan throttle 30/menit sudah ada (`AuthController.php:13-38`; `web.php:8`). Gagal 5x mengunci permanen (`aktif=false`), dan cek akun nonaktif hanya di route ber-middleware `Peran` (`Peran.php:14`). | Lockout sementara 15 menit (`terkunci_sampai`), pesan generik, akun nonaktif mengakhiri sesi di semua route, redirect `must_change_password` (F-01, §5.1, AC-A02/A03/A06). | Perlu diubah | M |
| A-02 | Profil hanya baca dan hanya untuk karyawan/atasan (`web.php:14-15`; `AuthController.php:55`); belum ada ubah password. | Semua peran punya profil; ubah password dengan verifikasi password lama (F-02, AC-A07). | Perlu diubah | M |
| A-03 | Belum ada reset/unlock oleh HRD; tautan lupa password hanya `alert` (`login.blade.php:10`). | HRD membuat password sementara, menampilkannya sekali, menandai `must_change_password`, dan membuka lockout (F-03, AC-A06). | Belum ada | M |
| A-04 | Middleware `Peran` membatasi role dan menolak akun nonaktif (`Peran.php:11-17`); scoping atasan masih per divisi (`PengajuanCuti.php:29-30`); `/dashboard` hanya memakai `auth` (`web.php:12`). | Matriks §3.2 dicek server-side, query dibatasi `atasan_id`, role yang salah mendapat 403 (NFR-SEC-02, AC-A04). | Perlu diubah | M |
| A-05 | Hash password, CSRF Laravel, throttle login, dan regenerasi sesi sudah dipakai (`User.php:10`; `AuthController.php:28-38`; `web.php:8`). | Pertahankan; tambah regression test (NFR-SEC-01, AC-A01/A05). | Ada | S |
| A-06 | `config/` dan `.env.example` belum ada; `SESSION_LIFETIME=30` baru berupa instruksi di README (`README:9`). | Sesi idle 30 menit, cookie `Secure`/`HttpOnly`/`SameSite=Lax`, HTTPS produksi (NFR-SEC-07). | Belum ada | S |

## 2. Master data

| ID | Kondisi repo saat ini | Target PRD | Status | Ukuran |
|---|---|---|---|---|
| M-01 | Tambah karyawan beserta saldo tahun berjalan/depan sudah ada (`AdminController.php:14-22`); field masih terbatas dan password awal belum wajib diganti. | Tambah email, jabatan, atasan, tanggal masuk/keluar; validasi role/unique; password sementara wajib ganti (F-04, AC-E01/E04). | Perlu diubah | M |
| M-02 | Belum ada edit data karyawan; hanya tambah dan toggle (`AdminController.php:14-27`). | Edit data non-kritis; perubahan role/divisi/atasan memengaruhi routing pengajuan `DIAJUKAN` (F-04, AC-E02). | Belum ada | M |
| M-03 | Toggle aktif/nonaktif menerima ID apa pun, tanpa cek diri sendiri, HRD aktif terakhir, atau atasan yang masih punya bawahan (`AdminController.php:23-27`). | Pengaman nonaktifkan, akhiri sesi pengguna, larang atasan dengan bawahan (F-04, AC-E03/E10). | Perlu diubah | M |
| M-04 | Belum ada `atasan_id` atau penunjukan atasan; persetujuan level 1 masih berbasis divisi (`PengajuanCuti.php:29-30`). | Kolom `users.atasan_id`, penunjukan oleh HRD, atasan harus aktif, cegah siklus (F-05, §5.2, AC-E02). | Belum ada | M |
| M-05 | Hanya `min_hadir` divisi yang dapat diubah (`AdminController.php:28-32`); belum ada CRUD, nama unik, atau pengaman hapus. | CRUD divisi, nama unik, tidak dapat menghapus divisi yang masih berisi karyawan (F-05, AC-E05). | Belum ada | M |
| M-06 | Edit `min_hadir` divisi sudah berjalan (`AdminController.php:28-32`). | Pertahankan; tambah regression test (F-05). | Ada | S |
| M-07 | Hanya kuota jenis cuti yang dapat diubah (`AdminController.php:36-42`); flag lain hanya tampil. | CRUD penuh seluruh atribut, validasi, jenis yang sudah dipakai dinonaktifkan bukan dihapus (F-06, AC-E06). | Perlu diubah | M |
| M-08 | Inisialisasi saldo tahunan sudah ada (`AdminController.php:43-47`); belum ada koreksi beralasan atau metadata pelaku. | Koreksi `kuota`/`terpakai` dengan alasan, pelaku, waktu; tolak bila invariant `terpakai + dalam_proses > kuota` rusak (F-07, AC-E08). | Perlu diubah | M |
| M-09 | Hari libur hanya berasal dari seed (`DatabaseSeeder.php:19-20`), tanpa UI dan tanpa timestamps. | CRUD hari libur dengan tanggal unik dan timestamps (F-19, AC-E07). | Belum ada | S |
| M-10 | Skema `users` belum punya email, jabatan, `atasan_id`, `tanggal_keluar`, `must_change_password`, `terkunci_sampai`; `password_reset_tokens` tidak terpakai (`migration:12-21`). | Migrasi kolom target, unique email, index `atasan_id`, dan hapus `password_reset_tokens` (§6.3, §6.5). | Belum ada | M |
| M-11 | Daftar karyawan memuat semua baris tanpa pagination/filter (`AdminController.php:10-13`). | Pagination 25/50/100 serta filter divisi/role/status (F-04, AC-E09). | Belum ada | S |

## 3. Absensi

| ID | Kondisi repo saat ini | Target PRD | Status | Ukuran |
|---|---|---|---|---|
| T-01 | Belum ada tabel, model, atau route absensi. | Tabel `absensis` dengan `UNIQUE(user_id, tanggal)`, index tanggal/pencatat, dan model (F-14, §6.3.7). | Belum ada | M |
| T-02 | Belum ada check-in/check-out. | Check-in/out satu kali per hari, blokir akhir pekan, hari libur, dan cuti `DISETUJUI` (F-14, AC-AT01..AT04). | Belum ada | M |
| T-03 | Belum ada koreksi absensi. | HRD dapat upsert baris absensi dengan status `HADIR`/`IZIN`/`SAKIT`/`DINAS_LUAR`, alasan, dan `dicatat_oleh` (F-15, AC-AT05). | Belum ada | M |
| T-04 | Belum ada rekap absensi. | Rekap bulanan: `CUTI` dan `ALPHA` sebagai status turunan, hari futuro kosong, konflik `HADIR` vs cuti ditandai (F-16, AC-AT06/AT07). | Belum ada | L |
| T-05 | Belum ada halaman/route absensi dan pembatasan aksesnya. | Karyawan melihat diri sendiri, Atasan melihat bawahan langsung, HRD melihat semua (F-14/F-16, AC-AT08). | Belum ada | M |

## 4. Cuti

| ID | Kondisi repo saat ini | Target PRD | Status | Ukuran |
|---|---|---|---|---|
| C-01 | Pengajuan, validasi tanggal, hitung hari kerja, transaksi, dan notifikasi sudah ada (`PengajuanController.php:19-60`), tetapi cek saldo belum memakai lock (`:40-54`), dan lintas tahun/jenis nonaktif belum ditolak eksplisit. | Lock baris user + saldo, invariant `terpakai + dalam_proses ≤ kuota`, tolak lintas tahun/jenis nonaktif, aturan §4.2 (F-08, AC-L02..L06/L15). | Perlu diubah | L |
| C-02 | Level 1 ditentukan dari divisi, bukan atasan langsung (`PengajuanCuti.php:29-30`); fallback tanpa atasan belum eksplisit. | Routing lewat `users.atasan_id` yang aktif; atasan yang mengajukan atau karyawan tanpa atasan aktif langsung ke HRD (F-10, AC-L01/L12). | Perlu diubah | M |
| C-03 | Keputusan dua tingkat, penolakan wajib catatan, update saldo, notifikasi, dan `lockForUpdate` sudah ada (`PersetujuanController.php:13-40`); belum ada unique keputusan per level dan pengaman idempoten. | Transaksi + lock + unique `(pengajuan_cuti_id, level)`, hanya pemutus berhak, notifikasi tepat (F-10, AC-L08..L11/L14/L17). | Perlu diubah | M |
| C-04 | Belum ada status `DIBATALKAN`, route batal, atau pelepasan saldo. | Batal hanya saat `DIAJUKAN` dan belum ada keputusan; isi `dibatalkan_pada`, lepas `dalam_proses`, kirim notifikasi (F-11, AC-L13). | Belum ada | M |
| C-05 | Unggah lampiran privat sudah ada (`PengajuanController.php:52`), tetapi belum ada route unduh; halaman hanya menampilkan nama file (`persetujuan.blade.php:8`). | Route unduh berotorisasi pemilik/atasan langsung/HRD; validasi 5 MB dan PDF/JPG/PNG; file tidak dapat diakses lewat URL publik (F-09, AC-L07). | Perlu diubah | M |
| C-06 | Riwayat sendiri sudah ada (`PengajuanController.php:63-66`); belum ada pagination, filter, atau tautan lampiran. | Pagination, filter status/tahun, tautan lampiran, dan tampilan tim untuk Atasan (F-12, AC-R05). | Perlu diubah | S |
| C-07 | Kalender divisi sudah ada (`PersetujuanController.php:43-56`), tetapi menghitung hadir berdasarkan nama dan query per hari (`Divisi.php:12-21`). | Hitung per `user_id`, eksklusi pengguna nonaktif, hilangkan N+1, tambah navigasi bulan (F-13, AC-R06). | Perlu diubah | M |
| C-08 | Tabel dan daftar notifikasi sudah ada (`migration:49-51`; `layouts/app.blade.php:8`); belum ada status baca atau tautan ke pengajuan. | `dibaca_pada`, tandai satu/semua dibaca, tautan pengajuan, badge hanya menghitung yang belum dibaca (F-18, AC-N01..N03). | Perlu diubah | M |
| C-09 | Perhitungan hari kerja dan hari libur sudah ada (`PengajuanCuti.php:38-44`; `hari_liburs`). | Pertahankan; tambah test batas akhir pekan/hari libur (AC-L05). | Ada | S |
| C-10 | Skema cuti belum punya `dibatalkan_pada`, unique keputusan per level, atau index routing. | Migrasi kolom/constraint/index dan domain status `DIBATALKAN` (§6.5, F-11). | Perlu diubah | S |

## 5. Dashboard

| ID | Kondisi repo saat ini | Target PRD | Status | Ukuran |
|---|---|---|---|---|
| D-01 | Dashboard per peran dengan statistik dan 6 notifikasi terbaru sudah ada (`AuthController.php:40-52`; `dashboard.blade.php:3-8`). | Pertahankan; sesuaikan angka setelah modul absensi tersedia (F-20, §3.2). | Ada | S |
| D-02 | Belum ada widget absensi hari ini. | Widget check-in/out dan status hari ini (F-20, F-14). | Belum ada | S |
| D-03 | Belum ada ringkasan antrean persetujuan di dashboard. | Kartu antrean untuk Atasan/HRD sesuai scoping (F-20, F-10). | Belum ada | S |

## 6. Laporan

| ID | Kondisi repo saat ini | Target PRD | Status | Ukuran |
|---|---|---|---|---|
| R-01 | Laporan cuti dengan filter, ringkasan, rincian, CSV, dan cetak sudah ada (`LaporanController.php:10-32`); total memakai `jumlah_hari` penuh, belum irisan periode. | Total hari = irisan hari kerja pengajuan dengan periode filter; filter lengkap; pagination (F-17, AC-R01/R05). | Perlu diubah | M |
| R-02 | CSV dan cetak browser sudah ada (`laporan.blade.php:14`); CSV sudah memakai BOM UTF-8 (`LaporanController.php:27`), tetapi belum ada netralisasi formula dan nama file belum memuat periode (`:31`). | CSV aman dari formula injection, BOM/UTF-8 dipertahankan, nama file memuat periode; cetak tetap (F-17, AC-R04). | Perlu diubah | S |
| R-03 | Route laporan hanya untuk HRD (`web.php:26-27`); Atasan belum punya laporan tim. | Atasan melihat tim langsung, HRD melihat semua, Karyawan mendapat 403 (F-17, AC-R02). | Belum ada | M |
| R-04 | Belum ada laporan absensi. | Rekap absensi per periode/divisi/karyawan + CSV, konsisten dengan T-04 (F-17, AC-R03). | Belum ada | L |

## 7. Audit log

| ID | Kondisi repo saat ini | Target PRD | Status | Ukuran |
|---|---|---|---|---|
| L-01 | `persetujuan_cutis` menyimpan pemutus, level, keputusan, dan catatan (`migration:45-48`); belum ada unique per level. | Pertahankan sebagai jejak keputusan; tambah unique `(pengajuan_cuti_id, level)` lewat C-10; test immutability (NFR-SEC-06). | Ada | S |
| L-02 | Belum ada metadata koreksi absensi dan saldo. | `absensis.dicatat_oleh` + keterangan dan `saldo_cutis.alasan_koreksi`/`dikoreksi_oleh`/`dikoreksi_pada` (F-15/F-07, §6.5). Detail ada di T-03 dan M-08. | Belum ada | M |
| L-03 | Belum ada audit log umum untuk CRUD dan login. | Di luar MVP; direncanakan untuk rilis berikutnya (F-21, §4.3). | Belum ada | L |
| L-04 | Belum ada log operasional terstruktur; konfigurasi log Laravel belum diatur. | Log error, login gagal, dan aksi admin tanpa password/lampiran; retensi ≥ 30 hari (NFR-LOG-01). | Belum ada | M |

## 8. Lintas modul

| ID | Kondisi repo saat ini | Target PRD | Status | Ukuran |
|---|---|---|---|---|
| X-01 | Overlay tanpa `composer.json`, `artisan`, `config/`, `public/index.php`, `tests/`, dan `.env.example` (`docs/ANALISIS_REPO.md` §1.2). | Scaffold Laravel 11/12 + overlay sesuai `README:5-13`, sehingga install/run/test dapat dijalankan. | Belum ada | M |
| X-02 | Tidak ada folder `tests/`, `phpunit.xml`, atau CI (`git ls-files`). | Suite test alur kritis dan CI lint/test (NFR-MNT-02, AC-NF04). | Belum ada | L |
| X-03 | Satu migrasi berisi 10 tabel (`migration:6-57`); target membutuhkan tabel/kolom/constraint baru. | Migrasi bertahap + backfill + rollback yang diuji di MySQL 8 dan SQLite (§6.5, NFR-REL-03). | Perlu diubah | M |
| X-04 | Banyak model memakai `$guarded = []` (mis. `User.php:8`, `PengajuanCuti.php:10`); belum ada kebijakan mass assignment eksplisit. | `$fillable` eksplisit atau hanya array hasil validasi; output pengguna tetap ter-escape (NFR-SEC-08, AC-NF06). | Perlu diubah | M |
| X-05 | Daftar karyawan, laporan, dan riwayat memuat semua baris; belum ada pagination konsisten. | Pagination 25/50/100 di semua daftar dan filter tetap terbawa (NFR-PERF-03, AC-R05). | Perlu diubah | S |
| X-06 | Seeder membuat akun demo berpola `username+123` (`DatabaseSeeder.php:12-44`) dan halaman login menampilkan akun uji (`login.blade.php:11`). | Seeder lokal terpisah dari produksi; produksi hanya membuat akun HRD awal dari environment (NFR-SEC-05, AC-NF05). | Perlu diubah | S |

## Baseline pengujian

Diambil 16 Desember 2026 pada branch `develop`, dibuat dari `main` (commit `5281387`).

| Pemeriksaan | Hasil |
|---|---|
| File test ditemukan | 0 |
| `php artisan test` | Tidak dapat dijalankan: `artisan` tidak ada |
| `composer test` | Tidak dapat dijalankan: `composer.json` tidak ada dan script `test` tidak terdefinisi |
| `php -l` seluruh PHP aplikasi | 31 file diperiksa, 31 lulus, 0 gagal |

**Kesimpulan baseline:** 0 test otomatis, sehingga 0 lulus dan 0 gagal. Baseline sintaks PHP adalah 31/31 lulus. Angka ini bukan bukti perilaku aplikasi; suite test baru dibuat pada X-02.

## Urutan kerja yang disarankan

| Fase | Butir | Alasan |
|---|---|---|
| 0 | X-01, X-02, X-03 | Scaffold, test harness, dan strategi migrasi harus ada sebelum fitur. |
| 1 | A-01..A-04, A-06, M-10 | Auth dan kolom user menjadi fondasi semua modul. |
| 2 | M-01..M-09, M-11 | Master data, terutama `atasan_id`, saldo, dan hari libur. |
| 3 | C-01..C-08, C-10 | Perbaiki cuti dan routing sebelum menambah absensi. |
| 4 | T-01..T-05 | Absensi dan rekap turunan. |
| 5 | D-02, D-03, R-01..R-04 | Dashboard dan laporan memakai data cuti/absensi yang sudah stabil. |
| 6 | X-04..X-06, L-02, L-04 | Hardening, metadata audit MVP, dan log operasional. |
| Di luar MVP | L-03 | Audit log umum ditunda sesuai PRD §4.3. |

Ketergantungan utama: `users.atasan_id` (M-04/M-10) harus selesai sebelum routing cuti (C-02); tabel `absensis` (T-01) harus selesai sebelum koreksi/rekap (T-03/T-04) dan laporan absensi (R-04).
