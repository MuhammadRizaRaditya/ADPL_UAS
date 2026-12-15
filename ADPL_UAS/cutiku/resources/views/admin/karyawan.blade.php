@extends('layouts.app')@section('isi')
<h2>Data Karyawan & Divisi</h2>
<form class="card" method="POST" action="/admin/karyawan">@csrf<h3>Tambah karyawan</h3><div class="row">
<div><label>Nama</label><input name="name" value="{{ old('name') }}"></div><div><label>NIK</label><input name="nik" value="{{ old('nik') }}"></div>
<div><label>Username</label><input name="username" value="{{ old('username') }}"></div><div><label>Password awal</label><input name="password"></div>
<div><label>Divisi</label><select name="divisi_id">@foreach($divisi as $d)<option value="{{ $d->id }}">{{ $d->nama }}</option>@endforeach</select></div><div><label>Tanggal masuk</label><input type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk') }}"></div></div>
<p><button class="btn">Simpan karyawan</button></p></form>
<div class="card"><h3>Daftar karyawan</h3><div class="tw"><table><thead><tr><th>Nama</th><th>NIK</th><th>Divisi</th><th>Peran</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($users as $u)<tr><td>{{ $u->name }}</td><td>{{ $u->nik }}</td><td>{{ $u->divisi->nama ?? '-' }}</td><td>{{ ucfirst($u->role) }}</td><td>{{ $u->aktif ? 'Aktif' : 'Nonaktif/terkunci' }}</td>
<td><form method="POST" action="/admin/karyawan/{{ $u->id }}/toggle">@csrf<button class="btn o s">{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></td></tr>@endforeach</tbody></table></div></div>
<div class="card"><h3>Divisi (minimum personel hadir)</h3>@foreach($divisi as $d)<form method="POST" action="/admin/divisi/{{ $d->id }}" style="display:flex;gap:.6rem;align-items:center;margin:.4rem 0">@csrf<span style="width:140px">{{ $d->nama }}</span><input type="number" min="0" name="min_hadir" value="{{ $d->min_hadir }}" style="width:90px"><button class="btn o s">Simpan</button></form>@endforeach</div>@endsection