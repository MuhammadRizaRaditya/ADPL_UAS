@extends('layouts.app')@section('isi')
<h2>Absensi</h2>
@if(! $employee)<div class="msg warn">Akun Anda belum terhubung dengan data karyawan.</div>@endif
@if($employee)
<div class="card">
<h3>Absensi Hari Ini ({{ now()->format('d-m-Y') }})</h3>
@if($hariIni)
<p>Masuk: <b>{{ $hariIni->jam_masuk ?? '-' }}</b> &middot; Keluar: <b>{{ $hariIni->jam_keluar ?? '-' }}</b> &middot; Status: <b>{{ $hariIni->status }}</b></p>
@if($hariIni->keterangan)<p class="sm mu">Keterangan: {{ $hariIni->keterangan }}</p>@endif
@else
<p class="mu">Belum ada check-in hari ini.</p>
@endif
@if(! $hariIni)
<form method="POST" action="/absensi/check-in" style="display:inline">@csrf<button class="btn" type="submit">Check-in</button></form>
@elseif(! $hariIni->jam_keluar && $hariIni->jam_masuk)
<form method="POST" action="/absensi/check-out" style="display:inline">@csrf<button class="btn" type="submit">Check-out</button></form>
@elseif($hariIni->jam_keluar)
<span class="pill pg">Selesai</span>
@endif
</div>
@endif
@include('absensi._rekap', ['rekap' => $rekap, 'bulan' => $bulan])
<form class="card" method="GET" action="/absensi">
<div class="row"><div><label for="bulan">Filter bulan</label><input id="bulan" type="month" name="bulan" value="{{ $bulan }}"></div></div>
<p><button class="btn o" type="submit">Tampilkan</button> <a class="btn o s" href="/absensi" style="text-decoration:none">Bulan ini</a></p>
</form>
<div class="card"><h3>Riwayat Absensi Pribadi</h3><div class="tw"><table><thead><tr><th>Tanggal</th><th>Jam masuk</th><th>Jam keluar</th><th>Status</th><th>Keterangan</th></tr></thead><tbody>
@forelse($riwayat as $a)<tr>
<td>{{ $a->tanggal->format('d-m-Y') }}</td>
<td>{{ $a->jam_masuk ?? '-' }}</td>
<td>{{ $a->jam_keluar ?? '-' }}</td>
<td>{{ $a->status }}</td>
<td>{{ $a->keterangan ?? '-' }}</td>
</tr>
@empty<tr><td colspan="5" class="mu">Belum ada data absensi pada bulan ini.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
