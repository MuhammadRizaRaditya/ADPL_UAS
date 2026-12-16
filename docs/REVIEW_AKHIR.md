# Review Akhir Implementasi CutiKu

- **Tanggal:** 16 Desember 2026
- **Branch / commit:** `chore/delivery` @ `bea5b5c`
- **Sifat:** review independen, mode baca saja (tidak mengubah kode aplikasi; hanya menulis dokumen ini)
- **Acuan:** `docs/PRD.md` (terutama §3, §4, §5, §6, §9), `docs/ERD.md`, `README.md`, `AGENTS.md`, kode di `ADPL_UAS/cutiku/`
- **Verifikasi yang dijalankan:** `php artisan test` (182 tes, 1.055 assertion, lulus), `php artisan test --coverage --min=80` (coverage 94.5%), `vendor/bin/pint --test` (lulus), Docker build + `docker compose up --build` (app & db healthy, `/up` dan `/login` 200, seed 9 user/9 employee/27 saldo)

> **Catatan penting:** beberapa permintaan pengembangan setelah PRD secara sadar mengubah desain PRD: tabel Inggris (`employees`, `leave_requests`, dll.), pemisahan `employees` dari `users`, role uppercase `KARYAWAN/ATASAN/HRD`, middleware `role_required`, status cuti `PENDING_ATASAN/PENDING_HRD/APPROVED/REJECTED/CANCELLED`, dan saldo dipotong hanya saat HRD menyetujui. Review ini menilai implementasi terhadap PRD apa adanya, sambil menandai bagian yang merupakan **perubahan desain yang disengaja** agar tidak salah dibaca sebagai regresi.

## Ringkasan eksekutif

| Area | Hasil |
|---|---|
| Auth & RBAC | Kuat; AC-A01–A07 hampir seluruhnya lulus. Celah utama: sebagian matriks hak akses §3.2 tidak tersedia untuk Atasan/HRD (laporan tim, kalender HRD, riwayat semua). |
| Master data | CRUD utama berjalan dan teruji, tetapi beberapa aturan PRD belum ada: saldo tahun depan saat karyawan dibuat, `must_change_password` saat dibuat HRD, guard nonaktifkan diri/HRD terakhir/atasan bersubordinate, CRUD hari libur, inisialisasi/koreksi saldo. |
| Cuti | Alur baru `PENDING_ATASAN → PENDING_HRD → APPROVED/REJECTED/CANCELLED` berjalan dan teruji; penguncian saldo saat approval aman. Gap terhadap PRD: aturan masa kerja 12 bulan, validasi tanggal lampau/lintas tahun, routing atasan nonaktif/atasan mengajukan, lampiran belum bisa diunduh terotorisasi, notifikasi dan tabel `persetujuan_cutis` tidak dipakai. |
| Absensi | Check-in/out, TELAT, rekap baris, dan koreksi HRD berjalan. Gap: check-in belum menolak akhir pekan/hari libur/cuti APPROVED; rekap turunan `CUTI`/`ALPA`/konflik belum ada; koreksi `HADIR` tanpa `jam_masuk` masih lolos. |
| Laporan & notifikasi | Laporan HRD periode/departemen + CSV/XLSX berjalan; filter status/jenis dan prorata hari kerja belum ada; CSV belum menetralkan formula injection; notifikasi N01–N03 belum diimplementasikan. |
| Non-fungsional | Security headers, CSRF, cookie, escaping, upload, IDOR test, CI, Docker, coverage sudah baik. N+1 pada kalender legacy, dokumentasi `AGENTS.md` stale, dan 6 model legacy masih `$guarded = []`. |

Perhitungan status 57 acceptance criteria: **20 Lulus, 24 Sebagian, 13 Gagal** (rincian di bawah).

## 1. Matriks Acceptance Criteria

### 1.1 Autentikasi dan hak akses

| ID | Status | Bukti | Catatan |
|---|---|---|---|
| AC-A01 | Lulus | `AuthController.php:22-55`; `tests/Feature/AuthTest.php::test_login_sukses_diarahkan_ke_dashboard_sesuai_peran` | Sesi diregenerasi dan dashboard berbeda per peran. |
| AC-A02 | Lulus | `AuthController.php:33-48`; `EmployeeController.php:179-189`; `AuthTest.php::test_login_lima_kali_gagal_mengunci_sementara_lalu_pulih_setelah_15_menit`, `test_hrd_reset_password_membuka_kunci_dan_mewajibkan_ganti_password` | Lock 15 menit, unlock oleh HRD lewat reset password. |
| AC-A03 | Lulus | `app/Http/Middleware/EnsureAccountReady.php:12-28`; `AuthTest.php::test_akun_dinonaktifkan_saat_sesi_berjalan_dikeluarkan_dari_semua_route` | Middleware web global mengecek akun nonaktif. |
| AC-A04 | Sebagian | `routes/web.php:32-78`; `RbacTest.php::test_matriks_akses_setiap_peran_ke_endpoint_penting` | Atasan tidak melihat seluruh divisi (sudah benar), tetapi matriks §3.2 belum penuh: `/laporan` hanya HRD (Atasan 403), `/kalender` hanya ATASAN (HRD 403), `/riwayat` HRD 403, HRD tidak melihat riwayat cuti semua. |
| AC-A05 | Lulus | `SecurityHardeningTest.php::test_post_tanpa_token_csrf_ditolak_419`, `test_form_penting_memiliki_token_csrf_dan_post_dengan_token_diterima`; seluruh form POST memakai `@csrf` | — |
| AC-A06 | Lulus | `EmployeeController.php:179-189`; `EnsureAccountReady.php:24-26`; `AuthTest.php::test_hrd_reset_password_membuka_kunci_dan_mewajibkan_ganti_password` | Password lama tidak berlaku dan pengguna dipaksa ke `/password`. |
| AC-A07 | Lulus | `PasswordController.php:16-39`; `AuthTest.php::test_ganti_password_memverifikasi_password_lama_dan_menyimpan_hash_baru` | Hash tersimpan dan login berikutnya memakai password baru. |

