# ERD — CutiKu

- **Tanggal:** 16 Desember 2026
- **Branch:** `feat/database`
- **Migrasi:** `database/migrations/2026_12_16_000000_create_hris_tables.php`
- **Database:** SQLite 3 (pengembangan/test), MySQL 8 (produksi)

Dokumen ini menggambarkan skema target pada branch `feat/database`. Skema lama tetap dipertahankan; lihat [§4](#4-tabel-lama-yang-dipertahankan) untuk pemetaannya.

## 1. Diagram

```mermaid
erDiagram
    users ||--o| employees : "user_id (unik)"
    departments ||--o{ employees : "department_id"
    positions ||--o{ employees : "position_id"
    employees ||--o{ employees : "manager_id"
    employees ||--o{ attendances : "employee_id"
    employees ||--o{ leave_balances : "employee_id"
    employees ||--o{ leave_requests : "employee_id"
    leave_types ||--o{ leave_balances : "leave_type_id"
    leave_types ||--o{ leave_requests : "leave_type_id"
    users ||--o{ attendances : "dicatat_oleh"
    users ||--o{ leave_balances : "dikoreksi_oleh"
    users ||--o{ audit_logs : "user_id"

    users {
        bigint id PK
        string name
        string username UK
        string nik UK "nullable"
        string password
        boolean must_change_password
        string role "KARYAWAN|ATASAN|HRD"
        timestamp terkunci_sampai "nullable"
        bigint divisi_id FK "legacy"
        date tanggal_masuk
        boolean aktif
        tinyint percobaan_gagal
        timestamps
    }
    departments {
        bigint id PK
        string nama UK
        tinyint min_hadir
        timestamps
    }
    positions {
        bigint id PK
        string nama UK
        timestamps
    }
    employees {
        bigint id PK
        bigint user_id FK,UK
        string nip UK
        bigint department_id FK "nullable"
        bigint position_id FK "nullable"
        bigint manager_id FK "nullable, self"
        date tanggal_masuk "nullable"
        date tanggal_keluar "nullable"
        boolean aktif
        timestamps
    }
    attendances {
        bigint id PK
        bigint employee_id FK
        date tanggal
        time jam_masuk "nullable"
        time jam_keluar "nullable"
        string status "HADIR|..."
        string keterangan "nullable"
        bigint dicatat_oleh FK "nullable"
        timestamps
    }
    leave_types {
        bigint id PK
        string nama UK
        smallint kuota
        boolean wajib_lampiran
        boolean memotong_saldo
        boolean tahunan
        boolean aktif
        timestamps
    }
    leave_balances {
        bigint id PK
        bigint employee_id FK
        bigint leave_type_id FK
        smallint tahun
        smallint kuota
        smallint terpakai
        smallint dalam_proses
        string alasan_koreksi "nullable"
        bigint dikoreksi_oleh FK "nullable"
        timestamp dikoreksi_pada "nullable"
        timestamps
    }
    leave_requests {
        bigint id PK
        bigint employee_id FK
        bigint leave_type_id FK
        date mulai
        date selesai
        smallint jumlah_hari
        text alasan
        string status "PENDING_ATASAN|PENDING_HRD|APPROVED|REJECTED|CANCELLED"
        text catatan "nullable, alasan reject/override"
        bigint diproses_oleh FK "nullable"
        string lampiran_path "nullable"
        timestamp dibatalkan_pada "nullable"
        timestamps
    }
    audit_logs {
        bigint id PK
        bigint user_id FK "nullable"
        string action
        string auditable_type "nullable"
        bigint auditable_id "nullable"
        json old_values "nullable"
        json new_values "nullable"
        string ip_address "nullable"
        timestamps
    }
```

## 2. Constraint dan index

| Tabel | Constraint | Index |
|---|---|---|
| `users` | `username` unik, `nik` unik (nullable) | bawaan |
| `employees` | `user_id` unik + FK `users` (restrict), `nip` unik, `department_id`/`position_id` FK (null on delete), `manager_id` FK `employees` (null on delete) | `department_id`, `position_id`, `manager_id`, `aktif` |
| `attendances` | unik (`employee_id`, `tanggal`), `employee_id` FK (restrict), `dicatat_oleh` FK `users` (null on delete) | `tanggal`, `status`, `dicatat_oleh` |
| `leave_types` | `nama` unik | — |
| `leave_balances` | unik (`employee_id`, `leave_type_id`, `tahun`), FK employee/leave type (restrict), `dikoreksi_oleh` FK `users` (null on delete) | `leave_type_id`, `tahun`, `dikoreksi_oleh` |
| `leave_requests` | FK employee/leave type (restrict) | `employee_id`, `leave_type_id`, `status`, (`mulai`, `selesai`) |
| `audit_logs` | `user_id` FK `users` (null on delete) | `user_id`, (`auditable_type`, `auditable_id`), `action`, `created_at` |

Status dan role tetap `VARCHAR` dengan domain di konstanta/validasi, bukan `ENUM`, agar SQLite dan MySQL portabel.

## 3. Aturan hapus

- Hapus `user` ditolak selama masih punya `employees` (restrict). Hapus employee juga ditolak selama masih punya absensi, saldo, atau pengajuan (restrict).
- Hapus `department`, `position`, atau `manager` tidak menghapus employee; kolomnya menjadi `NULL`.
- Hapus `users` yang dirujuk `attendances.dicatat_oleh`, `leave_balances.dikoreksi_oleh`, atau `audit_logs.user_id` mengosongkan kolom tersebut.

## 4. Tabel lama yang dipertahankan

Migrasi ini tidak mengubah, mengganti nama, atau menghapus tabel lama karena controller dan view yang ada masih memakainya. Tidak ada backfill pada tahap ini; `DatabaseSeeder` menulis data awal ke tabel baru dan tabel lama yang setara agar aplikasi lama tetap berjalan.

| Tabel lama | Padanan baru | Perlakuan |
|---|---|---|
| `divisis` | `departments` | Koexistensi, seed ganda |
| `jenis_cutis` | `leave_types` | Koexistensi, seed ganda |
| `saldo_cutis` | `leave_balances` | Koexistensi, seed ganda (`user_id` → `employee_id`) |
| `pengajuan_cutis` | `leave_requests` | Koexistensi, belum diisi seeder |
| `persetujuan_cutis` | — | Tetap; histori persetujuan belum dimodelkan di skema baru |
| `hari_liburs`, `notifikasis`, `sessions` | — | Tetap dipakai aplikasi |

Rencana konsolidasi (rename/backfill lalu hapus tabel lama) belum termasuk tugas ini dan harus memakai migrasi terpisah dengan strategi rollback.

## 5. Seeder

`DatabaseSeeder` idempoten (aman dijalankan berulang):

- 3 department: Teknologi, Keuangan, HRD.
- 3 posisi: Admin HRD, Manajer, Staf.
- 3 jenis cuti: Tahunan (12 hari), Sakit (14, wajib lampiran), Izin (3).
- 9 pengguna: 1 HRD, 2 atasan, 6 karyawan; setiap karyawan punya `manager_id` ke atasannya.
- Saldo cuti tahun berjalan untuk setiap karyawan × jenis cuti.
- Password awal dari `SEED_PASSWORD` (default `password`), hanya diisi saat pengguna dibuat.

## 6. Verifikasi

```powershell
php artisan migrate:fresh --seed   # dari database kosong
php artisan migrate:rollback       # down() berhasil
php artisan test                   # 13 test, 37 assertion
```

Test: `tests/Feature/DatabaseSchemaTest.php` mencakup relasi, unique, foreign key, idempotensi seeder, dan `LeaveBalance::sisa()`.
