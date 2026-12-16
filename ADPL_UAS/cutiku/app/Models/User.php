<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    public const ROLE_KARYAWAN = 'KARYAWAN';

    public const ROLE_ATASAN = 'ATASAN';

    public const ROLE_HRD = 'HRD';

    public const ROLES = [self::ROLE_KARYAWAN, self::ROLE_ATASAN, self::ROLE_HRD];

    protected $fillable = [
        'name', 'username', 'nik', 'password', 'role', 'divisi_id',
        'tanggal_masuk', 'aktif', 'percobaan_gagal',
        'must_change_password', 'terkunci_sampai',
    ];

    protected $attributes = [
        'role' => self::ROLE_KARYAWAN,
        'aktif' => true,
        'percobaan_gagal' => 0,
        'must_change_password' => false,
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
        'aktif' => 'boolean',
        'must_change_password' => 'boolean',
        'tanggal_masuk' => 'date',
        'terkunci_sampai' => 'datetime',
    ];

    public function divisi()
    {
        return $this->belongsTo(Divisi::class);
    }

    public function saldo()
    {
        return $this->hasMany(SaldoCuti::class);
    }

    public function pengajuan()
    {
        return $this->hasMany(PengajuanCuti::class);
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    public function attendancesRecorded()
    {
        return $this->hasMany(Attendance::class, 'dicatat_oleh');
    }

    public function saldoTahun(int $tahun)
    {
        return $this->saldo()->with('jenis')->where('tahun', $tahun)->get();
    }

    public function notif(string $teks): void
    {
        Notifikasi::create(['user_id' => $this->id, 'teks' => $teks]);
    }
}
