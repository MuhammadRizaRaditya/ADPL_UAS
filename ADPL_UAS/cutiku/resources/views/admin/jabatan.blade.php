@extends('layouts.app')@section('isi')
<h2>Jabatan</h2>
<form class="card" method="GET" action="/admin/jabatan">
<div class="row"><div><label for="q">Cari jabatan</label><input id="q" name="q" value="{{ request('q') }}"></div></div>
<p><button class="btn o" type="submit">Cari</button> <a class="btn o s" href="/admin/jabatan" style="text-decoration:none">Reset</a></p>
</form>
<form class="card" method="POST" action="/admin/jabatan">@csrf
<h3>Tambah jabatan</h3>
<div class="row"><div><label for="new-nama">Nama jabatan</label><input id="new-nama" name="nama" value="{{ old('nama') }}" required></div></div>
<p><button class="btn" type="submit">Simpan jabatan</button></p>
</form>
<div class="card"><div class="tw"><table><thead><tr><th>Nama</th><th>Jumlah karyawan</th><th>Ubah</th><th>Hapus</th></tr></thead><tbody>
@forelse($positions as $p)<tr>
<td><label class="sm mu" for="pn-{{ $p->id }}">Nama</label><input id="pn-{{ $p->id }}" form="pf-{{ $p->id }}" name="nama" value="{{ $p->nama }}" required></td>
<td>{{ $p->employees_count }}</td>
<td><form id="pf-{{ $p->id }}" method="POST" action="/admin/jabatan/{{ $p->id }}">@csrf @method('PUT')<button class="btn o s" type="submit">Simpan</button></form></td>
<td><form method="POST" action="/admin/jabatan/{{ $p->id }}">@csrf @method('DELETE')<button class="btn o s" type="submit">Hapus</button></form></td>
</tr>
@empty<tr><td colspan="4" class="mu">Jabatan tidak ditemukan.</td></tr>@endforelse
</tbody></table></div>{{ $positions->links() }}</div>
@endsection
