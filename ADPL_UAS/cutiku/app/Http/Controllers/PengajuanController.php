<?php

namespace App\Http\Controllers;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengajuanController extends Controller
{
    public function form(Request $r)
    {
        $employee = $r->user()->employee;
        $tahun = now()->year;
        $jenis = LeaveType::where('aktif', true)->orderBy('nama')->get();
        $saldo = $employee
            ? LeaveBalance::where('employee_id', $employee->id)->where('tahun', $tahun)->get()->keyBy('leave_type_id')
            : collect();

        return view('ajukan', compact('jenis', 'saldo', 'tahun'));
    }

    public function ajukan(Request $r)
    {
        $data = $r->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'mulai' => 'required|date',
            'selesai' => 'required|date|after_or_equal:mulai',
            'alasan' => 'required|string|max:500',
            'lampiran' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'leave_type_id.required' => 'Jenis cuti wajib dipilih.',
            'leave_type_id.exists' => 'Jenis cuti tidak ditemukan.',
            'mulai.required' => 'Tanggal mulai wajib diisi.',
            'mulai.date' => 'Format tanggal mulai tidak valid.',
            'selesai.required' => 'Tanggal selesai wajib diisi.',
            'selesai.date' => 'Format tanggal selesai tidak valid.',
            'selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'alasan.required' => 'Alasan cuti wajib diisi.',
            'alasan.max' => 'Alasan cuti maksimal 500 karakter.',
            'lampiran.file' => 'Lampiran tidak valid.',
            'lampiran.mimes' => 'Lampiran harus PDF, JPG, atau PNG.',
            'lampiran.max' => 'Lampiran maksimal 5 MB.',
        ]);

        $employee = $r->user()->employee;
        if (! $employee) {
            throw ValidationException::withMessages(['umum' => 'Akun Anda belum terhubung dengan data karyawan.']);
        }

        $jenis = LeaveType::findOrFail($data['leave_type_id']);
        if (! $jenis->aktif) {
            throw ValidationException::withMessages(['leave_type_id' => 'Jenis cuti tidak aktif.']);
        }
        if ($jenis->wajib_lampiran && ! $r->hasFile('lampiran')) {
            throw ValidationException::withMessages(['lampiran' => 'Lampiran wajib untuk jenis cuti ini.']);
        }

        $mulai = Carbon::parse($data['mulai'])->toDateString();
        $selesai = Carbon::parse($data['selesai'])->toDateString();
        if ($mulai < now()->toDateString()) {
            throw ValidationException::withMessages(['mulai' => 'Tanggal mulai tidak boleh sudah lewat.']);
        }
        if (substr($mulai, 0, 4) !== substr($selesai, 0, 4)) {
            throw ValidationException::withMessages(['selesai' => 'Cuti lintas tahun belum didukung.']);
        }
        if ($jenis->tahunan) {
            $tanggalMasuk = $employee->tanggal_masuk;
            if (! $tanggalMasuk || $tanggalMasuk->copy()->addYear()->gt(Carbon::parse($mulai))) {
                throw ValidationException::withMessages(['mulai' => 'Cuti tahunan baru berlaku setelah 12 bulan masa kerja.']);
            }
        }

        $jumlahHari = LeaveRequest::hitungHariKerja($mulai, $selesai);
        if ($jumlahHari < 1) {
            throw ValidationException::withMessages(['selesai' => 'Rentang tanggal tidak mengandung hari kerja.']);
        }

        if (LeaveRequest::tumpangTindih($employee->id, $mulai, $selesai)) {
            throw ValidationException::withMessages(['mulai' => 'Tanggal bentrok dengan pengajuan aktif lain.']);
        }

        if ($jenis->memotong_saldo) {
            $saldo = LeaveBalance::where([
                'employee_id' => $employee->id,
                'leave_type_id' => $jenis->id,
                'tahun' => (int) substr($mulai, 0, 4),
            ])->first();
            $sisa = $saldo ? $saldo->sisa() : 0;
            if (! $saldo || $sisa < $jumlahHari) {
                throw ValidationException::withMessages([
                    'saldo' => "Saldo cuti tidak mencukupi. Sisa {$sisa} hari, dibutuhkan {$jumlahHari} hari.",
                ]);
            }
        }

        $manager = $employee->manager;
        $punyaAtasanAktif = $manager && $manager->user && $manager->user->aktif;
        $status = ($r->user()->role === User::ROLE_ATASAN || ! $punyaAtasanAktif)
            ? LeaveRequest::STATUS_PENDING_HRD
            : LeaveRequest::STATUS_PENDING_ATASAN;
        $path = $r->hasFile('lampiran') ? $r->file('lampiran')->store('lampiran') : null;

        $leave = DB::transaction(function () use ($employee, $jenis, $mulai, $selesai, $jumlahHari, $data, $status, $path) {
            $leave = LeaveRequest::create([
                'employee_id' => $employee->id,
                'leave_type_id' => $jenis->id,
                'mulai' => $mulai,
                'selesai' => $selesai,
                'jumlah_hari' => $jumlahHari,
                'alasan' => $data['alasan'],
                'status' => $status,
                'lampiran_path' => $path,
            ]);
            AuditService::log_audit('CREATE', $leave, [], $leave->auditSnapshot());

            return $leave;
        });

        return redirect('/riwayat')->with('ok', "Pengajuan #{$leave->id} terkirim dengan status {$status}.");
    }

    public function riwayat(Request $r)
    {
        $employee = $r->user()->employee;
        $data = $employee
            ? LeaveRequest::with('leaveType')->where('employee_id', $employee->id)->orderByDesc('id')->get()
            : collect();

        return view('riwayat', compact('data'));
    }

    public function batal(Request $r, int $id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        $employee = $r->user()->employee;
        abort_unless(
            $employee && $leaveRequest->employee_id === $employee->id,
            403,
            'Anda hanya dapat membatalkan pengajuan milik sendiri.'
        );

        DB::transaction(function () use ($leaveRequest) {
            $fresh = LeaveRequest::whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();
            if (! $fresh->bisaDibatalkan()) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan hanya dapat dibatalkan selama belum disetujui HRD.',
                ]);
            }
            $lama = $fresh->auditSnapshot();
            $updated = LeaveRequest::whereKey($fresh->id)
                ->whereIn('status', [LeaveRequest::STATUS_PENDING_ATASAN, LeaveRequest::STATUS_PENDING_HRD])
                ->update([
                    'status' => LeaveRequest::STATUS_CANCELLED,
                    'dibatalkan_pada' => now(),
                    'updated_at' => now(),
                ]);
            if ($updated !== 1) {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses.']);
            }
            $fresh->refresh();
            AuditService::log_audit('UPDATE', $fresh, $lama, $fresh->auditSnapshot());
        });

        return redirect('/riwayat')->with('ok', 'Pengajuan berhasil dibatalkan.');
    }
}
