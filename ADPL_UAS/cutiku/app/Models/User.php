<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'name', 'username', 'nik', 'password', 'role', 'divisi_id',
        'tanggal_masuk', 'aktif', 'percobaan_gagal',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'aktif' => 'boolean', 'tanggal_masuk' => 'date'];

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
