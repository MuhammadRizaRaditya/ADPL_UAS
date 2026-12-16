@extends('layouts.app')@section('isi')
<h2>Inbox Persetujuan Atasan</h2>
<p class="sm mu">Hanya pengajuan PENDING_ATASAN dari bawahan langsung Anda.</p>
@forelse($pengajuan as $p)
<div class="card">
<h3>{{ $p->employee->user->name ?? '-' }} &middot; {{ $p->leaveType->nama ?? '-' }} <span class="pill">{{ $p->status }}</span></h3>
<p style="margin:0">{{ $p->mulai->format('d-m-Y') }} - {{ $p->selesai->format('d-m-Y') }} ({{ $p->jumlah_hari }} hari kerja)</p>
<p class="mu">{{ $p->alasan }}</p>
@if($p->lampiran_path)<p class="sm">Lampiran: {{ basename($p->lampiran_path) }}</p>@endif
<form method="POST" action="/persetujuan/{{ $p->id }}" style="display:inline">@csrf
<input type="hidden" name="keputusan" value="approve">
<button class="btn" type="submit">Setujui</button>
</form>
<form method="POST" action="/persetujuan/{{ $p->id }}" style="margin-top:.6rem">@csrf
<input type="hidden" name="keputusan" value="reject">
<label for="alasan-{{ $p->id }}">Alasan penolakan (wajib)</label>
<textarea id="alasan-{{ $p->id }}" name="alasan" rows="2" required></textarea>
<p><button class="btn d" type="submit">Tolak</button></p>
</form>
</div>
@empty
<div class="card"><p class="mu">Tidak ada pengajuan yang menunggu atasan.</p></div>
@endforelse
@endsection
