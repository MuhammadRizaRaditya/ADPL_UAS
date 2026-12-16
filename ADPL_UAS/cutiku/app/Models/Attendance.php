<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    public const STATUS_HADIR = 'HADIR';

    public const STATUS_TELAT = 'TELAT';

    public const STATUS_IZIN = 'IZIN';

    public const STATUS_SAKIT = 'SAKIT';

    public const STATUS_DINAS_LUAR = 'DINAS_LUAR';

    public const STATUS_ALPA = 'ALPA';

    public const STATUSES = [
        self::STATUS_HADIR, self::STATUS_TELAT, self::STATUS_IZIN,
        self::STATUS_SAKIT, self::STATUS_DINAS_LUAR, self::STATUS_ALPA,
    ];

    protected $fillable = [
        'employee_id', 'tanggal', 'jam_masuk', 'jam_keluar',
        'status', 'keterangan', 'dicatat_oleh',
    ];

    protected $casts = ['tanggal' => 'date'];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
