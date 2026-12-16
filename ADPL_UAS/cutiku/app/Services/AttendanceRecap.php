<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceRecap
{
    /** Rekap bulanan turunan per karyawan: HADIR/TELAT/IZIN/SAKIT/DINAS_LUAR/CUTI/ALPA + konflik. */
    public static function untukBulan(string $bulan, Collection $employees): array
    {
        $awal = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();
        $ids = $employees->pluck('id');

        $libur = DB::table('hari_liburs')
            ->whereDate('tanggal', '>=', $awal->toDateString())
            ->whereDate('tanggal', '<=', $akhir->toDateString())
            ->pluck('tanggal')
            ->map(fn ($d) => substr((string) $d, 0, 10))
            ->all();

        $absensi = Attendance::whereIn('employee_id', $ids)
            ->whereDate('tanggal', '>=', $awal->toDateString())
            ->whereDate('tanggal', '<=', $akhir->toDateString())
            ->get()
            ->keyBy(fn ($a) => $a->employee_id.'|'.$a->tanggal->toDateString());

        $cuti = LeaveRequest::whereIn('employee_id', $ids)
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('mulai', '<=', $akhir->toDateString())
            ->whereDate('selesai', '>=', $awal->toDateString())
            ->get()
            ->groupBy('employee_id');

        $status = array_values(array_unique(array_merge(
            Attendance::STATUSES,
            ['CUTI', 'ALPA', 'KONFLIK']
        )));
        $hariIni = now()->toDateString();
        $hasil = [];

        foreach ($employees as $employee) {
            $harian = [];
            $ringkasan = array_fill_keys($status, 0);
            $cutiKaryawan = $cuti->get($employee->id, collect());
            $tanggalMasuk = $employee->tanggal_masuk?->toDateString();
            $tanggalKeluar = $employee->tanggal_keluar?->toDateString();

            for ($tanggal = $awal->copy(); $tanggal->lte($akhir); $tanggal->addDay()) {
                $date = $tanggal->toDateString();
                if (($tanggalMasuk && $date < $tanggalMasuk) || ($tanggalKeluar && $date > $tanggalKeluar)) {
                    $harian[$date] = null;

                    continue;
                }
                if ($tanggal->isWeekend() || in_array($date, $libur, true)) {
                    $harian[$date] = null;

                    continue;
                }

                $absen = $absensi->get($employee->id.'|'.$date);
                $sedangCuti = $cutiKaryawan->contains(
                    fn ($c) => $c->mulai->toDateString() <= $date && $c->selesai->toDateString() >= $date
                );

                if ($sedangCuti) {
                    $statusHari = 'CUTI';
                    if ($absen && $absen->status === Attendance::STATUS_HADIR) {
                        $ringkasan['KONFLIK']++;
                    }
                } elseif ($absen) {
                    $statusHari = $absen->status;
                } elseif ($date < $hariIni) {
                    $statusHari = 'ALPA';
                } else {
                    $statusHari = null;
                }

                $harian[$date] = $statusHari;
                if ($statusHari !== null && array_key_exists($statusHari, $ringkasan)) {
                    $ringkasan[$statusHari]++;
                }
            }

            $hasil[$employee->id] = [
                'employee' => $employee,
                'harian' => $harian,
                'ringkasan' => $ringkasan,
            ];
        }

        return $hasil;
    }
}