### 1.2 Master karyawan dan organisasi

| ID | Status | Bukti | Catatan |
|---|---|---|---|
| AC-E01 | Sebagian | `EmployeeController.php:57-95`; `HrdMasterDataTest.php::test_hrd_menambah_karyawan_membuat_akun_dan_leave_balances_otomatis` | User + employee + saldo tahun berjalan dibuat. **Tidak** membuat saldo tahun depan dan **tidak** men-set `must_change_password = true` (default `false` di `User.php`). |
| AC-E02 | Sebagian | `PersetujuanController.php:17-29` (filter `manager_id` dinamis); `EmployeeController.php:107-146` | Pengajuan `PENDING_ATASAN` mengikuti atasan saat ini, dan keputusan yang sudah lewat tidak berubah. Nama status berbeda dari PRD; tidak ada tes khusus perpindahan atasan. |
| AC-E03 | Sebagian | `EmployeeController.php:149-167` | Sesi berakhir otomatis saat akun nonaktif (`EnsureAccountReady.php:16-21`), tetapi HRD bisa menonaktifkan diri sendiri atau HRD aktif terakhir karena tidak ada guard. |
| AC-E04 | Sebagian | `EmployeeController.php:196-232`; `HrdMasterDataTest.php::test_validasi_server_menolak_data_karyawan_tidak_valid` | `username`, `nip`, dan `role` tervalidasi. Kolom `email` tidak ada di skema; `users.nik` diisi dari NIP tetapi tidak divalidasi unik terpisah terhadap `users.nik` (hanya `employees.nip`). |
| AC-E05 | Lulus | `DepartmentController.php`; `HrdMasterDataTest.php::test_hrd_crud_departemen_dan_audit` | Nama unik dan hapus ditolak bila masih dipakai karyawan. |
| AC-E06 | Lulus | `LeaveTypeController.php`; `PengajuanController.php:56-59`; `HrdMasterDataTest.php::test_hrd_crud_jenis_cuti_dan_jatah_tahunan` | Semua atribut tervalidasi; jenis nonaktif tidak muncul di form dan ditolak saat request langsung; hapus ditolak bila dipakai. |
| AC-E07 | Sebagian | `LeaveRequest.php:65-83`; `PengajuanController.php:66` | Tabel `hari_liburs` dipakai untuk menghitung hari kerja (dites `LeaveWorkflowTest::test_hitung_hari_kerja_mengabaikan_akhir_pekan_dan_hari_libur`). CRUD hari libur dan validasi tanggal duplikat belum ada. |
| AC-E08 | Gagal | `leave_balances` unique constraint (`2026_12_16_000000_create_hris_tables.php`); tidak ada endpoint inisialisasi/koreksi saldo di `routes/web.php` | Inisialisasi massal dan koreksi saldo beralasan (kuota/terpakai, invariant) belum diimplementasikan. |
| AC-E09 | Lulus | `EmployeeController.php:21-50`; `HrdMasterDataTest.php::test_daftar_karyawan_dengan_pencarian_filter_dan_pagination` | Pagination bekerja, filter departemen/jabatan/peran/status/role tersedia (ukuran halaman 10, bukan 25). |
| AC-E10 | Gagal | `EmployeeController.php:149-167`; `EmployeeController.php:119-137` | Tidak ada penolakan menonaktifkan/mengubah role atasan yang masih memiliki bawahan. |

### 1.3 Pengajuan dan persetujuan cuti

