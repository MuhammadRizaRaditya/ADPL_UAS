@extends('layouts.app')@section('isi')
<h2>Ajukan Cuti</h2>
<form class="card" method="POST" action="/ajukan" enctype="multipart/form-data">@csrf
<div class="row">
<div><label for="lt">Jenis cuti</label><select id="lt" name="leave_type_id" required>
@foreach($jenis as $j)<option value="{{ $j->id }}" @selected((string) old('leave_type_id') === (string) $j->id)>{{ $j->nama }}@if($j->memotong_saldo && isset($saldo[$j->id])) (sisa {{ $saldo[$j->id]->sisa() }} hari)@endif @if($j->wajib_lampiran) - wajib lampiran @endif</option>@endforeach
</select></div>
<div><label for="mulai">Tanggal mulai</label><input id="mulai" type="date" name="mulai" value="{{ old('mulai') }}" required></div>
<div><label for="selesai">Tanggal selesai</label><input id="selesai" type="date" name="selesai" value="{{ old('selesai') }}" required></div>
</div>
<div><label for="alasan">Alasan cuti</label><textarea id="alasan" name="alasan" rows="3" required>{{ old('alasan') }}</textarea></div>
<div><label for="lampiran">Lampiran (PDF/JPG/PNG, maks 5 MB; wajib untuk jenis tertentu)</label><input id="lampiran" type="file" name="lampiran" accept=".pdf,.jpg,.jpeg,.png"></div>
<p><button class="btn" type="submit">Kirim pengajuan</button> <a class="btn o" href="/riwayat" style="text-decoration:none;display:inline-block">Riwayat</a></p>
</form>
<p class="sm mu">Jumlah hari dihitung hari kerja Senin-Jumat, tidak termasuk Sabtu, Minggu, dan hari libur di tabel hari libur.</p>
@endsection
