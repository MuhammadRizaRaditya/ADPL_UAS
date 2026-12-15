<?php
namespace App\Http\Controllers;

use App\Models\{Notifikasi, PengajuanCuti, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Hash};

class AuthController extends Controller
{
    public function formLogin() { return Auth::check() ? redirect('/dashboard') : view('login'); }

    // FR-01 / UC-01: login, kunci akun setelah 5 kali gagal
    public function login(Request $r)
    {
        $r->validate(['username' => 'required', 'password' => 'required'],
            ['username.required' => 'Username wajib diisi.', 'password.required' => 'Password wajib diisi.']);
        $u = User::where('username', $r->username)->first();
        if (!$u || !$u->aktif)
            return back()->withInput()->withErrors(['username' => 'Login gagal. Akun tidak ditemukan atau nonaktif, hubungi Admin HRD.']);
        if (!Hash::check($r->password, $u->password)) {
            $u->increment('percobaan_gagal');
            if ($u->percobaan_gagal >= 5) {
                $u->update(['aktif' => false]);
                return back()->withInput()->withErrors(['username' => 'Akun terkunci setelah 5 kali gagal. Hubungi Admin HRD.']);
            }
            return back()->withInput()->withErrors(['password' => 'Password salah. Sisa percobaan: ' . (5 - $u->percobaan_gagal) . '.']);
        }
        $u->update(['percobaan_gagal' => 0]);
        Auth::login($u);
        $r->session()->regenerate();
        return redirect('/dashboard');
    }

    public function logout(Request $r)
    {
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return redirect('/login');
    }

    public function dashboard()
    {
        $u = Auth::user();
        $tahunan = $u->role === 'hrd' ? null : $u->saldoTahun(now()->year)->first(fn ($s) => $s->jenis->tahunan);
        return view('dashboard', [
            'tahunan' => $tahunan,
            'berjalan' => $u->pengajuan()->whereIn('status', ['DIAJUKAN', 'DISETUJUI_ATASAN'])->count(),
            'menunggu' => PengajuanCuti::menunggu($u)->count(),
            'karyawan' => User::where('role', '!=', 'hrd')->where('aktif', true)->count(),
            'disetujui' => PengajuanCuti::where('status', 'DISETUJUI')->count(),
            'notif' => Notifikasi::where('user_id', $u->id)->latest()->take(6)->get(),
        ]);
    }

    // UC-02: profil dan saldo
    public function profil() { return view('profil', ['saldo' => Auth::user()->saldoTahun(now()->year)]); }
}
