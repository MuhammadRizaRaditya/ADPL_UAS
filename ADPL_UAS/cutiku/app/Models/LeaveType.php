<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    use HasFactory;

    protected $fillable = ['nama', 'kuota', 'wajib_lampiran', 'memotong_saldo', 'tahunan', 'aktif'];

    protected $casts = [
        'wajib_lampiran' => 'boolean',
        'memotong_saldo' => 'boolean',
        'tahunan' => 'boolean',
        'aktif' => 'boolean',
    ];

    public function balances()
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function requests()
    {
        return $this->hasMany(LeaveRequest::class);
    }
}
