@extends('layouts.app')@section('isi')
@php $u = auth()->user(); @endphp
<h2>Persetujuan Cuti</h2><p class="mu">{{ $u->role == 'ATASAN' ? 'Tingkat 1 – divisi ' . $u->divisi->nama : 'Tingkat 2 – persetujuan final' }}</p>
@forelse($data as $p)@php $d = $p->user->divisi; $hadir = $d->hadir($p->mulai, $p->selesai, $p->user_id); $bentrok = $d->cutiNama($p->mulai, $p->selesai, $p->user_id); @endphp
<form class="card" method="POST" action="/persetujuan/{{ $p->id }}">@csrf
<h3>{{ $p->user->name }} · {{ $p->jenis->nama }} <span class="st {{ $p->kelas }}">{{ $p->label }}</span></h3>
<p style="margin:0">{{ $p->mulai->format('d/m/Y') }} – {{ $p->selesai->format('d/m/Y') }} ({{ $p->jumlah_hari }} hari kerja)</p>
<p class="mu">{{ $p->alasan }}@if($p->lampiran_path)<br>Lampiran: {{ basename($p->lampiran_path) }}@endif</p>
<p class="sm">Personel hadir divisi: <b>{{ $hadir }}</b> (minimum {{ $d->min_hadir }}) · {{ $bentrok->count() ? 'Cuti bersamaan: ' . $bentrok->join(', ') : 'Tidak ada bentrok' }}</p>
@if($hadir < $d->min_hadir)<div class="msg warn">Personel hadir di bawah minimum divisi.</div>@endif
<label for="c{{ $p->id }}">Catatan (wajib bila menolak)</label><textarea id="c{{ $p->id }}" name="catatan" rows="2"></textarea>
<p><button class="btn" name="keputusan" value="setuju">Setujui</button> <button class="btn d" name="keputusan" value="tolak">Tolak</button></p></form>
@empty<div class="card"><p class="mu">Tidak ada pengajuan yang menunggu.</p></div>@endforelse @endsection