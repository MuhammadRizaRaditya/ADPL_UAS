@extends('layouts.app')@section('isi')
<h2>Inbox Persetujuan HRD</h2>
<div class="card">
<h3>Menunggu Keputusan HRD (PENDING_HRD)</h3>
@forelse($pending as $p)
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
<p class="mu">Tidak ada pengajuan pada tahap HRD.</p>
@endforelse
</div>
<div class="card">
<h3>Override HRD (wajib alasan)</h3>
@forelse($override as $p)
<div class="card">
<h3>{{ $p->employee->user->name ?? '-' }} &middot; {{ $p->leaveType->nama ?? '-' }} <span class="pill">{{ $p->status }}</span></h3>
<p style="margin:0">{{ $p->mulai->format('d-m-Y') }} - {{ $p->selesai->format('d-m-Y') }} ({{ $p->jumlah_hari }} hari kerja)</p>
<p class="mu">{{ $p->alasan }}</p>
<form method="POST" action="/persetujuan/{{ $p->id }}/override">@csrf
<div><label for="ov-k-{{ $p->id }}">Keputusan override</label><select id="ov-k-{{ $p->id }}" name="keputusan"><option value="approve">APPROVE</option><option value="reject">REJECT</option></select></div>
<div><label for="ov-a-{{ $p->id }}">Alasan override (wajib)</label><textarea id="ov-a-{{ $p->id }}" name="alasan" rows="2" required></textarea></div>
<p><button class="btn o" type="submit">Simpan override</button></p>
</form>
</div>
@empty
<p class="mu">Tidak ada pengajuan yang dapat di-override.</p>
@endforelse
</div>
@endsection
