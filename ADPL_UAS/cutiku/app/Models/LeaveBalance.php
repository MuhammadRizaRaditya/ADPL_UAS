<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id', 'leave_type_id', 'tahun', 'kuota', 'terpakai',
        'dalam_proses', 'alasan_koreksi', 'dikoreksi_oleh', 'dikoreksi_pada',
    ];

    protected $casts = [
        'dikoreksi_pada' => 'datetime',
        'kuota' => 'integer',
        'terpakai' => 'integer',
        'dalam_proses' => 'integer',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function correctedBy()
    {
        return $this->belongsTo(User::class, 'dikoreksi_oleh');
    }

    public function sisa(): int
    {
        return $this->kuota - $this->terpakai - $this->dalam_proses;
    }
}
