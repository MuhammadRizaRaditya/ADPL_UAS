<?php

namespace App\Models;

use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PengajuanCuti extends Model
{
    protected $guarded = [];

    protected $casts = ['mulai' => 'date', 'selesai' => 'date'];

    const STATUS = [
        'DIAJUKAN' => ['Diajukan', 's1'], 'DISETUJUI_ATASAN' => ['Disetujui Atasan', 's2'],
        'DISETUJUI' => ['Disetujui', 's3'], 'DITOLAK' => ['Ditolak', 's4'],
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function jenis()
    {
        return $this->belongsTo(JenisCuti::class, 'jenis_cuti_id');
    }

    public function persetujuan()
    {
        return $this->hasMany(PersetujuanCuti::class)->with('user');
    }

    public function getLabelAttribute()
    {
        return self::STATUS[$this->status][0];
    }

    public function getKelasAttribute()
    {
        return self::STATUS[$this->status][1];
    }

    public function scopeLive($q)
    {
        return $q->whereIn('status', ['DIAJUKAN', 'DISETUJUI_ATASAN', 'DISETUJUI']);
    }

    /** Pengajuan yang menunggu keputusan pemroses (Atasan = tingkat 1, HRD = tingkat 2). */
    public static function menunggu(User $u)
    {
        $q = self::with(['user.divisi', 'jenis'])->where('user_id', '!=', $u->id)->orderBy('id');
        if ($u->role === User::ROLE_ATASAN) {
            return $q->where('status', 'DIAJUKAN')->whereHas('user', fn ($x) => $x->where('role', User::ROLE_KARYAWAN)->where('divisi_id', $u->divisi_id));
        }
        if ($u->role === User::ROLE_HRD) {
            return $q->where(fn ($x) => $x->where('status', 'DISETUJUI_ATASAN')
                ->orWhere(fn ($y) => $y->where('status', 'DIAJUKAN')->whereHas('user', fn ($z) => $z->where('role', User::ROLE_ATASAN))));
        }

        return $q->whereRaw('1=0');
    }

    /** BR-02: hari kerja tanpa akhir pekan dan hari libur. */
    public static function hitungHari($a, $b): int
    {
        $libur = DB::table('hari_liburs')->whereBetween('tanggal', [$a, $b])->pluck('tanggal')->map(fn ($d) => substr($d, 0, 10))->all();
        $n = 0;
        foreach (CarbonPeriod::create($a, $b) as $d) {
            if (! $d->isWeekend() && ! in_array($d->toDateString(), $libur)) {
                $n++;
            }
        }

        return $n;
    }

    /** BR-07: tumpang tindih dengan pengajuan aktif karyawan yang sama. */
    public static function tumpang($uid, $a, $b): bool
    {
        return self::live()->where('user_id', $uid)->where('mulai', '<=', $b)->where('selesai', '>=', $a)->exists();
    }
}
