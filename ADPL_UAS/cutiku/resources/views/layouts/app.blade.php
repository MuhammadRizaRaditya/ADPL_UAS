<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>CutiKu</title>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="{{ asset('css/cutiku.css') }}"><script src="{{ asset('js/cutiku.js') }}" defer></script></head><body>
@php
$u = auth()->user();
$menu = [['dash','dashboard','Dashboard','KARYAWAN,ATASAN,HRD'],['kal','absensi','Absensi','KARYAWAN,ATASAN,HRD'],['profil','profil','Profil & Saldo Cuti','KARYAWAN,ATASAN,HRD'],['profil','password','Ubah Password','KARYAWAN,ATASAN,HRD'],['ajukan','ajukan','Ajukan Cuti','KARYAWAN,ATASAN'],
['riwayat','riwayat','Riwayat & Status Pengajuan','KARYAWAN,ATASAN'],['setuju','persetujuan','Persetujuan Cuti','ATASAN,HRD'],['kal','kalender','Kalender Divisi','ATASAN'],['kry','absensi/tim','Rekap Kehadiran Tim','ATASAN'],
['lap','laporan','Laporan Cuti','HRD'],['kry','admin/absensi','Rekap Absensi','HRD'],['kry','admin/karyawan','Data Karyawan','HRD'],['kry','admin/departemen','Departemen','HRD'],['kry','admin/jabatan','Jabatan','HRD'],['jns','admin/jenis','Jenis Cuti & Jatah','HRD']];
$nn = \App\Models\Notifikasi::where('user_id', $u->id)->count();
@endphp
<div class="shell"><nav aria-label="Navigasi utama"><div class="brand">@include('partials.logo')CutiKu</div>
@foreach($menu as $m)@if(in_array($u->role, explode(',', $m[3]), true))<a href="/{{ $m[1] }}" style="text-decoration:none"><button type="button" class="navbtn {{ request()->is($m[1]) ? 'on' : '' }}">@include('partials.ico',['k'=>$m[0]]){{ $m[2] }}</button></a>@endif @endforeach
<form method="POST" action="/logout">@csrf<button class="navbtn" type="submit">@include('partials.ico',['k'=>'out'])Keluar</button></form></nav>
<main><div class="top"><a class="bell" href="/dashboard" aria-label="Notifikasi">@include('partials.ico',['k'=>'bell','z'=>22])@if($nn)<i>{{ $nn }}</i>@endif</a><details class="usr-menu"><summary class="usr" aria-label="Menu profil {{ $u->name }}">@include('partials.avatar',['z'=>32])<span>{{ $u->name }}</span></summary><div class="profile-menu"><a href="/profil">Profil Saya</a><form method="POST" action="/logout">@csrf<button type="submit">Keluar</button></form></div></details></div>
@if(session('ok'))<div class="msg ok" role="status">&#10003; {{ session('ok') }}</div>@endif @if(session('warn'))<div class="msg warn" role="alert">{{ session('warn') }}</div>@endif
@foreach($errors->all() as $e)<div class="msg err" role="alert">{{ $e }}</div>@endforeach
@yield('isi')</main></div></body></html>
