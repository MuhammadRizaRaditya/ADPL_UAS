@extends('layouts.app')@section('isi')
@php $edit = isset($employee) && $employee; @endphp
<h2>{{ $edit ? 'Edit Karyawan' : 'Tambah Karyawan' }}</h2>
<form class="card" method="POST" action="{{ $edit ? '/admin/karyawan/'.$employee->id : '/admin/karyawan' }}">@csrf
@if($edit)@method('PUT')@endif
<div class="row">
<div><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name', $edit ? $employee->user->name : '') }}" required></div>
<div><label for="username">Username</label><input id="username" name="username" value="{{ old('username', $edit ? $employee->user->username : '') }}" required></div>
<div><label for="nip">NIP</label><input id="nip" name="nip" value="{{ old('nip', $edit ? $employee->nip : '') }}" required></div>
<div><label for="role">Peran</label><select id="role" name="role">@foreach(\App\Models\User::ROLES as $role)<option value="{{ $role }}" @selected(old('role', $edit ? $employee->user->role : \App\Models\User::ROLE_KARYAWAN) === $role)>{{ $role }}</option>@endforeach</select></div>
<div><label for="password">Password {{ $edit ? '(kosongkan bila tidak diubah)' : 'awal' }}</label><input id="password" type="password" name="password" autocomplete="new-password" @if(! $edit) required @endif></div>
<div><label for="department_id">Departemen</label><select id="department_id" name="department_id" required><option value="">Pilih departemen</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected((string) old('department_id', $edit ? $employee->department_id : '') === (string) $d->id)>{{ $d->nama }}</option>@endforeach</select></div>
<div><label for="position_id">Jabatan</label><select id="position_id" name="position_id" required><option value="">Pilih jabatan</option>@foreach($positions as $p)<option value="{{ $p->id }}" @selected((string) old('position_id', $edit ? $employee->position_id : '') === (string) $p->id)>{{ $p->nama }}</option>@endforeach</select></div>
<div><label for="manager_id">Atasan langsung</label><select id="manager_id" name="manager_id"><option value="">Tidak ada</option>@foreach($managers as $m)<option value="{{ $m->id }}" @selected((string) old('manager_id', $edit ? $employee->manager_id : '') === (string) $m->id)>{{ $m->user->name }} ({{ $m->nip }})</option>@endforeach</select></div>
<div><label for="tanggal_masuk">Tanggal masuk</label><input id="tanggal_masuk" type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', $edit && $employee->tanggal_masuk ? $employee->tanggal_masuk->toDateString() : '') }}" required></div>
<div><label for="tanggal_keluar">Tanggal keluar</label><input id="tanggal_keluar" type="date" name="tanggal_keluar" value="{{ old('tanggal_keluar', $edit && $employee->tanggal_keluar ? $employee->tanggal_keluar->toDateString() : '') }}"></div>
</div>
<p><button class="btn" type="submit">{{ $edit ? 'Simpan perubahan' : 'Tambah karyawan' }}</button> <a class="btn o" href="/admin/karyawan" style="text-decoration:none">Kembali</a></p>
</form>
@endsection