| ID | Status | Bukti | Catatan |
|---|---|---|---|
| AC-L01 | Sebagian | `PengajuanController.php:28-110`; `LeaveRequest.php:32-36`; `LeaveWorkflowTest.php::test_pengajuan_tanpa_atasan_langsung_pending_hrd` | Status awal sekarang `PENDING_ATASAN`/`PENDING_HRD` (perubahan desain yang diminta). `dalam_proses` tidak direservasi dan notifikasi tidak dikirim. |
| AC-L02 | Lulus | `PengajuanController.php:75-87`; `LeaveWorkflowTest.php::test_pengajuan_ditolak_bila_saldo_tidak_cukup` | Tidak ada baris pengajuan dibuat dan saldo tidak berubah. |
| AC-L03 | Sebagian | `PersetujuanController.php:104-128`, `209-233`; `LeaveWorkflowTest.php::test_konkurensi_dua_persetujuan_bersamaan_tidak_memotong_dua_kali` | Approval memakai transaksi + `lockForUpdate` baris saldo + update status bersyarat sehingga potongan ganda tercegah. Namun tes konkurensi hanya berurutan di SQLite, belum paralel di MySQL 8; submission tidak mereservasi `dalam_proses`. |
| AC-L04 | Lulus | `LeaveRequest.php:85-92`; `PengajuanController.php:71-73`; `LeaveWorkflowTest.php:96-119` | Overlap dengan status aktif ditolak. Tanggal bersambung tidak tumpang tindih secara logika query. |
| AC-L05 | Lulus | `LeaveRequest.php:65-83`; `PengajuanController.php:64-69`; `LeaveWorkflowTest.php::test_hitung_hari_kerja_mengabaikan_akhir_pekan_dan_hari_libur` | Sabtu/Minggu dan `hari_liburs` diabaikan; `jumlah_hari` yang disimpan ditampilkan di riwayat. Tidak ada preview langsung di form. |
| AC-L06 | Gagal | `PengajuanController.php:28-110` | Tidak ada pengecekan masa kerja 12 bulan/tanggal masuk untuk cuti tahunan. |
| AC-L07 | Sebagian | `PengajuanController.php:30-62`, `92`; `LeaveWorkflowTest.php::test_lampiran_wajib_dan_validasi_tipe_serta_ukuran`; `SecurityHardeningTest.php::test_upload_file_berbahaya_ditolak_dan_tidak_disimpan` | Validasi wajib/tipe/ukuran dan penyimpanan privat (`config/filesystems.php`, root `storage/app/private`) sudah ada. Route unduh terotorisasi untuk pemilik/atasan/HRD belum ada. |
| AC-L08 | Sebagian | `PersetujuanController.php:68-101`; `LeaveWorkflowTest.php::test_alur_lengkap_approve_saldo_dipotong_dan_dikembalikan_saat_override_reject` | Transisi atasan → `PENDING_HRD` dan saldo belum berubah sudah benar. Status berbeda dari PRD, tidak ada baris `persetujuan_cutis` level 1, tidak ada notifikasi HRD. |
| AC-L09 | Sebagian | `PersetujuanController.php:61-98`; `LeaveWorkflowTest.php::test_reject_di_tahap_atasan_dan_hrd_wajib_alasan_dan_saldo_tidak_berubah` | Alasan wajib dan status `REJECTED` benar. Tidak ada `dalam_proses` untuk dilepas dan tidak ada notifikasi karyawan. |
| AC-L10 | Sebagian | `PersetujuanController.php:103-131`, `209-233`; `LeaveWorkflowTest.php::test_alur_lengkap_approve_saldo_dipotong_dan_dikembalikan_saat_override_reject` | HRD approve menambah `terpakai` dalam transaksi. Tidak ada baris `persetujuan_cutis` level 2 dan tidak ada notifikasi. |
| AC-L11 | Sebagian | `PersetujuanController.php:61-64`, `103-129`; `LeaveWorkflowTest.php::test_reject_di_tahap_atasan_dan_hrd_wajib_alasan_dan_saldo_tidak_berubah` | Tolak wajib alasan dan status `REJECTED` benar. Tidak ada `dalam_proses`/notifikasi. |
| AC-L12 | Gagal | `PengajuanController.php:89-91` | Hanya mengecek `manager_id` kosong. Atasan yang mengajukan (jika punya `manager_id`) dan bawahan dengan atasan nonaktif tetap masuk `PENDING_ATASAN`, padahal PRD meminta langsung ke HRD. |
| AC-L13 | Sebagian | `PengajuanController.php:123-154`; `LeaveWorkflowTest.php::test_cancel_oleh_pemohon_hanya_selama_belum_approved_dan_cek_kepemilikan` | Pembatalan oleh pemilik, `dibatalkan_pada`, dan larangan setelah `APPROVED` bekerja. Status memakai `CANCELLED` dan masih bisa batal pada `PENDING_HRD` (sesuai permintaan baru, berbeda dari PRD yang melarang setelah level 1). |
| AC-L14 | Lulus | `PersetujuanController.php:76-98`, `104-129`, `154-187`; `LeaveWorkflowTest.php::test_transisi_tidak_sah_ditolak`, `test_konkurensi_dua_persetujuan_bersamaan_tidak_memotong_dua_kali` | Row lock + update bersyarat mencegah dua keputusan; pesan memuat "sudah diproses". Catatan: tidak ada tabel keputusan per level dan tes paralel MySQL belum ada. |
| AC-L15 | Sebagian | `PengajuanController.php:30-35`, `56-59`; `LeaveWorkflowTest.php:96-119` | `selesai < mulai` dan jenis nonaktif ditolak. Tanggal mulai lampau dan cuti lintas tahun belum ditolak. |
| AC-L16 | Lulus | `routes/web.php:34-39`; `RbacTest.php::test_matriks_akses_setiap_peran_ke_endpoint_penting`; `LeaveWorkflowTest.php::test_batas_akses_inbox_dan_proses_persetujuan` | HRD mendapat 403 di `/ajukan` dan `/riwayat`. |
| AC-L17 | Lulus | `PengajuanController.php:123-130`; `PersetujuanController.php:68-74`; `SecurityHardeningTest.php::test_idor_endpoint_berbasis_id_karyawan_dan_pengajuan`; `LeaveWorkflowTest.php::test_batas_akses_inbox_dan_proses_persetujuan` | Pengajuan milik orang lain ditolak 403, data tidak berubah. |

