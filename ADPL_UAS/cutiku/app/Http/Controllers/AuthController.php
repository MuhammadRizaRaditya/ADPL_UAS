<?php

namespace App\Http\Controllers;

use App\Models\LeaveBalance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    private const MAKS_PERCOBAAN = 5;

    private const MENIT_KUNCI = 15;

    public function formLogin()
    {
        return Auth::check() ? redirect('/dashboard') : view('login');
    }

    // FR-01 / UC-01: login, kunci sementara setelah 5 kali gagal
    public function login(Request $r)
    {
        $r->validate(['username' => 'required', 'password' => 'required'],
            ['username.required' => 'Username wajib diisi.', 'password.required' => 'Password wajib diisi.']);

        $u = User::where('username', $r->username)->first();
        if (! $u || ! $u->aktif) {
            return back()->withInput($r->only('username'))
                ->withErrors(['username' => 'Login gagal. Akun tidak ditemukan atau nonaktif, hubungi Admin HRD.']);
        }

        if ($u->terkunci_sampai && $u->terkunci_sampai->isFuture()) {
            return back()->withInput($r->only('username'))
                ->withErrors(['username' => 'Akun terkunci sementara. Coba lagi dalam 15 menit atau hubungi Admin HRD.']);
        }

        if (! Hash::check($r->password, $u->password)) {
            $u->increment('percobaan_gagal');
            if ($u->percobaan_gagal >= self::MAKS_PERCOBAAN) {
                $u->update(['percobaan_gagal' => 0, 'terkunci_sampai' => now()->addMinutes(self::MENIT_KUNCI)]);

                return back()->withInput($r->only('username'))
                    ->withErrors(['username' => 'Akun terkunci sementara selama 15 menit setelah 5 kali gagal.']);
            }

            return back()->withInput($r->only('username'))
                ->withErrors(['password' => 'Password salah. Sisa percobaan: '.(self::MAKS_PERCOBAAN - $u->percobaan_gagal).'.']);
        }

        $u->update(['percobaan_gagal' => 0, 'terkunci_sampai' => null]);
        Auth::login($u);
        $r->session()->regenerate();

        return redirect($u->must_change_password ? '/password' : '/dashboard');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }

    // UC-02: profil dan saldo
    public function profil()
    {
        $user = Auth::user();
        $employee = $user->employee;
        $saldo = $employee
            ? LeaveBalance::with('leaveType')
                ->where('employee_id', $employee->id)
                ->where('tahun', now()->year)
                ->orderBy('id')->get()
            : collect();

        return view('profil', ['saldo' => $saldo]);
    }
}
