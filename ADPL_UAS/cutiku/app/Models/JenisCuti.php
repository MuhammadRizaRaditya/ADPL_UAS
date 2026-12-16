<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisCuti extends Model
{
    protected $guarded = [];

    protected $casts = ['wajib_lampiran' => 'boolean', 'memotong_saldo' => 'boolean', 'tahunan' => 'boolean', 'aktif' => 'boolean'];
}
