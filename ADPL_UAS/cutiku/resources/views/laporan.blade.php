@extends('layouts.app')@section('isi')
<h2>Laporan Rekapitulasi Cuti</h2>
<form class="card np" method="GET" action="/laporan"><div class="row">
<div><label for="a">Periode awal</label><input id="a" type="date" name="awal" value="{{ request('awal', date('Y') . '-01-01') }}"></div>
<div><label for="b">Periode akhir</label><input id="b" type="date" name="akhir" value="{{ request('akhir', date('Y') . '-12-31') }}"></div>
<div><label for="d">Divisi</label><select id="d" name="divisi"><option value="">Semua divisi</option>@foreach($divisi as $d)<option value="{{ $d->id }}" @selected(request('divisi') == $d->id)>{{ $d->nama }}</option>@endforeach</select></div>
<div><label for="s">Status</label><select id="s" name="status"><option value="">Semua status</option>@foreach(\App\Models\PengajuanCuti::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') == $k)>{{ $v[0] }}</option>@endforeach</select></div></div>
<p><button class="btn">Buat laporan</button></p></form>
@if($data !== null)@if($data->isEmpty())<div class="card"><p class="mu">Tidak ada data pada periode ini.</p></div>@else
<div class="card"><h3>Ringkasan per divisi</h3><div class="tw"><table><thead><tr><th>Divisi</th><th>Pengajuan</th><th>Total hari</th></tr></thead><tbody>
@foreach($data->groupBy(fn($p) => $p->user->divisi->nama ?? '-') as $nama => $g)<tr><td>{{ $nama }}</td><td>{{ $g->count() }}</td><td>{{ $g->sum('jumlah_hari') }}</td></tr>@endforeach</tbody></table></div></div>
<div class="card"><h3>Rincian</h3><div class="tw"><table><thead><tr><th>Karyawan</th><th>Divisi</th><th>Jenis</th><th>Tanggal</th><th>Hari</th><th>Status</th></tr></thead><tbody>
@foreach($data as $p)<tr><td>{{ $p->user->name }}</td><td>{{ $p->user->divisi->nama ?? '-' }}</td><td>{{ $p->jenis->nama }}</td><td>{{ $p->mulai->format('d/m/Y') }} – {{ $p->selesai->format('d/m/Y') }}</td><td>{{ $p->jumlah_hari }}</td><td><span class="st {{ $p->kelas }}">{{ $p->label }}</span></td></tr>@endforeach</tbody></table></div>
<p class="np"><a class="btn o s" href="{{ request()->fullUrlWithQuery(['ekspor' => 'csv']) }}" style="text-decoration:none">Ekspor Excel (CSV)</a> <button class="btn o s" onclick="window.print()">Cetak / Simpan PDF</button></p></div>@endif @endif @endsection