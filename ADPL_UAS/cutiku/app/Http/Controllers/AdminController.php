<?php
namespace App\Http\Controllers;

use App\Models\{Divisi, JenisCuti, SaldoCuti, User};
use Illuminate\Http\Request;

class AdminController extends Controller
{
    // UC-11 / FR-05
    public function karyawan()
    {
        return view('admin.karyawan', ['users' => User::with('divisi')->where('role', '!=', User::ROLE_HRD)->orderBy('name')->get(), 'divisi' => Divisi::all()]);
    }
    public function simpanKaryawan(Request $r)
    {
        $d = $r->validate(['name' => 'required', 'nik' => 'required|unique:users', 'username' => 'required|unique:users',
            'password' => 'required|min:6', 'divisi_id' => 'required|exists:divisis,id', 'tanggal_masuk' => 'required|date'],
            ['nik.unique' => 'NIK sudah dipakai.', 'username.unique' => 'Username sudah dipakai.']);
        User::create($d + ['role' => User::ROLE_KARYAWAN]);
        SaldoCuti::inisialisasi(now()->year); SaldoCuti::inisialisasi(now()->year + 1);
        return back()->with('ok', 'Karyawan ditambahkan.');
    }
    public function toggle($id)
    {
        $u = User::findOrFail($id); $u->update(['aktif' => !$u->aktif, 'percobaan_gagal' => 0]);
        return back()->with('ok', 'Status akun diperbarui.');
    }
    public function divisi(Request $r, $id)
    {
        Divisi::findOrFail($id)->update($r->validate(['min_hadir' => 'required|integer|min:0']));
        return back()->with('ok', 'Tersimpan.');
    }

    // UC-12 / FR-06
    public function jenis() { return view('admin.jenis', ['jenis' => JenisCuti::all()]); }
    public function simpanJenis(Request $r, $id)
    {
        $j = JenisCuti::findOrFail($id); $r->validate(['kuota' => 'required|integer|min:0']);
        if ($j->tahunan && $r->kuota < 12) return back()->withErrors(['umum' => 'Kuota cuti tahunan tidak boleh kurang dari 12 hari kerja.']); // BR-01
        $j->update(['kuota' => $r->kuota]);
        return back()->with('ok', 'Kuota tersimpan. Berlaku untuk saldo yang dibuat berikutnya.');
    }
    public function inisialisasi(Request $r)
    {
        $r->validate(['tahun' => 'required|integer|min:2020|max:2100']); SaldoCuti::inisialisasi((int) $r->tahun);
        return back()->with('ok', "Saldo {$r->tahun} siap.");
    }
}
