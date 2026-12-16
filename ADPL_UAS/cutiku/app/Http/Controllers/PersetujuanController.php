<?php

namespace App\Http\Controllers;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PersetujuanController extends Controller
{
    public function daftar(Request $r)
    {
        $user = $r->user();

        if ($user->role === User::ROLE_ATASAN) {
            $employee = $user->employee;
            $pengajuan = $employee
                ? LeaveRequest::with(['employee.user', 'leaveType'])
                    ->where('status', LeaveRequest::STATUS_PENDING_ATASAN)
                    ->whereHas('employee', fn ($q) => $q->where('manager_id', $employee->id))
                    ->orderBy('id')->get()
                : collect();

            return view('persetujuan.atasan', compact('pengajuan'));
        }

        $pending = LeaveRequest::with(['employee.user', 'employee.department', 'leaveType'])
            ->where('status', LeaveRequest::STATUS_PENDING_HRD)
            ->orderBy('id')->get();
        $override = LeaveRequest::with(['employee.user', 'employee.department', 'leaveType'])
            ->whereIn('status', [
                LeaveRequest::STATUS_PENDING_ATASAN,
                LeaveRequest::STATUS_APPROVED,
                LeaveRequest::STATUS_REJECTED,
            ])
            ->orderBy('id')->get();

        return view('persetujuan.hrd', compact('pending', 'override'));
    }

