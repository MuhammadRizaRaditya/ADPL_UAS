@extends('layouts.app')@section('isi')
<h2>Profil & Saldo Cuti</h2><p class="mu" style="margin-top:0">Informasi profil dan saldo cuti Anda</p>
@php $u = auth()->user(); @endphp
<div class="card prof">@include('partials.avatar',['z'=>120])<div><h2 style="margin:0">{{ $u->name }}</h2><div class="inf">
<span>@include('partials.ico',['k'=>'kry','z'=>16])</span><span>NIK</span><b>{{ $u->nik }}</b>
<span>@include('partials.ico',['k'=>'dash','z'=>16])</span><span>Departemen</span><b>{{ $u->employee?->department?->nama ?? $u->divisi?->nama ?? '-' }}</b>
<span>@include('partials.ico',['k'=>'setuju','z'=>16])</span><span>Jabatan</span><b>{{ $u->employee?->position?->nama ?? '-' }}</b>
<span>@include('partials.ico',['k'=>'kal','z'=>16])</span><span>Tanggal Masuk</span><b>{{ optional($u->employee?->tanggal_masuk ?? $u->tanggal_masuk)->format('d/m/Y') }}</b></div></div></div>
<div class="card" style="padding:0;overflow:hidden"><h3 style="padding:1rem 1.3rem .6rem;margin:0">Saldo Cuti Anda</h3>
@if($saldo->isEmpty())<div class="msg warn" style="margin:1rem">Saldo belum tersedia, hubungi HRD.</div>@else
<div class="tw"><table><thead><tr><th>Jenis Cuti</th><th>Kuota</th><th>Terpakai</th><th>Dalam Proses</th><th>Sisa</th></tr></thead><tbody>
@foreach($saldo as $s)<tr><td>{{ $s->leaveType?->nama ?? '-' }}</td><td>{{ $s->kuota }}</td><td>{{ $s->terpakai }}</td><td>{{ $s->dalam_proses }}</td><td><span class="pill {{ $s->sisa() >= $s->kuota / 2 ? 'pg' : 'pb' }}">{{ $s->sisa() }}</span></td></tr>@endforeach
</tbody></table></div>@endif</div><p class="mu sm">Sisa = kuota - terpakai - dalam proses.</p>@endsection
