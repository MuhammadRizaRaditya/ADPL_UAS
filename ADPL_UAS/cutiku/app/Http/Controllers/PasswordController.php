<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    public function edit(Request $r)
    {
        return view('password', ['wajib' => $r->user()->must_change_password]);
    }

    // F-02: ganti password dengan verifikasi password lama
    public function update(Request $r)
    {
        $data = $r->validate([
            'password_lama' => 'required',
            'password_baru' => 'required|string|min:8|confirmed|different:password_lama',
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password_baru.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $u = $r->user();
        if (! Hash::check($data['password_lama'], $u->password)) {
            return back()->withErrors(['password_lama' => 'Password lama salah.']);
        }

        $u->update([
            'password' => $data['password_baru'],
            'must_change_password' => false,
        ]);
        $r->session()->regenerate();

        return redirect('/dashboard')->with('ok', 'Password berhasil diubah.');
    }
}
