<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        $user = $r->user();

        return match ($user->role) {
            User::ROLE_HRD => $this->hrd(),
            User::ROLE_ATASAN => $this->atasan($user),
            User::ROLE_KARYAWAN => $this->karyawan($user),
            default => abort(403),
        };
    }

    private function karyawan(User $user)
    {
        $employee = $user->employee;
        $saldo = $employee
            ? LeaveBalance::with('leaveType')
                ->where('employee_id', $employee->id)
                ->where('tahun', now()->year)
                ->orderBy('id')->get()
            : collect();
        $absen = $employee
            ? Attendance::where('employee_id', $employee->id)
                ->whereDate('tanggal', now()->toDateString())
                ->first()
            : null;
        $pengajuan = $employee
            ? LeaveRequest::with('leaveType')
                ->where('employee_id', $employee->id)
                ->latest('id')->take(5)->get()
            : collect();

        return view('dashboard.karyawan', compact('saldo', 'absen', 'pengajuan'));
    }

    private function atasan(User $user)
    {
        $employee = $user->employee;
        $bawahan = $employee
            ? Employee::with('user')->where('manager_id', $employee->id)->orderBy('id')->get()
            : collect();
        $bawahanIds = $bawahan->pluck('id');

        $kehadiran = Attendance::with('employee.user')
            ->whereIn('employee_id', $bawahanIds)
            ->whereDate('tanggal', now()->toDateString())
            ->get()
            ->keyBy('employee_id');
        $menunggu = LeaveRequest::where('status', LeaveRequest::STATUS_PENDING_ATASAN)
            ->whereIn('employee_id', $bawahanIds)
            ->count();
        $cutiHariIni = LeaveRequest::with(['employee.user', 'leaveType'])
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereIn('employee_id', $bawahanIds)
            ->whereDate('mulai', '<=', now()->toDateString())
            ->whereDate('selesai', '>=', now()->toDateString())
            ->orderBy('id')->get();

        return view('dashboard.atasan', compact('bawahan', 'kehadiran', 'menunggu', 'cutiHariIni'));
    }

    private function hrd()
    {
        $hariIni = now()->toDateString();
        $totalAktif = Employee::where('aktif', true)->count();
        $perStatus = Attendance::whereDate('tanggal', $hariIni)
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');
        $menungguFinal = LeaveRequest::where('status', LeaveRequest::STATUS_PENDING_HRD)->count();
        $batas = (int) config('cutiku.saldo_menipis', 2);
        $saldoMenipis = LeaveBalance::with(['employee.user', 'leaveType'])
            ->where('tahun', now()->year)
            ->whereHas('employee', fn ($q) => $q->where('aktif', true))
            ->whereHas('leaveType', fn ($q) => $q->where('memotong_saldo', true))
            ->whereRaw('(kuota - terpakai - dalam_proses) <= ?', [$batas])
            ->orderByRaw('(kuota - terpakai - dalam_proses) asc')
            ->get();

        return view('dashboard.hrd', [
            'totalAktif' => $totalAktif,
            'hadir' => (int) ($perStatus[Attendance::STATUS_HADIR] ?? 0),
            'telat' => (int) ($perStatus[Attendance::STATUS_TELAT] ?? 0),
            'izin' => (int) ($perStatus[Attendance::STATUS_IZIN] ?? 0),
            'menungguFinal' => $menungguFinal,
            'saldoMenipis' => $saldoMenipis,
            'batasSaldo' => $batas,
        ]);
    }
}
