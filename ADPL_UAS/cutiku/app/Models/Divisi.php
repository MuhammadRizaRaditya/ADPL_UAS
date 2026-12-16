<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Divisi extends Model
{
    protected $guarded = [];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /** Nama anggota divisi lain yang cuti pada rentang tanggal. */
    public function cutiNama($a, $b, $kecuali = 0)
    {
        return PengajuanCuti::live()->where('user_id', '!=', $kecuali)->where('mulai', '<=', $b)->where('selesai', '>=', $a)
            ->whereHas('user', fn ($q) => $q->where('divisi_id', $this->id))->with('user')->get()->pluck('user.name')->unique()->values();
    }

    /** Personel hadir selain pemohon. */
    public function hadir($a, $b, $kecuali = 0): int
    {
        return $this->users()->where('aktif', true)->count() - $this->cutiNama($a, $b, $kecuali)->count() - 1;
    }
}
