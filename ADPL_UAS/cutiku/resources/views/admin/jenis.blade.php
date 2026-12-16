@extends('layouts.app')@section('isi')
<h2>Jenis Cuti & Jatah Tahunan</h2>
<form class="card" method="GET" action="/admin/jenis">
<div class="row">
<div><label for="q">Cari jenis cuti</label><input id="q" name="q" value="{{ request('q') }}"></div>
<div><label for="f-status">Status</label><select id="f-status" name="status"><option value="">Semua</option><option value="aktif" @selected(request('status') === 'aktif')>Aktif</option><option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option></select></div>
<div><label for="f-tahunan">Tahunan</label><select id="f-tahunan" name="tahunan"><option value="">Semua</option><option value="1" @selected(request('tahunan') === '1')>Ya</option><option value="0" @selected(request('tahunan') === '0')>Tidak</option></select></div>
</div>
<p><button class="btn o" type="submit">Terapkan</button> <a class="btn o s" href="/admin/jenis" style="text-decoration:none">Reset</a></p>
</form>
<form class="card" method="POST" action="/admin/jenis">@csrf
<h3>Tambah jenis cuti</h3>
<div class="row">
<div><label for="new-nama">Nama jenis cuti</label><input id="new-nama" name="nama" value="{{ old('nama') }}" required></div>
<div><label for="new-kuota">Jatah tahunan (hari)</label><input id="new-kuota" type="number" min="0" max="365" name="kuota" value="{{ old('kuota', 12) }}" required></div>
<div><label for="new-wajib"><input id="new-wajib" type="checkbox" name="wajib_lampiran" value="1"> Wajib lampiran</label></div>
<div><label for="new-potong"><input id="new-potong" type="checkbox" name="memotong_saldo" value="1" checked> Memotong saldo</label></div>
<div><label for="new-tahunan"><input id="new-tahunan" type="checkbox" name="tahunan" value="1"> Cuti tahunan</label></div>
<div><input type="hidden" name="aktif" value="0"><label for="new-aktif"><input id="new-aktif" type="checkbox" name="aktif" value="1" checked> Aktif</label></div>
</div>
<p><button class="btn" type="submit">Simpan jenis cuti</button></p>
</form>
<div class="card"><div class="tw"><table><thead><tr><th>Nama</th><th>Jatah tahunan</th><th>Wajib lampiran</th><th>Memotong saldo</th><th>Tahunan</th><th>Aktif</th><th>Ubah</th><th>Hapus</th></tr></thead><tbody>
@forelse($jenis as $j)<tr>
<td><label class="sm mu" for="jn-{{ $j->id }}">Nama</label><input id="jn-{{ $j->id }}" form="jf-{{ $j->id }}" name="nama" value="{{ $j->nama }}" required></td>
<td><label class="sm mu" for="jk-{{ $j->id }}">Jatah</label><input id="jk-{{ $j->id }}" form="jf-{{ $j->id }}" type="number" min="0" max="365" name="kuota" value="{{ $j->kuota }}" style="width:80px" required></td>
<td><input id="jw-{{ $j->id }}" form="jf-{{ $j->id }}" type="checkbox" name="wajib_lampiran" value="1" @checked($j->wajib_lampiran)><label class="sm mu" for="jw-{{ $j->id }}">Wajib</label></td>
<td><input id="jp-{{ $j->id }}" form="jf-{{ $j->id }}" type="checkbox" name="memotong_saldo" value="1" @checked($j->memotong_saldo)><label class="sm mu" for="jp-{{ $j->id }}">Potong</label></td>
<td><input id="jt-{{ $j->id }}" form="jf-{{ $j->id }}" type="checkbox" name="tahunan" value="1" @checked($j->tahunan)><label class="sm mu" for="jt-{{ $j->id }}">Tahunan</label></td>
<td><input type="hidden" form="jf-{{ $j->id }}" name="aktif" value="0"><input id="ja-{{ $j->id }}" form="jf-{{ $j->id }}" type="checkbox" name="aktif" value="1" @checked($j->aktif)><label class="sm mu" for="ja-{{ $j->id }}">Aktif</label></td>
<td><form id="jf-{{ $j->id }}" method="POST" action="/admin/jenis/{{ $j->id }}">@csrf @method('PUT')<button class="btn o s" type="submit">Simpan</button></form></td>
<td><form method="POST" action="/admin/jenis/{{ $j->id }}">@csrf @method('DELETE')<button class="btn o s" type="submit">Hapus</button></form></td>
</tr>
@empty<tr><td colspan="8" class="mu">Jenis cuti tidak ditemukan.</td></tr>@endforelse
</tbody></table></div>{{ $jenis->links() }}</div>
@endsection
