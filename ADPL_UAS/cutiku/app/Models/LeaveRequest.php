<?php

namespace App\Models;

use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LeaveRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING_ATASAN = 'PENDING_ATASAN';

    public const STATUS_PENDING_HRD = 'PENDING_HRD';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUSES = [
        self::STATUS_PENDING_ATASAN,
        self::STATUS_PENDING_HRD,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING_ATASAN,
        self::STATUS_PENDING_HRD,
        self::STATUS_APPROVED,
    ];

    protected $fillable = [
        'employee_id', 'leave_type_id', 'mulai', 'selesai', 'jumlah_hari',
        'alasan', 'status', 'catatan', 'diproses_oleh', 'lampiran_path', 'dibatalkan_pada',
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

    public function processedBy()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    /** Jumlah hari kerja: abaikan Sabtu/Minggu dan tanggal di tabel hari_liburs. */
    public static function hitungHariKerja(string $mulai, string $selesai): int
    {
        $libur = DB::table('hari_liburs')
            ->whereDate('tanggal', '>=', $mulai)
            ->whereDate('tanggal', '<=', $selesai)
            ->pluck('tanggal')
            ->map(fn ($d) => substr((string) $d, 0, 10))
            ->all();

        $n = 0;
        foreach (CarbonPeriod::create($mulai, $selesai) as $d) {
            if (! $d->isWeekend() && ! in_array($d->toDateString(), $libur, true)) {
                $n++;
            }
        }

        return $n;
    }

    /** Bentrok dengan pengajuan aktif (PENDING_ATASAN, PENDING_HRD, APPROVED) milik karyawan yang sama. */
    public static function tumpangTindih(int $employeeId, string $mulai, string $selesai, ?int $kecualiId = null): bool
    {
        return self::where('employee_id', $employeeId)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->whereDate('mulai', '<=', $selesai)
            ->whereDate('selesai', '>=', $mulai)
            ->exists();
    }

    public function bisaDibatalkan(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING_ATASAN, self::STATUS_PENDING_HRD], true);
    }

    public function auditSnapshot(): array
    {
        $leave = $this->fresh();

        return [
            'employee_id' => $leave->employee_id,
            'leave_type_id' => $leave->leave_type_id,
            'mulai' => $leave->mulai?->toDateString(),
            'selesai' => $leave->selesai?->toDateString(),
            'jumlah_hari' => $leave->jumlah_hari,
            'alasan' => $leave->alasan,
            'status' => $leave->status,
            'catatan' => $leave->catatan,
            'diproses_oleh' => $leave->diproses_oleh,
            'lampiran_path' => $leave->lampiran_path,
            'dibatalkan_pada' => $leave->dibatalkan_pada?->toDateTimeString(),
        ];
    }
}
