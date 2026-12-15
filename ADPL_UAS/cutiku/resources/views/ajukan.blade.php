@extends('layouts.app')@section('isi')
<h2>Ajukan Cuti</h2><form class="card" method="POST" action="/ajukan" enctype="multipart/form-data">@csrf
<label for="j">Jenis cuti</label><select id="j" name="jenis_cuti_id" onchange="lamp()">@foreach($jenis as $j)
<option value="{{ $j->id }}" data-l="{{ $j->wajib_lampiran ? 1 : 0 }}" @selected(old('jenis_cuti_id') == $j->id)>{{ $j->nama }}@if($j->memotong_saldo && isset($saldo[$j->id])) (sisa {{ $saldo[$j->id]->sisa() }})@endif</option>@endforeach</select>
<div class="row"><div><label for="m">Tanggal mulai</label><input id="m" type="date" name="mulai" min="{{ date('Y-m-d') }}" value="{{ old('mulai') }}"></div>
<div><label for="s">Tanggal selesai</label><input id="s" type="date" name="selesai" min="{{ date('Y-m-d') }}" value="{{ old('selesai') }}"></div></div>
<label for="a">Alasan</label><textarea id="a" name="alasan" rows="3">{{ old('alasan') }}</textarea>
<div id="lw"><label for="f">Lampiran (PDF/JPG/PNG, maks 2 MB)</label><input id="f" type="file" name="lampiran" accept=".pdf,.jpg,.jpeg,.png"></div>
<p><button class="btn">Kirim pengajuan</button> <a class="btn o" href="/dashboard" style="text-decoration:none;display:inline-block">Batal</a></p></form>
<script>function lamp(){var o=document.getElementById('j');document.getElementById('lw').style.display=o.selectedOptions[0].dataset.l=='1'?'block':'none'}lamp()</script>@endsection