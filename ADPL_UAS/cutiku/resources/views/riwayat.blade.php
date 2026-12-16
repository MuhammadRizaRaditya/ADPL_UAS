@extends('layouts.app')@section('isi')
<h2>Riwayat Pengajuan Cuti</h2>
<div class="card">
@if($data->isEmpty())<p class="mu">Belum ada riwayat.</p>@else
<div class="tw"><table><thead><tr><th>No</th><th>Jenis</th><th>Tanggal</th><th>Hari</th><th>Status</th><th>Alasan</th><th>Catatan</th><th>Lampiran</th><th>Aksi</th></tr></thead><tbody>
@foreach($data as $p)<tr>
<td>#{{ $p->id }}</td>
<td>{{ $p->leaveType->nama ?? '-' }}</td>
<td>{{ $p->mulai->format('d-m-Y') }} - {{ $p->selesai->format('d-m-Y') }}</td>
<td>{{ $p->jumlah_hari }}</td>
<td>{{ $p->status }}</td>
<td>{{ $p->alasan }}</td>
<td>{{ $p->catatan ?? '-' }}</td>
<td>{{ $p->lampiran_path ? basename($p->lampiran_path) : '-' }}</td>
<td>@if($p->bisaDibatalkan())<form method="POST" action="/riwayat/{{ $p->id }}/batal">@csrf<button class="btn o s" type="submit">Batalkan</button></form>@else - @endif</td>
</tr>@endforeach
</tbody></table></div>
@endif
<p class="sm mu">Saldo cuti dipotong hanya saat HRD menyetujui pengajuan.</p>
</div>
@endsection
