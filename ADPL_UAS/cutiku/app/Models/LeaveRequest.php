<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id', 'leave_type_id', 'mulai', 'selesai', 'jumlah_hari',
        'alasan', 'status', 'lampiran_path', 'dibatalkan_pada',
    ];

    protected $casts = [
        'mulai' => 'date',
        'selesai' => 'date',
        'dibatalkan_pada' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }
}
