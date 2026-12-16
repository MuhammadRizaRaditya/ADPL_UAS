@extends('layouts.app')@section('isi')
<h2>Rekap Kehadiran Bawahan Langsung</h2>
<form class="card" method="GET" action="/absensi/tim">
<div class="row"><div><label for="bulan">Filter bulan</label><input id="bulan" type="month" name="bulan" value="{{ $bulan }}"></div></div>
<p><button class="btn o" type="submit">Tampilkan</button> <a class="btn o s" href="/absensi/tim" style="text-decoration:none">Bulan ini</a></p>
</form>
@include('absensi._rekap', ['rekap' => $rekap, 'bulan' => $bulan])
<div class="card"><div class="tw"><table><thead><tr><th>Karyawan</th><th>Departemen</th><th>Tanggal</th><th>Jam masuk</th><th>Jam keluar</th><th>Status</th><th>Keterangan</th></tr></thead><tbody>
@forelse($data as $a)<tr>
<td>{{ $a->employee->user->name ?? '-' }}</td>
<td>{{ $a->employee->department->nama ?? '-' }}</td>
<td>{{ $a->tanggal->format('d-m-Y') }}</td>
<td>{{ $a->jam_masuk ?? '-' }}</td>
<td>{{ $a->jam_keluar ?? '-' }}</td>
<td>{{ $a->status }}</td>
<td>{{ $a->keterangan ?? '-' }}</td>
</tr>
@empty<tr><td colspan="7" class="mu">Belum ada data absensi bawahan langsung pada bulan ini.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
