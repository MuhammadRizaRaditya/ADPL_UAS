@extends('layouts.app')@section('isi')
<h2>Halo, {{ explode(' ', auth()->user()->name)[0] }}</h2>
<div class="card">
<h3>Status Absensi Hari Ini ({{ now()->format('d-m-Y') }})</h3>
@if($absen)
<p>Status: <b>{{ $absen->status }}</b> &middot; Masuk: <b>{{ $absen->jam_masuk ?? '-' }}</b> &middot; Keluar: <b>{{ $absen->jam_keluar ?? '-' }}</b></p>
@else
<p class="mu">Belum check-in hari ini.</p>
@endif
<p><a class="btn o s" href="/absensi" style="text-decoration:none;display:inline-block">Buka Absensi</a></p>
</div>
<div class="card">
<h3>Sisa cuti tahunan {{ now()->year }}</h3>
@forelse($saldo as $s)
<div class="stat" style="display:inline-block;margin-right:1.5rem"><b>{{ $s->sisa() }} hari</b> {{ $s->leaveType->nama ?? '-' }}</div>
@empty
<p class="mu">Belum ada saldo cuti tahun ini.</p>
@endforelse
</div>
<div class="card">
<h3>5 Pengajuan Terakhir</h3>
@forelse($pengajuan as $p)
<p>{{ $p->leaveType->nama ?? '-' }}: {{ $p->mulai->format('d-m-Y') }} - {{ $p->selesai->format('d-m-Y') }} ({{ $p->jumlah_hari }} hari) <span class="pill">{{ $p->status }}</span><br><span class="sm mu">{{ $p->alasan }}</span></p>
@empty
<p class="mu">Belum ada pengajuan cuti.</p>
@endforelse
<p><a class="btn" href="/ajukan" style="text-decoration:none;display:inline-block">Ajukan cuti</a></p>
</div>
@endsection
