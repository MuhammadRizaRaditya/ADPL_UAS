<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>CutiKu</title>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="{{ asset('css/cutiku.css') }}"></head><body>
@php
$u = auth()->user();
$menu = [['dash','dashboard','Dashboard','karyawan,atasan,hrd'],['profil','profil','Profil & Saldo Cuti','karyawan,atasan'],['ajukan','ajukan','Ajukan Cuti','karyawan,atasan'],
['riwayat','riwayat','Riwayat & Status Pengajuan','karyawan,atasan'],['setuju','persetujuan','Persetujuan Cuti','atasan,hrd'],['kal','kalender','Kalender Divisi','atasan'],
['lap','laporan','Laporan Cuti','hrd'],['kry','admin/karyawan','Data Karyawan & Divisi','hrd'],['jns','admin/jenis','Jenis Cuti & Saldo','hrd']];
$nn = \App\Models\Notifikasi::where('user_id', $u->id)->count();
@endphp
<div class="shell"><nav><div class="brand">@include('partials.logo')CutiKu</div>
@foreach($menu as $m)@if(in_array($u->role, explode(',', $m[3])))<a href="/{{ $m[1] }}" style="text-decoration:none"><button type="button" class="{{ request()->is($m[1]) ? 'on' : '' }}" style="width:100%">@include('partials.ico',['k'=>$m[0]]){{ $m[2] }}</button></a>@endif @endforeach
<form method="POST" action="/logout">@csrf<button style="width:100%">@include('partials.ico',['k'=>'out'])Keluar</button></form></nav>
<main><div class="top"><a class="bell" href="/dashboard" aria-label="Notifikasi">@include('partials.ico',['k'=>'bell','z'=>22])@if($nn)<i>{{ $nn }}</i>@endif</a><div class="usr">@include('partials.avatar',['z'=>32])<span>{{ $u->name }}</span></div></div>
@if(session('ok'))<div class="msg ok">✓ {{ session('ok') }}</div>@endif @if(session('warn'))<div class="msg warn">{{ session('warn') }}</div>@endif
@foreach($errors->all() as $e)<div class="msg err">{{ $e }}</div>@endforeach
@yield('isi')</main></div></body></html>