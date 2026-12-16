<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaldoCuti extends Model
{
    protected $guarded = [];

    public function jenis()
    {
        return $this->belongsTo(JenisCuti::class, 'jenis_cuti_id');
    }

    public function sisa(): int
    {
        return $this->kuota - $this->terpakai - $this->dalam_proses;
    }

    public static function inisialisasi(int $tahun): void
    {
        foreach (User::where('role', '!=', User::ROLE_HRD)->get() as $u) {
            foreach (JenisCuti::where('aktif', true)->get() as $j) {
                self::firstOrCreate(['user_id' => $u->id, 'jenis_cuti_id' => $j->id, 'tahun' => $tahun], ['kuota' => $j->kuota]);
            }
        }
    }
}
