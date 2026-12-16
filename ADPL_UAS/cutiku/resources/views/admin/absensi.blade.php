@extends('layouts.app')@section('isi')
<h2>Rekap Absensi Seluruh Karyawan</h2>
<form class="card" method="GET" action="/admin/absensi">
<div class="row">
<div><label for="f-dept">Departemen</label><select id="f-dept" name="department_id"><option value="">Semua</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected((string) $departmentId === (string) $d->id)>{{ $d->nama }}</option>@endforeach</select></div>
<div><label for="f-bulan">Bulan</label><input id="f-bulan" type="month" name="bulan" value="{{ $bulan }}"></div>
<div><label for="f-status">Status</label><select id="f-status" name="status"><option value="">Semua</option>@foreach($statuses as $s)<option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>@endforeach</select></div>
</div>
<p><button class="btn o" type="submit">Terapkan</button> <a class="btn o s" href="/admin/absensi" style="text-decoration:none">Reset</a></p>
</form>
@include('absensi._rekap', ['rekap' => $rekap, 'bulan' => $bulan])
<form class="card" method="POST" action="/admin/absensi/koreksi">@csrf
<h3>Koreksi / Tambah Absensi Manual</h3>
<div class="row">
<div><label for="k-emp">Karyawan</label><select id="k-emp" name="employee_id" required><option value="">Pilih karyawan</option>@foreach($employees as $e)<option value="{{ $e->id }}" @selected((string) old('employee_id') === (string) $e->id)>{{ $e->user->name }} ({{ $e->nip }})</option>@endforeach</select></div>
<div><label for="k-tgl">Tanggal</label><input id="k-tgl" type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required></div>
<div><label for="k-status">Status</label><select id="k-status" name="status" required>@foreach($statuses as $s)<option value="{{ $s }}" @selected(old('status', 'HADIR') === $s)>{{ $s }}</option>@endforeach</select></div>
<div><label for="k-masuk">Jam masuk</label><input id="k-masuk" type="time" name="jam_masuk" value="{{ old('jam_masuk') }}"></div>
<div><label for="k-keluar">Jam keluar</label><input id="k-keluar" type="time" name="jam_keluar" value="{{ old('jam_keluar') }}"></div>
<div><label for="k-alasan">Alasan koreksi (wajib)</label><input id="k-alasan" name="keterangan" value="{{ old('keterangan') }}" required maxlength="500"></div>
</div>
<p><button class="btn" type="submit">Simpan koreksi</button></p>
</form>
<div class="card"><div class="tw"><table><thead><tr><th>Karyawan</th><th>Departemen</th><th>Tanggal</th><th>Jam masuk</th><th>Jam keluar</th><th>Status</th><th>Keterangan</th></tr></thead><tbody>
@forelse($data as $a)<tr>
<td>{{ $a->employee->user->name ?? '-' }} <span class="sm mu">({{ $a->employee->nip ?? '-' }})</span></td>
<td>{{ $a->employee->department->nama ?? '-' }}</td>
<td>{{ $a->tanggal->format('d-m-Y') }}</td>
<td>{{ $a->jam_masuk ?? '-' }}</td>
<td>{{ $a->jam_keluar ?? '-' }}</td>
<td>{{ $a->status }}</td>
<td>{{ $a->keterangan ?? '-' }}</td>
</tr>
@empty<tr><td colspan="7" class="mu">Belum ada data absensi untuk filter ini.</td></tr>@endforelse
</tbody></table></div>{{ $data->links() }}</div>
@endsection
