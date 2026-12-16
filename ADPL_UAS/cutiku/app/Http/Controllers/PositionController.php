<?php

namespace App\Http\Controllers;

use App\Models\Position;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PositionController extends Controller
{
    public function index(Request $r)
    {
        $cari = trim((string) $r->input('q'));
        $positions = Position::withCount('employees')
            ->when($cari !== '', fn ($q) => $q->where('nama', 'like', "%{$cari}%"))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.jabatan', compact('positions'));
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'nama' => 'required|string|max:100|unique:positions,nama',
        ], $this->pesan());

        DB::transaction(function () use ($data) {
            $position = Position::create($data);
            AuditService::log_audit('CREATE', $position, [], $this->snapshot($position));
        });

        return back()->with('ok', 'Jabatan berhasil ditambahkan.');
    }

    public function update(Request $r, Position $position)
    {
        $data = $r->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('positions', 'nama')->ignore($position->id)],
        ], $this->pesan());

        DB::transaction(function () use ($position, $data) {
            $lama = $this->snapshot($position);
            $position->update($data);
            AuditService::log_audit('UPDATE', $position, $lama, $this->snapshot($position));
        });

        return back()->with('ok', 'Jabatan berhasil diperbarui.');
    }

    public function destroy(Position $position)
    {
        if ($position->employees()->exists()) {
            return back()->withErrors(['umum' => 'Jabatan tidak dapat dihapus karena masih dipakai karyawan.']);
        }

        DB::transaction(function () use ($position) {
            $lama = $this->snapshot($position);
            $position->delete();
            AuditService::log_audit('DELETE', $position, $lama, []);
        });

        return back()->with('ok', 'Jabatan berhasil dihapus.');
    }

    private function pesan(): array
    {
        return [
            'nama.required' => 'Nama jabatan wajib diisi.',
            'nama.unique' => 'Nama jabatan sudah dipakai.',
            'nama.max' => 'Nama jabatan maksimal 100 karakter.',
        ];
    }

    private function snapshot(Position $position): array
    {
        return $position->only(['nama']);
    }
}