### 1.4 Absensi

| ID | Status | Bukti | Catatan |
|---|---|---|---|
| AC-AT01 | Lulus | `AttendanceController.php:35-65`; `AttendanceTest.php::test_check_in_dan_check_out_berhasil_untuk_semua_peran`, `test_check_in_ganda_ditolak` | Satu baris per hari; check-in kedua ditolak; status `TELAT` untuk terlambat (perubahan desain yang diminta). |
| AC-AT02 | Gagal | `AttendanceController.php:35-60` | Check-in tidak memeriksa hari Sabtu/Minggu maupun `hari_liburs`. |
| AC-AT03 | Gagal | `AttendanceController.php:35-60` | Check-in tidak memeriksa `leave_requests` berstatus `APPROVED` pada tanggal hari ini. |
| AC-AT04 | Lulus | `AttendanceController.php:67-93`; `AttendanceTest.php::test_check_out_harus_setelah_check_in_dan_tidak_bisa_dua_kali` | Check-out tanpa check-in, sebelum/sama dengan jam masuk, dan kedua kali ditolak. |
| AC-AT05 | Sebagian | `AttendanceController.php:138-199`; `AttendanceTest.php::test_koreksi_absensi_hrd_wajib_alasan_dan_tercatat_di_audit_log` | Upsert, alasan wajib, status domain, pelaku `dicatat_oleh`, dan audit ada; Karyawan/Atasan 403. Namun `HADIR` tanpa `jam_masuk` belum ditolak dan `ALPA` masih diterima sebagai input manual (PRD menyebut `ALPA` status turunan). |
| AC-AT06 | Gagal | `AttendanceController.php:112-135`; `LaporanController.php:20-34` | Rekap saat ini hanya daftar baris absensi. Matriks bulanan turunan `CUTI`, `ALPA`, hari kosong untuk masa depan, batas masa kerja, akhir pekan, dan hari libur belum ada. |
| AC-AT07 | Gagal | Tidak ada implementasi/temuan di `AttendanceController.php`/`LaporanController.php` | Konflik `HADIR` pada cuti `APPROVED`, perhitungan `CUTI` menang, dan jumlah konflik HRD belum ada. |
| AC-AT08 | Lulus | `AttendanceController.php:19-33`, `96-108`, `112-135`; `AttendanceTest.php::test_riwayat_absensi_pribadi_dengan_filter_bulan`, `test_atasan_hanya_melihat_rekap_bawahan_langsung`, `test_hrd_rekap_seluruh_karyawan_dengan_filter_departemen_bulan_dan_status` | Scoping karyawan/atasan/HRD sesuai peran untuk daftar absensi. |

### 1.5 Laporan dan notifikasi

| ID | Status | Bukti | Catatan |
|---|---|---|---|
| AC-R01 | Sebagian | `LaporanController.php:15-34`, `127-134`; `DashboardReportTest.php::test_laporan_hrd_filter_periode_departemen_dan_ringkasan` | Filter periode dan departemen ada; filter status/jenis belum ada. Ringkasan menjumlah `jumlah_hari` penuh untuk pengajuan yang beririsan, bukan hari kerja irisan periode. |
| AC-R02 | Sebagian | `routes/web.php:46-49`; `DashboardReportTest.php::test_hanya_hrd_yang_bisa_mengakses_laporan_dan_ekspor` | Karyawan 403 dan HRD melihat semua; laporan tim untuk Atasan belum ada (Atasan 403). |
| AC-R03 | Lulus | `LaporanController.php:25-29`, `118-125`; `DashboardReportTest.php::test_laporan_hrd_filter_periode_departemen_dan_ringkasan` | Ringkasan status dihitung dari query yang sama dengan rincian; tidak ada duplikasi baris. |
| AC-R04 | Sebagian | `LaporanController.php:136-146` | UTF-8 BOM dan nama file periode sudah ada. Nilai sel yang diawali `=`, `+`, `-`, `@` belum dinetralkan pada CSV (formula injection). |
| AC-R05 | Sebagian | `EmployeeController.php:49`; `LaporanController.php:20-23`; `PengajuanController.php:113-120` | Pagination + `withQueryString` ada untuk daftar HRD dan laporan, tetapi default 10/15 bukan 25; riwayat pribadi memakai `get()` tanpa pagination. |
| AC-R06 | Gagal | `PersetujuanController.php:193-206`; `Divisi.php:17-26`; `routes/web.php:44` | Kalender masih memakai tabel legacy `pengajuan_cutis`/`users` dan bukan `leave_requests`/`employees`; menghitung nama unik (dua karyawan bernama sama bisa terhitung satu) dan belum menguji karyawan nonaktif. |
| AC-N01 | Gagal | `PengajuanController.php:94-108`; `PersetujuanController.php:76-129` | Alur cuti baru tidak membuat notifikasi ke pemutus/karyawan/atasan; yang tersisa hanya hitungan `Notifikasi` legacy di layout. |
| AC-N02 | Gagal | `routes/web.php`; model `Notifikasi.php`; tabel `notifikasis` legacy | Belum ada route/aksi tandai dibaca, kolom `dibaca_pada`, atau pengecekan kepemilikan notifikasi. |
| AC-N03 | Gagal | Tidak ada view/route notifikasi baru | Tautan notifikasi ke pengajuan dan penanganan objek hilang belum ada. |

