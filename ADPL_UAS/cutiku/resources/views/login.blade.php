<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login – CutiKu</title>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="{{ asset('css/cutiku.css') }}"></head><body>
<div class="login"><div class="lcard"><div class="brand" style="color:var(--ac)">@include('partials.logo')CutiKu</div>@include('partials.illus')
<h1>Sistem Informasi Pengajuan Cuti Karyawan</h1><p class="mu sm" style="margin:0">Kelola cuti dengan mudah, cepat, dan transparan</p>
<form method="POST" action="/login">@csrf
<label for="lu" class="sm mu" style="font-weight:500">Username</label><input id="lu" name="username" value="{{ old('username') }}" placeholder="Username" autocomplete="username">
<label for="lp" class="sm mu" style="font-weight:500">Password</label><input id="lp" type="password" name="password" placeholder="Password" autocomplete="current-password">
@foreach($errors->all() as $e)<div class="msg err">{{ $e }}</div>@endforeach
<p style="margin:1rem 0 0"><button class="btn w" type="submit">Login</button></p></form>
<a class="lk" href="#" onclick="alert('Hubungi Admin HRD untuk mereset password.');return false">Lupa password?</a><p class="ft">© {{ date('Y') }} CutiKu. Semua hak dilindungi.</p></div>
<div class="demo">Akun uji: hrd/hrd123 · budi/budi123 (atasan) · andi/andi123 (karyawan)</div></div></body></html>