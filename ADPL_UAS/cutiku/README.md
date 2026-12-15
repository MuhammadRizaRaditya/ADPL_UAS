# CutiKu - Sistem Informasi Pengajuan Cuti Karyawan (Laravel)

File di folder ini adalah "overlay": salin ke atas proyek Laravel baru (Laravel 11 atau 12, PHP 8.2+).

## Cara pasang
1. `composer create-project laravel/laravel cutiku`
2. Salin SEMUA isi folder ini (app, database, public, resources, routes) ke dalam folder `cutiku`, timpa file yang sama.
3. Buka `.env`, ubah/tambahkan:
   - `SESSION_LIFETIME=30`  (sesi habis 30 menit, NFR-01)
   - `APP_LOCALE=id`
   - Database: bawaan SQLite sudah jalan tanpa pengaturan. Untuk MySQL (XAMPP): `DB_CONNECTION=mysql`, `DB_DATABASE=cutiku`, `DB_USERNAME=root`, `DB_PASSWORD=` lalu buat database `cutiku`.
4. `php artisan migrate:fresh --seed`
5. `php artisan serve` lalu buka http://127.0.0.1:8000

## Akun uji
| Peran | Username | Password |
|---|---|---|
| Admin HRD | hrd | hrd123 |
| Atasan (Teknologi) | budi | budi123 |
| Atasan (Keuangan) | wulan | wulan123 |
| Karyawan | andi / dewi / rian | andi123 / dewi123 / rian123 |

## Pemetaan ke laporan
- AuthController: FR-01 (login, kunci akun 5x, profil dan saldo)
- PengajuanController: FR-02, FR-07 | PersetujuanController: FR-03, FR-08
- LaporanController: FR-04 | AdminController: FR-05, FR-06
- Model: User, Divisi, JenisCuti, SaldoCuti, PengajuanCuti, PersetujuanCuti (jejak audit), Notifikasi
- RBAC lewat middleware `Peran`, password di-hash (bcrypt), CSRF otomatis, transaksi DB untuk status + saldo.

## Catatan
- Ekspor Excel berupa CSV (bisa dibuka di Excel). PDF lewat tombol Cetak > Simpan sebagai PDF di browser.
- Lampiran tersimpan di storage/app/private/lampiran.
- Notifikasi berupa daftar di dashboard (belum email).