### 1.6 Non-fungsional

| ID | Status | Bukti | Catatan |
|---|---|---|---|
| AC-NF01 | Gagal | `PersetujuanController.php:199-201`; `Divisi.php:17-21`; `DashboardReportTest.php::test_query_dashboard_dan_laporan_tidak_n_plus_one` | Belum ada uji beban p95. Tes query hanya memastikan dashboard/laporan ≤25 query; kalender legacy melakukan 1 query per hari (N+1, bisa >30 query), melanggar target ≤15 query. |
| AC-NF02 | Sebagian | Riwayat commit migrasi; `docker-compose.yml`; `docs/ERD.md:162-181` | Migrasi SQLite (`migrate:fresh`, rollback step sebelumnya) dan migrasi MySQL via Compose up sudah teruji; rollback MySQL dan simulasi backup/restore RPO/RTO belum ada. |
| AC-NF03 | Sebagian | `resources/views/**`; `public/css/cutiku.css` | Form baru memakai `<label>`, fokus terlihat, dan layout responsif; belum ada audit aksesibilitas formal (keyboard/screen reader/kontras) dan beberapa tampilan legacy masih padat. |
| AC-NF04 | Lulus | `.github/workflows/ci.yml`; `phpunit.xml`; `tests/Feature/*` | CI lint (Pint + `php -l`), tes coverage min 80 (PCOV), dan build/smoke Docker tersedia. 182 tes lulus, coverage 94.5%. |
| AC-NF05 | Sebagian | `resources/views/login.blade.php`; `DatabaseSeeder.php:33-49`, `79-123`; `docker-compose.yml`; `phpunit.xml` | Password demo di halaman login sudah dihapus dan seeder mewajibkan env `SEED_PASSWORD`. Namun seeder selalu membuat 9 akun demo (bukan hanya akun HRD awal untuk produksi); Compose memakai default demo `SEED_PASSWORD=password` / `DB_PASSWORD=cutiku` / root `root` (lokal demo). |
| AC-NF06 | Sebagian | `User.php:20-24`, `Employee.php:12-16`, dll. vs `PengajuanCuti.php:11`, `JenisCuti.php:9`, `Divisi.php:9`, `Notifikasi.php:9`, `PersetujuanCuti.php:9`, `SaldoCuti.php:9`; `SecurityHardeningTest.php::test_output_pengguna_di_escape_untuk_mencegah_xss` | Model baru memakai `$fillable`, validasi memakai data tervalidasi, output ter-escape (dites). Enam model legacy masih `protected $guarded = []`, bertentangan dengan target PRD/AGENTS. |

## 2. Audit keamanan, validasi, race condition, dan performa

### 2.1 Otorisasi / IDOR — tidak ada bypass kritis ditemukan
- Semua endpoint ber-`{employee}` (`show`, `edit`, `update`, `toggle`, `reset-password`) memakai `EmployeeAccess::can_access_employee` (`EmployeeController.php:98-194`, `EmployeeAccess.php:11-31`); endpoint koreksi absensi juga memakainya (`AttendanceController.php:160-164`).
- `riwayat/{id}/batal` mengecek kepemilikan employee (`PengajuanController.php:123-130`); `persetujuan/{id}` Atasan mengecek `manager_id` bawahan langsung (`PersetujuanController.php:68-74`); override khusus HRD lewat `role_required:HRD` (`routes/web.php:51`).
- Semua endpoint master data dan laporan dibatasi `role_required:HRD`; tidak ada endpoint yang menerima ID karyawan tanpa pengecekan.
- Bukti tes: `RbacTest.php::test_matriks_akses_setiap_peran_ke_endpoint_penting`, `test_manipulasi_id_di_url_ditolak_403`; `SecurityHardeningTest.php::test_idor_endpoint_berbasis_id_karyawan_dan_pengajuan`; `LeaveWorkflowTest.php::test_batas_akses_inbox_dan_proses_persetujuan`.
- Catatan pertahanan berlapis: `PersetujuanController::override` mengandalkan middleware route (tidak ada `abort_unless` role di method), sehingga jika suatu saat route dipindah tanpa middleware, method akan terbuka bagi peran lain. Temuan prioritas rendah.