    public function proses(Request $r, int $id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        $r->validate([
            'keputusan' => 'required|in:approve,reject',
            'alasan' => 'nullable|string|max:500',
            'catatan' => 'nullable|string|max:500',
        ], [
            'keputusan.required' => 'Keputusan wajib dipilih.',
            'keputusan.in' => 'Keputusan tidak valid.',
            'alasan.max' => 'Alasan maksimal 500 karakter.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $alasan = trim((string) ($r->filled('alasan') ? $r->input('alasan') : $r->input('catatan')));
        if ($r->keputusan === 'reject' && $alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan penolakan wajib diisi.']);
        }

        $user = $r->user();

        if ($user->role === User::ROLE_ATASAN) {
            $employee = $user->employee;
            abort_unless(
                $employee && $leaveRequest->employee->manager_id === $employee->id,
                403,
                'Anda hanya dapat memproses pengajuan bawahan langsung.'
            );

            DB::transaction(function () use ($leaveRequest, $r, $user, $alasan) {
                $fresh = LeaveRequest::whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();
                if ($fresh->status !== LeaveRequest::STATUS_PENDING_ATASAN) {
                    throw ValidationException::withMessages(['status' => 'Pengajuan tidak berada pada tahap atasan atau sudah diproses.']);
                }
                $lama = $fresh->auditSnapshot();
                $baru = $r->keputusan === 'approve'
                    ? LeaveRequest::STATUS_PENDING_HRD
                    : LeaveRequest::STATUS_REJECTED;
                $updated = LeaveRequest::whereKey($fresh->id)
                    ->where('status', LeaveRequest::STATUS_PENDING_ATASAN)
                    ->update([
                        'status' => $baru,
                        'catatan' => $alasan !== '' ? $alasan : null,
                        'diproses_oleh' => $user->id,
                        'updated_at' => now(),
                    ]);
                if ($updated !== 1) {
                    throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses.']);
                }
                $fresh->refresh();
                AuditService::log_audit('UPDATE', $fresh, $lama, $fresh->auditSnapshot());
            });

            return redirect('/persetujuan')->with('ok', 'Keputusan atasan tersimpan.');
        }

        if ($user->role === User::ROLE_HRD) {
            DB::transaction(function () use ($leaveRequest, $r, $user, $alasan) {
                $fresh = LeaveRequest::whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();
                if ($fresh->status !== LeaveRequest::STATUS_PENDING_HRD) {
                    throw ValidationException::withMessages(['status' => 'Pengajuan tidak berada pada tahap HRD atau sudah diproses.']);
                }
                $lama = $fresh->auditSnapshot();
                if ($r->keputusan === 'approve') {
                    $this->sesuaikanSaldo($fresh, 1);
                    $baru = LeaveRequest::STATUS_APPROVED;
                } else {
                    $baru = LeaveRequest::STATUS_REJECTED;
                }
                $updated = LeaveRequest::whereKey($fresh->id)
                    ->where('status', LeaveRequest::STATUS_PENDING_HRD)
                    ->update([
                        'status' => $baru,
                        'catatan' => $alasan !== '' ? $alasan : null,
                        'diproses_oleh' => $user->id,
                        'updated_at' => now(),
                    ]);
                if ($updated !== 1) {
                    throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses.']);
                }
                $fresh->refresh();
                AuditService::log_audit('UPDATE', $fresh, $lama, $fresh->auditSnapshot());
            });

            return redirect('/persetujuan')->with('ok', 'Keputusan HRD tersimpan.');
        }

        abort(403);
    }

    // HRD dapat meng-override tahap atasan atau keputusan sebelumnya, wajib dengan alasan
    public function override(Request $r, int $id)
    {
        $r->validate([
            'keputusan' => 'required|in:approve,reject',
            'alasan' => 'required|string|max:500',
        ], [
            'keputusan.required' => 'Keputusan wajib dipilih.',
            'keputusan.in' => 'Keputusan tidak valid.',
            'alasan.required' => 'Alasan override wajib diisi.',
            'alasan.max' => 'Alasan override maksimal 500 karakter.',
        ]);

        $leaveRequest = LeaveRequest::findOrFail($id);
        $user = $r->user();
        $alasan = trim((string) $r->alasan);

        DB::transaction(function () use ($leaveRequest, $r, $user, $alasan) {
            $fresh = LeaveRequest::whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();
            if ($fresh->status === LeaveRequest::STATUS_CANCELLED) {
                throw ValidationException::withMessages(['status' => 'Pengajuan yang dibatalkan tidak dapat di-override.']);
            }

            $target = $r->keputusan === 'approve'
                ? LeaveRequest::STATUS_APPROVED
                : LeaveRequest::STATUS_REJECTED;
            if ($fresh->status === $target) {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah berstatus '.$target.'.']);
            }

            $lama = $fresh->auditSnapshot();
            if ($target === LeaveRequest::STATUS_APPROVED) {
                $this->sesuaikanSaldo($fresh, 1);
            } elseif ($fresh->status === LeaveRequest::STATUS_APPROVED) {
                $this->sesuaikanSaldo($fresh, -1);
            }

            $updated = LeaveRequest::whereKey($fresh->id)
                ->where('status', $fresh->status)
                ->update([
                    'status' => $target,
                    'catatan' => $alasan,
                    'diproses_oleh' => $user->id,
                    'updated_at' => now(),
                ]);
            if ($updated !== 1) {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses.']);
            }
            $fresh->refresh();
            AuditService::log_audit('UPDATE', $fresh, $lama, $fresh->auditSnapshot());
        });

        return redirect('/persetujuan')->with('ok', 'Override HRD tersimpan.');
    }

    // UC-08 / FR-08 (kalender lama dipertahankan)
    public function kalender(Request $r)
    {
        $bulan = preg_match('/^\d{4}-\d{2}$/', $r->bulan ?? '') ? $r->bulan : now()->format('Y-m');
        $awal = Carbon::parse($bulan.'-01');
        $div = Auth::user()->divisi;
        $peta = [];
        for ($d = 1; $d <= $awal->daysInMonth; $d++) {
            $t = $awal->copy()->day($d)->toDateString();
            $peta[$d] = $div->cutiNama($t, $t, 0)->all();
        }
        $libur = DB::table('hari_liburs')->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
            ->pluck('tanggal')->map(fn ($x) => (int) substr($x, 8, 2))->all();

        return view('kalender', compact('awal', 'peta', 'libur', 'div'));
    }

    private function sesuaikanSaldo(LeaveRequest $leaveRequest, int $arah): void
    {
        $jenis = $leaveRequest->leaveType;
        if (! $jenis->memotong_saldo) {
            return;
        }

        $saldo = LeaveBalance::where([
            'employee_id' => $leaveRequest->employee_id,
            'leave_type_id' => $leaveRequest->leave_type_id,
            'tahun' => (int) $leaveRequest->mulai->format('Y'),
        ])->lockForUpdate()->first();

        if ($arah > 0) {
            if (! $saldo) {
                throw ValidationException::withMessages(['saldo' => 'Saldo cuti belum tersedia.']);
            }
            if ($saldo->sisa() < $leaveRequest->jumlah_hari) {
                throw ValidationException::withMessages(['saldo' => 'Saldo cuti tidak mencukupi untuk menyetujui pengajuan ini.']);
            }
            $saldo->increment('terpakai', $leaveRequest->jumlah_hari);
        } elseif ($saldo) {
            $saldo->terpakai = max(0, $saldo->terpakai - $leaveRequest->jumlah_hari);
            $saldo->save();
        }
    }
}
