@php $kolomRekap = ['HADIR', 'TELAT', 'IZIN', 'SAKIT', 'DINAS_LUAR', 'CUTI', 'ALPA', 'KONFLIK']; @endphp
<div class="card">
<h3>Rekap Kehadiran Bulanan ({{ $bulan }})</h3>
<div class="tw"><table>
<thead><tr><th>Karyawan</th>@foreach($kolomRekap as $s)<th>{{ $s }}</th>@endforeach</tr></thead>
<tbody>
@forelse($rekap as $r)
<tr>
<td>{{ $r['employee']->user->name ?? '-' }}</td>
@foreach($kolomRekap as $s)<td>{{ $r['ringkasan'][$s] ?? 0 }}</td>@endforeach
</tr>
@empty
<tr><td colspan="9" class="mu">Tidak ada karyawan untuk rekap.</td></tr>
@endforelse
</tbody>
</table></div>
<p class="sm mu">Rekap turunan: cuti disetujui dihitung CUTI; hari kerja lampau tanpa catatan dihitung ALPA; KONFLIK = HADIR pada tanggal cuti disetujui.</p>
</div>