### 2.2 Validasi yang terlewat
1. **Cuti:** tidak ada aturan masa kerja 12 bulan (AC-L06), tanggal mulai lampau/lintas tahun (AC-L15), pengecekan `manager` aktif/atasan mengajukan (AC-L12), dan unduh lampiran terotorisasi (AC-L07).
2. **Absensi:** check-in tidak memeriksa weekend/hari libur (AC-AT02) dan cuti `APPROVED` (AC-AT03); koreksi HRD menerima `HADIR` tanpa `jam_masuk` dan menerima `ALPA` manual (AC-AT05); rekap turunan/konflik belum ada (AC-AT06/07).
3. **Karyawan:** HRD tidak bisa/tidak dipaksa `must_change_password` saat membuat karyawan (AC-E01); tidak ada guard menonaktifkan diri/HRD terakhir/atasan bersubordinate (AC-E03/E10); `users.nik` tidak divalidasi unik terpisah (AC-E04).
4. **Laporan:** filter status/jenis cuti belum ada; total hari tidak diprorata (AC-R01); CSV belum menetralkan sel formula (AC-R04).
5. **Hari libur & saldo:** belum ada CRUD hari libur dan koreksi/inisialisasi saldo (AC-E07/E08).
6. **Notifikasi:** N01–N03 belum ada.
7. **Profil:** `AuthController::profil` (`AuthController.php:68-71`) masih membaca `User::saldoTahun()` yang memakai tabel legacy `saldo_cutis`, sedangkan master data dan alur cuti baru memakai `leave_balances` (`EmployeeController.php:83-88`, `PersetujuanController.php:216-232`). Karyawan yang dibuat lewat HRD tidak melihat saldonya di halaman profil dan approval tidak tercermin di sana.

### 2.3 Race condition saldo cuti
- **Aman:** persetujuan HRD (`PersetujuanController.php:104-128`, `209-233`) berada dalam `DB::transaction`, mengunci baris `leave_requests`, mengunci baris `leave_balances` dengan `lockForUpdate`, mengecek sisa, menaikkan `terpakai`, lalu melakukan update status bersyarat `where('status', PENDING_HRD)`. Jika dua persetujuan berjalan bersamaan, hanya satu potongan yang lolos; rollback membatalkan increment bila update status gagal. Override juga memakai row lock dan update bersyarat.
- **Belum diuji paralel:** tes `LeaveWorkflowTest.php::test_konkurensi_dua_persetujuan_bersamaan_tidak_memotong_dua_kali` berjalan berurutan di SQLite; belum ada tes dua koneksi/transaksi MySQL 8 simultan.
- **Risiko desain:** submission (`PengajuanController.php:75-87`) hanya membaca saldo tanpa reservasi `dalam_proses` dan tanpa lock; dua pengajuan bersamaan bisa sama-sama lolos tahap submission dan baru salah satunya gagal saat approval HRD. Ini konsisten dengan permintaan "saldo dipotong hanya saat HRD menyetujui", tetapi berbeda dari PRD AC-L01/L03/L13 yang mereservasi `dalam_proses`.
- **Race overlap pengajuan:** `PengajuanController.php:71-73` memeriksa overlap tanpa lock/constraint rentang; dua request bersamaan untuk karyawan/tanggal sama dapat sama-sama lolos pengecekan sebelum insert.
- **Race koreksi absensi:** `AttendanceController.php:173-195` mencari baris lalu insert/update tanpa `lockForUpdate` atau menangkap unique violation; dua koreksi simultan untuk `(employee_id, tanggal)` yang sama berpotensi error 500.

### 2.4 N+1 query
- **Ditemukan:** `PersetujuanController::kalender` (`PersetujuanController.php:199-202`) memanggil `Divisi::cutiNama()` di dalam loop setiap hari; `Divisi::cutiNama` (`Divisi.php:17-21`) menjalankan query baru + eager load `user` per panggilan. Untuk bulan 31 hari berarti ±31+ query (melanggar AC-NF01 ≤15 query).
- **Baik:** Dashboard dan laporan memakai eager loading (`DashboardController.php:30-43`, `53-72`, `85-91`; `LaporanController.php:118-133`); tes `DashboardReportTest.php::test_query_dashboard_dan_laporan_tidak_n_plus_one` menjaga batas ≤25 query (catatan: ambang tes lebih longgar dari target PRD ≤15). Daftar karyawan/riwayat/persetujuan juga memakai `with()`.

## 3. Konsistensi dokumentasi

