<?php

namespace App\Http\Controllers;

use App\Models\LeaveType;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeaveTypeController extends Controller
{
    public function index(Request $r)
    {
        $cari = trim((string) $r->input('q'));
        $jenis = LeaveType::query()
            ->when($cari !== '', fn ($q) => $q->where('nama', 'like', "%{$cari}%"))
            ->when($r->filled('status'), fn ($q) => $q->where('aktif', $r->input('status') === 'aktif'))
            ->when($r->filled('tahunan'), fn ($q) => $q->where('tahunan', $r->boolean('tahunan')))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.jenis', compact('jenis'));
    }

    public function store(Request $r)
    {
        $data = $this->validasi($r);

        DB::transaction(function () use ($data) {
            $leaveType = LeaveType::create($data);
            AuditService::log_audit('CREATE', $leaveType, [], $this->snapshot($leaveType));
        });

        return back()->with('ok', 'Jenis cuti berhasil ditambahkan.');
    }

    public function update(Request $r, LeaveType $leaveType)
    {
        $data = $this->validasi($r, $leaveType);

        DB::transaction(function () use ($leaveType, $data) {
            $lama = $this->snapshot($leaveType);
            $leaveType->update($data);
            AuditService::log_audit('UPDATE', $leaveType, $lama, $this->snapshot($leaveType));
        });

        return back()->with('ok', 'Jenis cuti berhasil diperbarui. Jatah baru berlaku untuk saldo karyawan baru.');
    }

    public function destroy(LeaveType $leaveType)
    {
        if ($leaveType->balances()->exists() || $leaveType->requests()->exists()) {
            return back()->withErrors(['umum' => 'Jenis cuti tidak dapat dihapus karena masih dipakai.']);
        }

        DB::transaction(function () use ($leaveType) {
            $lama = $this->snapshot($leaveType);
            $leaveType->delete();
            AuditService::log_audit('DELETE', $leaveType, $lama, []);
        });

        return back()->with('ok', 'Jenis cuti berhasil dihapus.');
    }

    private function validasi(Request $r, ?LeaveType $jenis = null): array
    {
        $data = $r->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('leave_types', 'nama')->ignore($jenis?->id)],
            'kuota' => 'required|integer|min:0|max:365',
        ], [
            'nama.required' => 'Nama jenis cuti wajib diisi.',
            'nama.unique' => 'Nama jenis cuti sudah dipakai.',
            'nama.max' => 'Nama jenis cuti maksimal 100 karakter.',
            'kuota.required' => 'Jatah tahunan wajib diisi.',
            'kuota.integer' => 'Jatah tahunan harus berupa angka.',
            'kuota.min' => 'Jatah tahunan minimal 0 hari.',
            'kuota.max' => 'Jatah tahunan maksimal 365 hari.',
        ]);

        return $data + [
            'wajib_lampiran' => $r->boolean('wajib_lampiran'),
            'memotong_saldo' => $r->boolean('memotong_saldo'),
            'tahunan' => $r->boolean('tahunan'),
            'aktif' => $r->has('aktif') ? $r->boolean('aktif') : ($jenis?->aktif ?? true),
        ];
    }

    private function snapshot(LeaveType $leaveType): array
    {
        return $leaveType->only(['nama', 'kuota', 'wajib_lampiran', 'memotong_saldo', 'tahunan', 'aktif']);
    }
}
