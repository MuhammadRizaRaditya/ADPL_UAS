@extends('layouts.app')@section('isi')
<h2>Kalender Cuti Divisi {{ $div->nama }}</h2>
<p><a class="btn o s" href="?bulan={{ $awal->copy()->subMonth()->format('Y-m') }}" style="text-decoration:none">‹ Sebelumnya</a> <b style="margin:0 .6rem">{{ $awal->format('m/Y') }}</b> <a class="btn o s" href="?bulan={{ $awal->copy()->addMonth()->format('Y-m') }}" style="text-decoration:none">Berikutnya ›</a></p>
<div class="card"><div class="cal">@foreach(['Min','Sen','Sel','Rab','Kam','Jum','Sab'] as $n)<div class="h">{{ $n }}</div>@endforeach
@for($i = 0; $i < $awal->dayOfWeek; $i++)<div class="h"></div>@endfor
@foreach($peta as $d => $names)<div class="{{ in_array($d, $libur) ? 'lb' : '' }}"><b>{{ $d }}</b>@foreach($names as $n)<span class="n">{{ explode(' ', $n)[0] }}</span>@endforeach</div>@endforeach</div>
<p class="mu sm">Sel biru muda = hari libur. Label kuning = anggota yang cuti.</p></div>@endsection