| Dokumen | Status | Ketidaksesuaian |
|---|---|---|
| `AGENTS.md` | **Sangat stale** | Masih menyebut repo overlay tanpa scaffold/vendor/tests/CI (`AGENTS.md:9, 24-26, 98`), role lowercase `karyawan/atasan/hrd` (`:112`) padahal kode uppercase; middleware `Peran` (`:24, 85, 109, 119`) padahal sudah `RoleRequired`/`role_required`; status cuti `DIAJUKAN/DISETUJUI_ATASAN` (`:111`) padahal `PENDING_ATASAN/PENDING_HRD/APPROVED/REJECTED/CANCELLED`; jumlah 5 controller/7 model (`:84-86`) padahal 12 controller/15 model; daftar route/view/tabel lama. |
| `docs/ERD.md` | Sebagian konsisten | Sudah memuat tabel target, kolom `must_change_password`, `terkunci_sampai`, status cuti baru, `catatan`, `diproses_oleh`, dan pemetaan tabel legacy. Masih kurang detail domain status `attendances` (`HADIR|...` belum menyebut `TELAT/IZIN/SAKIT/DINAS_LUAR/ALPA`), dan tidak menjelaskan bahwa `Profil` masih membaca tabel legacy `saldo_cutis` serta bahwa `kalender` masih legacy. |
| `ADPL_UAS/cutiku/README.md` & `README.md` root | Sebagian besar konsisten | Sudah sesuai fitur yang ada, akun demo, env `SEED_PASSWORD`, lokal/Docker, tes/coverage 94.5%, CI, dan screenshot. Perlu disclaimer bahwa fitur PRD yang belum ada (notifikasi, rekap turunan absensi, CRUD hari libur/koreksi saldo, unduh lampiran, aturan 12 bulan) belum tersedia; klaim "audit log seluruh perubahan status/data" sedikit berlebihan karena reset password/login tidak diaudit. |
| `docs/PRD.md` | Perlu addendum | PRD masih memakai skema Indonesia/lama (`users.atasan_id`, `pengajuan_cutis`, `dalam_proses`) dan status `DIAJUKAN`, berbeda dari implementasi final. Sebaiknya tambahkan catatan revisi/ADR yang merujuk keputusan skema Inggris dan alur status baru agar pembaca tidak mengira semua gap adalah bug. |

## 4. Temuan berurut prioritas dan rekomendasi

| ID | Prioritas | Temuan | Bukti | Rekomendasi |
|---|---|---|---|---|
| F-01 | **Tinggi** | Aturan cuti PRD belum lengkap: masa kerja 12 bulan, tolak tanggal lampau/lintas tahun, routing atasan nonaktif/atasan mengajukan langsung ke HRD. | `PengajuanController.php:28-91`; AC-L06/L12/L15 | Tambah validasi + query status atasan aktif/role pemohon; tambah feature test untuk setiap kasus. |
| F-02 | **Tinggi** | Check-in absensi belum menolak akhir pekan/hari libur dan cuti `APPROVED`; rekap turunan `CUTI`/`ALPA`/konflik belum ada. | `AttendanceController.php:35-60`, `112-135`; AC-AT02/03/06/07 | Tambah cek `isWeekend`/`hari_liburs`/leave approved; bangun rekap turunan dan konflik; tes. |
| F-03 | **Tinggi** | Endpoint HRD karyawan belum melindungi diri sendiri, HRD aktif terakhir, dan atasan dengan bawahan; karyawan baru belum dibuat saldo tahun depan dan `must_change_password`. | `EmployeeController.php:57-95`, `149-167`; AC-E01/E03/E10 | Tambah guard pada toggle/update role; buat saldo tahun berjalan + tahun depan; set `must_change_password=true`; tes. |
| F-04 | **Tinggi** | Profil masih membaca `saldo_cutis` legacy, tidak konsisten dengan `leave_balances`. | `AuthController.php:68-71`, `User.php:73-76` vs `EmployeeController.php:83-88`, `PersetujuanController.php:216-232` | Pindahkan halaman profil ke `LeaveBalance` + `LeaveType`; tambah tes saldo pasca-approve dan karyawan baru. |
| F-05 | **Tinggi** | CSV belum menetralkan formula injection (`=`, `+`, `-`, `@`). | `LaporanController.php:136-146`; AC-R04 | Sanitasi nilai string CSV (prefix `'` atau format aman) dan tes. |
| F-06 | **Tinggi** | Matriks akses §3.2 belum lengkap: Atasan tidak punya laporan tim; HRD tidak punya kalender/riwayat semua; `/kalender` masih legacy dan N+1. | `routes/web.php:32-78`; `PersetujuanController.php:193-206`; `Divisi.php:17-21`; AC-A04/R02/R06/NF01 | Putuskan scope final, tambahkan endpoint laporan tim/kalender baru berbasis `leave_requests`/`employees` dengan query batch; tes per peran & query count ≤15. |
| F-07 | **Tinggi** | Race condition: submission cuti tidak mengunci overlap/saldo, dan tes konkurensi belum paralel MySQL; koreksi absensi bisa bentrok unique. | `PengajuanController.php:71-87`; `AttendanceController.php:173-195`; AC-L03 | Tambah lock/transaksi pada pengecekan overlap/saldo, constraint/upsert tahan race, dan tes dua transaksi MySQL nyata (atau setidaknya uji balapan di Docker MySQL). |
| F-08 | **Sedang** | Fitur PRD belum ada: CRUD hari libur, inisialisasi/koreksi saldo, konfirmasi/unduh lampiran terotorisasi, notifikasi N01–N03, filter status/jenis + prorata laporan. | AC-E07/E08/L07/R01/N01-N03 | Implementasikan bertahap sesuai prioritas produk; tambahkan tes tiap acceptance criterion. |
| F-09 | **Sedang** | Koreksi absensi menerima `HADIR` tanpa `jam_masuk` dan menerima `ALPA` sebagai input manual. | `AttendanceController.php:140-171`; AC-AT05 | Validasi kondisional: `HADIR/TELAT` wajib `jam_masuk`, tolak `ALPA` manual; tes. |
| F-10 | **Sedang** | 6 model legacy masih `$guarded = []`; duplikasi `users.nik` belum tervalidasi. | `PengajuanCuti.php:11`, `JenisCuti.php:9`, `Divisi.php:9`, `Notifikasi.php:9`, `PersetujuanCuti.php:9`, `SaldoCuti.php:9`; `EmployeeController.php:198-208`; AC-NF06/E04 | Ganti ke `$fillable` atau hapus model legacy yang tidak dipakai; validasi unique `users.nik`; tes field tambahan. |
| F-11 | **Sedang** | Dokumentasi `AGENTS.md` stale; PRD perlu addendum; README perlu disclaimer fitur belum ada. | Bagian 3 di atas | Perbarui AGENTS.md (skema, role, middleware, status, perintah tes/CI), tambah addendum PRD/ERD, rapikan klaim README. |
| F-12 | **Rendah** | Pagination default 10/15 (bukan 25) dan riwayat pribadi tanpa pagination; tes query memakai ambang 25 (bukan 15); `override` tidak cek role di method; seeder selalu membuat 9 akun demo walau production butuh hanya HRD awal. | `EmployeeController.php:49`; `LaporanController.php:20-23`; `PengajuanController.php:113-120`; `DashboardReportTest.php:335`; `PersetujuanController.php:138`; `DatabaseSeeder.php:33-49`; AC-NF05/R05/NF01 | Samakan page size 25 + paginate riwayat; perketat ambang query ke 15; tambah guard role di method override; pisahkan seeder demo/produksi. |

