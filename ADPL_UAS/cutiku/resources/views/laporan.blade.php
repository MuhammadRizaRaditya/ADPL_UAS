@extends('layouts.app')@section('isi')
<h2>Laporan Rekap Absensi & Cuti</h2>
<form class="card" method="GET" action="/laporan">
<div class="row">
<div><label for="awal">Periode awal</label><input id="awal" type="date" name="awal" value="{{ $awal }}"></div>
<div><label for="akhir">Periode akhir</label><input id="akhir" type="date" name="akhir" value="{{ $akhir }}"></div>
<div><label for="dept">Departemen</label><select id="dept" name="department_id"><option value="">Semua departemen</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected((string) $departmentId === (string) $d->id)>{{ $d->nama }}</option>@endforeach</select></div>
</div>
<p><button class="btn" type="submit">Tampilkan</button> <a class="btn o" href="/laporan" style="text-decoration:none;display:inline-block">Reset</a></p>
</form>
@php
$filter = ['awal' => $awal, 'akhir' => $akhir];
if ($departmentId) { $filter['department_id'] = $departmentId; }
@endphp

<div class="card">
<h3>Rekap Absensi</h3>
<p class="sm">Total data: <b>{{ $absensi->total() }}</b> &middot;
@foreach($ringkasanAbsensi as $status => $jumlah){{ $status }}: <b>{{ $jumlah }}</b> @endforeach</p>
<p>
<a class="btn o s" href="/laporan/absensi/export?{{ http_build_query($filter + ['format' => 'csv']) }}" style="text-decoration:none">Ekspor CSV</a>
<a class="btn o s" href="/laporan/absensi/export?{{ http_build_query($filter + ['format' => 'excel']) }}" style="text-decoration:none">Ekspor Excel</a>
</p>
<div class="tw"><table><thead><tr><th>Karyawan</th><th>NIP</th><th>Departemen</th><th>Tanggal</th><th>Jam masuk</th><th>Jam keluar</th><th>Status</th><th>Keterangan</th></tr></thead><tbody>
@forelse($absensi as $a)
<tr>
<td>{{ $a->employee->user->name ?? '-' }}</td>
<td>{{ $a->employee->nip ?? '-' }}</td>
<td>{{ $a->employee->department->nama ?? '-' }}</td>
<td>{{ $a->tanggal->format('d-m-Y') }}</td>
<td>{{ $a->jam_masuk ?? '-' }}</td>
<td>{{ $a->jam_keluar ?? '-' }}</td>
<td>{{ $a->status }}</td>
<td>{{ $a->keterangan ?? '-' }}</td>
</tr>
@empty
<tr><td colspan="8" class="mu">Tidak ada data absensi pada periode/filter ini.</td></tr>
@endforelse
</tbody></table></div>{{ $absensi->links() }}
</div>

<div class="card">
<h3>Rekap Cuti</h3>
<p class="sm">Total data: <b>{{ $cuti->total() }}</b> &middot; Total hari kerja: <b>{{ $ringkasanCuti->sum('total_hari') }}</b>
@foreach($ringkasanCuti as $status => $r) &middot; {{ $status }}: <b>{{ $r->jumlah }}</b>@endforeach</p>
<p>
<a class="btn o s" href="/laporan/cuti/export?{{ http_build_query($filter + ['format' => 'csv']) }}" style="text-decoration:none">Ekspor CSV</a>
<a class="btn o s" href="/laporan/cuti/export?{{ http_build_query($filter + ['format' => 'excel']) }}" style="text-decoration:none">Ekspor Excel</a>
</p>
<div class="tw"><table><thead><tr><th>Karyawan</th><th>NIP</th><th>Departemen</th><th>Jenis Cuti</th><th>Mulai</th><th>Selesai</th><th>Hari</th><th>Status</th><th>Alasan</th><th>Catatan</th></tr></thead><tbody>
@forelse($cuti as $p)
<tr>
<td>{{ $p->employee->user->name ?? '-' }}</td>
<td>{{ $p->employee->nip ?? '-' }}</td>
<td>{{ $p->employee->department->nama ?? '-' }}</td>
<td>{{ $p->leaveType->nama ?? '-' }}</td>
<td>{{ $p->mulai->format('d-m-Y') }}</td>
<td>{{ $p->selesai->format('d-m-Y') }}</td>
<td>{{ $p->jumlah_hari }}</td>
<td>{{ $p->status }}</td>
<td>{{ $p->alasan }}</td>
<td>{{ $p->catatan ?? '-' }}</td>
</tr>
@empty
<tr><td colspan="10" class="mu">Tidak ada data cuti pada periode/filter ini.</td></tr>
@endforelse
</tbody></table></div>{{ $cuti->links() }}
</div>
@endsection
