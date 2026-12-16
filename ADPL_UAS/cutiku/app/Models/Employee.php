<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'nip', 'department_id', 'position_id', 'manager_id',
        'tanggal_masuk', 'tanggal_keluar', 'aktif',
    ];

    protected $casts = [
        'tanggal_masuk' => 'date',
        'tanggal_keluar' => 'date',
        'aktif' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function manager()
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function subordinates()
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveBalances()
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /** True bila menjadikan $managerId atasan $employeeId membuat diri sendiri atau siklus. */
    public static function siklusAtasan(int $employeeId, ?int $managerId): bool
    {
        if ($managerId === null) {
            return false;
        }
        if ($managerId === $employeeId) {
            return true;
        }

        $dikunjungi = [$employeeId];
        $current = $managerId;
        while ($current !== null) {
            if (in_array($current, $dikunjungi, true)) {
                return true;
            }
            $dikunjungi[] = $current;
            $current = self::whereKey($current)->value('manager_id');
        }

        return false;
    }
}