### Rekomendasi urutan perbaikan
1. **Gelombang 1 (keamanan & aturan inti):** F-01, F-02, F-03, F-04, F-05.
2. **Gelombang 2 (race & integritas):** F-07, F-09, F-10.
3. **Gelombang 3 (kelengkapan PRD):** F-06, F-08.
4. **Gelombang 4 (dokumentasi & kerapian):** F-11, F-12.

Setiap perbaikan sebaiknya disertai feature test baru dan dijalankan bersama `php artisan test --coverage --min=80`, `vendor/bin/pint --test`, serta build Docker.

## 5. Status perbaikan Gelombang 1 (setelah review)

Gelombang 1 yang dipilih pengguna (**F-01 s/d F-05**) sudah diperbaiki setelah dokumen review ini dibuat pada commit `bea5b5c`; temuan F-06 s/d F-12 masih terbuka.

| Temuan | Status | Perubahan | Tes |
|---|---|---|---|
| F-01 | Selesai | `PengajuanController.php`: validasi masa kerja 12 bulan cuti tahunan, tolak tanggal mulai lampau dan cuti lintas tahun, routing `PENDING_HRD` untuk pemohon berperan Atasan atau atasan nonaktif. | `LeaveWorkflowTest::test_aturan_masa_kerja_dan_validasi_tanggal_cuti_tahunan`, `test_routing_ke_hrd_untuk_atasan_dan_atasan_nonaktif` |
| F-02 | Selesai | `AttendanceController.php`: tolak check-in akhir pekan, hari libur, dan cuti `APPROVED`; tambah `AttendanceRecap` + partial rekap turunan (`CUTI`/`ALPA`/`KONFLIK`) di halaman absensi pribadi, tim, dan HRD. | `AttendanceTest::test_check_in_ditolak_pada_akhir_pekan_dan_hari_libur`, `test_check_in_ditolak_saat_cuti_approved_dan_cuti_pending_tidak_memblokir`, `test_rekap_turunan_menghitung_cuti_alpa_konflik_dan_abaikan_libur_akhir_pekan_masa_depan` |
| F-03 | Selesai | `EmployeeController.php`: saldo tahun berjalan + tahun depan saat karyawan dibuat, `must_change_password = true`; guard nonaktifkan diri/HRD terakhir/atasan bersubordinate dan ubah role atasan bersubordinate/HRD terakhir. | `HrdMasterDataTest::test_hrd_menambah_karyawan_membuat_akun_dan_leave_balances_otomatis`, `test_hrd_tidak_bisa_menonaktifkan_diri_hrd_terakhir_dan_atasan_bersubordinate` |
| F-04 | Selesai | `AuthController::profil` dan `profil.blade.php` membaca `LeaveBalance` + `LeaveType` (bukan `SaldoCuti` legacy). | `AuthTest::test_profil_menampilkan_saldo_dari_leave_balances` |
| F-05 | Selesai | `LaporanController::csv` menetralkan sel string yang diawali `=`, `+`, `-`, `@` dengan prefix `'`. | `DashboardReportTest::test_ekspor_csv_menetralkan_formula_injection` |

Verifikasi setelah perbaikan: `php artisan test` lulus **190 tes, 1.118 assertion**; `vendor/bin/pint --test` lulus.
