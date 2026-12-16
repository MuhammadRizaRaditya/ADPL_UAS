@extends('layouts.app')@section('isi')
<h2>Data Karyawan</h2>
@if(session('password_sementara'))<div class="msg warn">Password sementara untuk {{ $employee->user->name }}: <code>{{ session('password_sementara') }}</code> (tampil sekali)</div>@endif
<div class="card prof">
<div><h2 style="margin:0">{{ $employee->user->name }}</h2><div class="inf">
<span>NIP</span><b>{{ $employee->nip }}</b>
<span>Departemen</span><b>{{ $employee->department->nama ?? '-' }}</b>
<span>Jabatan</span><b>{{ $employee->position->nama ?? '-' }}</b>
<span>Atasan Langsung</span><b>{{ $employee->manager?->user?->name ?? '-' }}</b>
<span>Peran</span><b>{{ $employee->user->role }}</b>
<span>Status</span><b>{{ $employee->aktif ? 'Aktif' : 'Nonaktif' }}</b>
</div></div></div>
@if(auth()->user()->role === \App\Models\User::ROLE_HRD)
<form method="POST" action="/admin/employees/{{ $employee->id }}/reset-password">@csrf
<p><button class="btn o s" type="submit">Reset Password &amp; Buka Kunci</button></p>
</form>
@endif
@endsection
