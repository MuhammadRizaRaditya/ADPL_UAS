@extends('layouts.app')@section('isi')
<h2>Halo, {{ explode(' ', auth()->user()->name)[0] }}</h2>
<div class="grid">@if(auth()->user()->role == 'hrd')
<div class="card stat"><b>{{ $menunggu }}</b>Menunggu keputusan final</div><div class="card stat"><b>{{ $karyawan }}</b>Karyawan aktif</div><div class="card stat"><b>{{ $disetujui }}</b>Cuti disetujui</div>
@else<div class="card stat"><b>{{ $tahunan ? $tahunan->sisa() : 0 }} hari</b>Sisa cuti tahunan {{ now()->year }}</div><div class="card stat"><b>{{ $berjalan }}</b>Pengajuan berjalan</div>
@if(auth()->user()->role == 'atasan')<div class="card stat"><b>{{ $menunggu }}</b>Menunggu keputusan Anda</div>@endif @endif</div>
@if(auth()->user()->role != 'hrd')<p><a class="btn" href="/ajukan" style="text-decoration:none;display:inline-block">Ajukan cuti</a></p>@endif
<div class="card"><h3>Notifikasi terbaru</h3>@forelse($notif as $n)<p style="margin:.3em 0">{{ $n->teks }} <span class="mu sm">{{ $n->created_at->format('d/m/Y') }}</span></p>@empty<p class="mu">Belum ada notifikasi.</p>@endforelse</div>@endsection