<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index(Request $r)
    {
        $cari = trim((string) $r->input('q'));
        $departments = Department::withCount('employees')
            ->when($cari !== '', fn ($q) => $q->where('nama', 'like', "%{$cari}%"))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.departemen', compact('departments'));
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'nama' => 'required|string|max:100|unique:departments,nama',
            'min_hadir' => 'required|integer|min:0|max:31',
        ], $this->pesan());

        DB::transaction(function () use ($data) {
            $department = Department::create($data);
            AuditService::log_audit('CREATE', $department, [], $this->snapshot($department));
        });

        return back()->with('ok', 'Departemen berhasil ditambahkan.');
    }

    public function update(Request $r, Department $department)
    {
        $data = $r->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('departments', 'nama')->ignore($department->id)],
            'min_hadir' => 'required|integer|min:0|max:31',
        ], $this->pesan());

        DB::transaction(function () use ($department, $data) {
            $lama = $this->snapshot($department);
            $department->update($data);
            AuditService::log_audit('UPDATE', $department, $lama, $this->snapshot($department));
        });

        return back()->with('ok', 'Departemen berhasil diperbarui.');
    }

    public function destroy(Department $department)
    {
        if ($department->employees()->exists()) {
            return back()->withErrors(['umum' => 'Departemen tidak dapat dihapus karena masih dipakai karyawan.']);
        }

        DB::transaction(function () use ($department) {
            $lama = $this->snapshot($department);
            $department->delete();
            AuditService::log_audit('DELETE', $department, $lama, []);
        });

        return back()->with('ok', 'Departemen berhasil dihapus.');
    }

    private function pesan(): array
    {
        return [
            'nama.required' => 'Nama departemen wajib diisi.',
            'nama.unique' => 'Nama departemen sudah dipakai.',
            'nama.max' => 'Nama departemen maksimal 100 karakter.',
            'min_hadir.required' => 'Minimum personel hadir wajib diisi.',
            'min_hadir.integer' => 'Minimum personel hadir harus berupa angka.',
            'min_hadir.min' => 'Minimum personel hadir minimal 0.',
            'min_hadir.max' => 'Minimum personel hadir maksimal 31.',
        ];
    }

    private function snapshot(Department $department): array
    {
        return $department->only(['nama', 'min_hadir']);
    }
}
