<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\AttendanceRecap;
use App\Services\AuditService;
use App\Support\EmployeeAccess;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function index(Request $r)
    {
        $employee = $r->user()->employee;
        $bulan = $this->bulan($r);
        $hariIni = $employee
            ? Attendance::where('employee_id', $employee->id)->whereDate('tanggal', now()->toDateString())->first()
            : null;
        $riwayat = $employee
            ? Attendance::where('employee_id', $employee->id)
                ->whereBetween('tanggal', $this->rentangBulan($bulan))
                ->orderByDesc('tanggal')->orderByDesc('id')->get()
            : collect();
        $rekap = $employee ? AttendanceRecap::untukBulan($bulan, collect([$employee])) : [];

        return view('absensi.index', compact('employee', 'bulan', 'hariIni', 'riwayat', 'rekap'));
    }

    public function checkIn(Request $r)
    {
        $employee = $r->user()->employee;
        if (! $employee) {
            return back()->withErrors(['umum' => 'Akun Anda belum terhubung dengan data karyawan.']);
        }

        $sekarang = now();
        $today = $sekarang->toDateString();
        if ($sekarang->isWeekend()) {
            return back()->withErrors(['umum' => 'Check-in tidak tersedia pada akhir pekan.']);
        }
        if (DB::table('hari_liburs')->whereDate('tanggal', $today)->exists()) {
            return back()->withErrors(['umum' => 'Check-in tidak tersedia pada hari libur.']);
        }
        $sedangCuti = LeaveRequest::where('employee_id', $employee->id)
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('mulai', '<=', $today)
            ->whereDate('selesai', '>=', $today)
            ->exists();
        if ($sedangCuti) {
            return back()->withErrors(['umum' => 'Anda sedang cuti disetujui hari ini.']);
        }
        if (Attendance::where('employee_id', $employee->id)->whereDate('tanggal', $today)->exists()) {
            return back()->withErrors(['umum' => 'Anda sudah check-in hari ini.']);
        }

        $jam = now()->format('H:i:s');
        $status = $jam > $this->batasMasuk() ? Attendance::STATUS_TELAT : Attendance::STATUS_HADIR;

        try {
            Attendance::create([
                'employee_id' => $employee->id,
                'tanggal' => $today,
                'jam_masuk' => $jam,
                'status' => $status,
                'dicatat_oleh' => $r->user()->id,
            ]);
        } catch (QueryException) {
            return back()->withErrors(['umum' => 'Anda sudah check-in hari ini.']);
        }

        return back()->with('ok', $status === Attendance::STATUS_TELAT
            ? 'Check-in tercatat. Status: TELAT.'
            : 'Check-in berhasil.');
    }

    public function checkOut(Request $r)
    {
        $employee = $r->user()->employee;
        if (! $employee) {
            return back()->withErrors(['umum' => 'Akun Anda belum terhubung dengan data karyawan.']);
        }

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('tanggal', now()->toDateString())
            ->first();

        if (! $attendance || ! $attendance->jam_masuk) {
            return back()->withErrors(['umum' => 'Belum ada check-in hari ini.']);
        }
        if ($attendance->jam_keluar) {
            return back()->withErrors(['umum' => 'Anda sudah check-out hari ini.']);
        }

        $jam = now()->format('H:i:s');
        if ($jam <= $attendance->jam_masuk) {
            return back()->withErrors(['umum' => 'Jam check-out harus setelah jam check-in.']);
        }

        $attendance->update(['jam_keluar' => $jam]);

        return back()->with('ok', 'Check-out berhasil.');
    }

    // Rekap untuk Atasan: hanya bawahan langsung (employees.manager_id)
    public function tim(Request $r)
    {
        $bulan = $this->bulan($r);
        $employee = $r->user()->employee;
        $data = $employee
            ? Attendance::with(['employee.user', 'employee.department'])
                ->whereHas('employee', fn ($q) => $q->where('manager_id', $employee->id))
                ->whereBetween('tanggal', $this->rentangBulan($bulan))
                ->orderByDesc('tanggal')->orderByDesc('id')
                ->get()
            : collect();
        $bawahan = $employee
            ? Employee::with('user')->where('manager_id', $employee->id)->orderBy('id')->get()
            : collect();
        $rekap = AttendanceRecap::untukBulan($bulan, $bawahan);

        return view('absensi.tim', compact('data', 'bulan', 'rekap'));
    }

    // Rekap global HRD dengan filter departemen, bulan, status
    public function rekap(Request $r)
    {
        $bulan = $this->bulan($r);
        $departmentId = $r->filled('department_id') ? $r->integer('department_id') : null;
        $status = in_array($r->input('status'), Attendance::STATUSES, true) ? $r->input('status') : null;

        $data = Attendance::with(['employee.user', 'employee.department', 'recordedBy'])
            ->whereBetween('tanggal', $this->rentangBulan($bulan))
            ->when($departmentId, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $departmentId)))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $employeesRekap = Employee::with('user')
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->orderBy('id')->get();

        return view('admin.absensi', [
            'data' => $data,
            'departments' => Department::orderBy('nama')->get(),
            'employees' => Employee::with('user')->get()->sortBy(fn ($e) => $e->user->name)->values(),
            'statuses' => Attendance::STATUSES,
            'bulan' => $bulan,
            'departmentId' => $departmentId,
            'status' => $status,
            'rekap' => AttendanceRecap::untukBulan($bulan, $employeesRekap),
        ]);
    }

    // Koreksi manual HRD; alasan wajib diisi dan dicatat di audit log
    public function koreksi(Request $r)
    {
        $data = $r->validate([
            'employee_id' => 'required|exists:employees,id',
            'tanggal' => 'required|date',
            'status' => ['required', Rule::in(Attendance::STATUSES)],
            'jam_masuk' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'jam_keluar' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'keterangan' => 'required|string|max:500',
        ], [
            'employee_id.required' => 'Karyawan wajib dipilih.',
            'employee_id.exists' => 'Karyawan tidak ditemukan.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status absensi tidak valid.',
            'jam_masuk.regex' => 'Format jam masuk harus HH:MM.',
            'jam_keluar.regex' => 'Format jam keluar harus HH:MM.',
            'keterangan.required' => 'Alasan koreksi wajib diisi.',
            'keterangan.max' => 'Alasan koreksi maksimal 500 karakter.',
        ]);

        abort_unless(
            EmployeeAccess::can_access_employee($r->user(), (int) $data['employee_id']),
            403,
            'Anda tidak memiliki akses ke data karyawan ini.'
        );

        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        $jamMasuk = $this->normalisasiJam($data['jam_masuk'] ?? null);
        $jamKeluar = $this->normalisasiJam($data['jam_keluar'] ?? null);
        if ($jamMasuk && $jamKeluar && $jamKeluar <= $jamMasuk) {
            throw ValidationException::withMessages(['jam_keluar' => 'Jam keluar harus setelah jam masuk.']);
        }

        $attendance = Attendance::where('employee_id', $data['employee_id'])
            ->whereDate('tanggal', $tanggal)
            ->first();
        $lama = $attendance ? $this->snapshot($attendance) : [];
        $aksi = $attendance ? 'UPDATE' : 'CREATE';

        DB::transaction(function () use (&$attendance, $data, $tanggal, $jamMasuk, $jamKeluar, $r, $lama, $aksi) {
            $isi = [
                'status' => $data['status'],
                'jam_masuk' => $jamMasuk,
                'jam_keluar' => $jamKeluar,
                'keterangan' => $data['keterangan'],
                'dicatat_oleh' => $r->user()->id,
            ];
            if ($attendance) {
                $attendance->update($isi);
            } else {
                $attendance = Attendance::create($isi + [
                    'employee_id' => $data['employee_id'],
                    'tanggal' => $tanggal,
                ]);
            }
            AuditService::log_audit($aksi, $attendance, $lama, $this->snapshot($attendance));
        });

        return redirect('/admin/absensi?bulan='.substr($tanggal, 0, 7))->with('ok', 'Koreksi absensi tersimpan.');
    }

    private function bulan(Request $r): string
    {
        $bulan = (string) $r->input('bulan', '');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) ? $bulan : now()->format('Y-m');
    }

    private function rentangBulan(string $bulan): array
    {
        $awal = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth()->startOfDay();

        return [$awal->toDateTimeString(), $awal->copy()->endOfMonth()->endOfDay()->toDateTimeString()];
    }

    private function batasMasuk(): string
    {
        return Carbon::parse((string) config('cutiku.jam_batas_masuk', '09:00'))->format('H:i:s');
    }

    private function normalisasiJam(?string $jam): ?string
    {
        if ($jam === null || $jam === '') {
            return null;
        }

        return strlen($jam) === 5 ? $jam.':00' : $jam;
    }

    private function snapshot(Attendance $attendance): array
    {
        $attendance = $attendance->fresh();

        return [
            'employee_id' => $attendance->employee_id,
            'tanggal' => $attendance->tanggal?->toDateString(),
            'jam_masuk' => $attendance->jam_masuk,
            'jam_keluar' => $attendance->jam_keluar,
            'status' => $attendance->status,
            'keterangan' => $attendance->keterangan,
            'dicatat_oleh' => $attendance->dicatat_oleh,
        ];
    }
}
