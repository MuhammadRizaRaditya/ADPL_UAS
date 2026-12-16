@extends('layouts.app')@section('isi')
<h2>Halo, {{ explode(' ', auth()->user()->name)[0] }}</h2>
<div class="grid">
<div class="card stat"><b>{{ $totalAktif }}</b>Karyawan aktif</div>
<div class="card stat"><b>{{ $hadir }}</b>Hadir hari ini</div>
<div class="card stat"><b>{{ $telat }}</b>Telat hari ini</div>
<div class="card stat"><b>{{ $izin }}</b>Izin hari ini</div>
<div class="card stat"><b>{{ $menungguFinal }}</b>Cuti menunggu final</div>
</div>
<div class="card">
<h3>Karyawan dengan Saldo Cuti Hampir Habis (sisa &le; {{ $batasSaldo }} hari)</h3>
<div class="tw"><table><thead><tr><th>Karyawan</th><th>NIP</th><th>Jenis Cuti</th><th>Sisa</th></tr></thead><tbody>
@forelse($saldoMenipis as $s)
<tr><td>{{ $s->employee->user->name ?? '-' }}</td><td>{{ $s->employee->nip ?? '-' }}</td><td>{{ $s->leaveType->nama ?? '-' }}</td><td>{{ $s->sisa() }} hari</td></tr>
@empty
<tr><td colspan="4" class="mu">Tidak ada saldo cuti yang hampir habis.</td></tr>
@endforelse
</tbody></table></div>
</div>
@endsection
