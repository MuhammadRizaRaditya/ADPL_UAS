@extends('layouts.app')@section('isi')
<h2>Departemen</h2>
<form class="card" method="GET" action="/admin/departemen">
<div class="row"><div><label for="q">Cari departemen</label><input id="q" name="q" value="{{ request('q') }}"></div></div>
<p><button class="btn o" type="submit">Cari</button> <a class="btn o s" href="/admin/departemen" style="text-decoration:none">Reset</a></p>
</form>
<form class="card" method="POST" action="/admin/departemen">@csrf
<h3>Tambah departemen</h3>
<div class="row">
<div><label for="new-nama">Nama departemen</label><input id="new-nama" name="nama" value="{{ old('nama') }}" required></div>
<div><label for="new-min">Minimum personel hadir</label><input id="new-min" type="number" min="0" max="31" name="min_hadir" value="{{ old('min_hadir', 2) }}" required></div>
</div>
<p><button class="btn" type="submit">Simpan departemen</button></p>
</form>
<div class="card"><div class="tw"><table><thead><tr><th>Nama</th><th>Minimum hadir</th><th>Jumlah karyawan</th><th>Ubah</th><th>Hapus</th></tr></thead><tbody>
@forelse($departments as $d)<tr>
<td><label class="sm mu" for="dn-{{ $d->id }}">Nama</label><input id="dn-{{ $d->id }}" form="df-{{ $d->id }}" name="nama" value="{{ $d->nama }}" required></td>
<td><label class="sm mu" for="dm-{{ $d->id }}">Minimum hadir</label><input id="dm-{{ $d->id }}" form="df-{{ $d->id }}" type="number" min="0" max="31" name="min_hadir" value="{{ $d->min_hadir }}" style="width:90px" required></td>
<td>{{ $d->employees_count }}</td>
<td><form id="df-{{ $d->id }}" method="POST" action="/admin/departemen/{{ $d->id }}">@csrf @method('PUT')<button class="btn o s" type="submit">Simpan</button></form></td>
<td><form method="POST" action="/admin/departemen/{{ $d->id }}">@csrf @method('DELETE')<button class="btn o s" type="submit">Hapus</button></form></td>
</tr>
@empty<tr><td colspan="5" class="mu">Departemen tidak ditemukan.</td></tr>@endforelse
</tbody></table></div>{{ $departments->links() }}</div>
@endsection
