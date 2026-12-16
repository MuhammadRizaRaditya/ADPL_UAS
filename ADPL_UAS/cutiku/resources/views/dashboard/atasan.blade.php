@extends('layouts.app')@section('isi')
<h2>Halo, {{ explode(' ', auth()->user()->name)[0] }}</h2>
<div class="grid">
<div class="card stat"><b>{{ $menunggu }}</b>Menunggu keputusan Anda</div>
<div class="card stat"><b>{{ $bawahan->count() }}</b>Bawahan langsung</div>
<div class="card stat"><b>{{ $kehadiran->count() }}</b>Sudah absen hari ini</div>
</div>
<div class="card">
<h3>Kehadiran Tim Hari Ini ({{ now()->format('d-m-Y') }})</h3>
<div class="tw"><table><thead><tr><th>Karyawan</th><th>Status</th><th>Jam masuk</th><th>Jam keluar</th></tr></thead><tbody>
@forelse($bawahan as $e)
@php $a = $kehadiran->get($e->id); @endphp
<tr><td>{{ $e->user->name ?? '-' }}</td><td>{{ $a->status ?? 'Belum absen' }}</td><td>{{ $a->jam_masuk ?? '-' }}</td><td>{{ $a->jam_keluar ?? '-' }}</td></tr>
@empty
<tr><td colspan="4" class="mu">Belum ada bawahan langsung.</td></tr>
@endforelse
</tbody></table></div>
</div>
<div class="card">
<h3>Bawahan Sedang Cuti Hari Ini</h3>
@forelse($cutiHariIni as $p)
<p>{{ $p->employee->user->name ?? '-' }} &middot; {{ $p->leaveType->nama ?? '-' }} ({{ $p->mulai->format('d-m-Y') }} - {{ $p->selesai->format('d-m-Y') }})</p>
@empty
<p class="mu">Tidak ada bawahan langsung yang sedang cuti hari ini.</p>
@endforelse
<p><a class="btn" href="/persetujuan" style="text-decoration:none;display:inline-block">Buka Inbox Persetujuan</a></p>
</div>
@endsection
