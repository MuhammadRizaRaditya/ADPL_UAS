@extends('layouts.app')@section('isi')
<h2>Data Karyawan</h2>
<p><a class="btn" href="/admin/karyawan/create" style="text-decoration:none;display:inline-block">Tambah Karyawan</a></p>
<form class="card" method="GET" action="/admin/karyawan">
<div class="row">
<div><label for="q">Cari nama, username, atau NIP</label><input id="q" name="q" value="{{ request('q') }}"></div>
<div><label for="f-dept">Departemen</label><select id="f-dept" name="department_id"><option value="">Semua</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected((string) request('department_id') === (string) $d->id)>{{ $d->nama }}</option>@endforeach</select></div>
<div><label for="f-pos">Jabatan</label><select id="f-pos" name="position_id"><option value="">Semua</option>@foreach($positions as $p)<option value="{{ $p->id }}" @selected((string) request('position_id') === (string) $p->id)>{{ $p->nama }}</option>@endforeach</select></div>
<div><label for="f-status">Status</label><select id="f-status" name="status"><option value="">Semua</option><option value="aktif" @selected(request('status') === 'aktif')>Aktif</option><option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option></select></div>
<div><label for="f-role">Peran</label><select id="f-role" name="role"><option value="">Semua</option>@foreach(\App\Models\User::ROLES as $role)<option value="{{ $role }}" @selected(request('role') === $role)>{{ $role }}</option>@endforeach</select></div>
</div>
<p><button class="btn o" type="submit">Terapkan</button> <a class="btn o s" href="/admin/karyawan" style="text-decoration:none">Reset</a></p>
</form>
<div class="card"><div class="tw"><table><thead><tr><th>Nama</th><th>NIP</th><th>Username</th><th>Departemen</th><th>Jabatan</th><th>Atasan</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($employees as $e)<tr>
<td><a href="/employees/{{ $e->id }}">{{ $e->user->name }}</a></td>
<td>{{ $e->nip }}</td>
<td>{{ $e->user->username }}</td>
<td>{{ $e->department->nama ?? '-' }}</td>
<td>{{ $e->position->nama ?? '-' }}</td>
<td>{{ $e->manager?->user?->name ?? '-' }}</td>
<td>{{ $e->user->role }}</td>
<td>{{ $e->aktif ? 'Aktif' : 'Nonaktif' }}</td>
<td>
<a class="btn o s" href="/admin/karyawan/{{ $e->id }}/edit" style="text-decoration:none">Edit</a>
<form method="POST" action="/admin/karyawan/{{ $e->id }}/toggle" style="display:inline">@csrf<button class="btn o s">{{ $e->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
</td></tr>
@empty<tr><td colspan="9" class="mu">Data karyawan tidak ditemukan.</td></tr>@endforelse
</tbody></table></div>{{ $employees->links() }}</div>
@endsection
