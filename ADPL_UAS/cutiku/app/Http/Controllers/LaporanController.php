<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Services\XlsxExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LaporanController extends Controller
{
    public function index(Request $r)
    {
        [$awal, $akhir, $departmentId] = $this->filter($r);
        $departments = Department::orderBy('nama')->get();

        $absensi = $this->queryAbsensi($awal, $akhir, $departmentId)
            ->paginate(15, ['*'], 'absensi_page')->withQueryString();
        $cuti = $this->queryCuti($awal, $akhir, $departmentId)
            ->paginate(15, ['*'], 'cuti_page')->withQueryString();

        $ringkasanAbsensi = $this->queryAbsensi($awal, $akhir, $departmentId)
            ->reorder()->setEagerLoads([])
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');
        $ringkasanCuti = $this->queryCuti($awal, $akhir, $departmentId)
            ->reorder()->setEagerLoads([])
            ->selectRaw('status, COUNT(*) as jumlah, COALESCE(SUM(jumlah_hari), 0) as total_hari')
            ->groupBy('status')
            ->get()->keyBy('status');

        return view('laporan', compact(
            'departments', 'awal', 'akhir', 'departmentId',
            'absensi', 'cuti', 'ringkasanAbsensi', 'ringkasanCuti'
        ));
    }

    public function exportAbsensi(Request $r)
    {
        $r->validate(['format' => 'required|in:csv,excel,xlsx']);
        [$awal, $akhir, $departmentId] = $this->filter($r);
        $rows = $this->queryAbsensi($awal, $akhir, $departmentId)->get()->map(fn ($a) => [
            $a->employee->user->name ?? '-',
            $a->employee->nip ?? '-',
            $a->employee->department->nama ?? '-',
            $a->tanggal?->toDateString(),
            $a->jam_masuk ?? '',
            $a->jam_keluar ?? '',
            $a->status,
            $a->keterangan ?? '',
        ])->all();
        $headers = ['Karyawan', 'NIP', 'Departemen', 'Tanggal', 'Jam Masuk', 'Jam Keluar', 'Status', 'Keterangan'];
        $nama = 'rekap-absensi-'.$awal.'_'.$akhir;

        if ($r->format === 'csv') {
            return $this->csv($nama.'.csv', $headers, $rows);
        }

        return XlsxExporter::download($nama.'.xlsx', $headers, $rows);
    }

    public function exportCuti(Request $r)
    {
        $r->validate(['format' => 'required|in:csv,excel,xlsx']);
        [$awal, $akhir, $departmentId] = $this->filter($r);
        $rows = $this->queryCuti($awal, $akhir, $departmentId)->get()->map(fn ($p) => [
            $p->employee->user->name ?? '-',
            $p->employee->nip ?? '-',
            $p->employee->department->nama ?? '-',
            $p->leaveType->nama ?? '-',
            $p->mulai?->toDateString(),
            $p->selesai?->toDateString(),
            $p->jumlah_hari,
            $p->status,
            $p->alasan,
            $p->catatan ?? '',
        ])->all();
        $headers = ['Karyawan', 'NIP', 'Departemen', 'Jenis Cuti', 'Mulai', 'Selesai', 'Hari Kerja', 'Status', 'Alasan', 'Catatan'];
        $nama = 'rekap-cuti-'.$awal.'_'.$akhir;

        if ($r->format === 'csv') {
            return $this->csv($nama.'.csv', $headers, $rows);
        }

        return XlsxExporter::download($nama.'.xlsx', $headers, $rows);
    }

    private function filter(Request $r): array
    {
        $r->validate([
            'awal' => 'nullable|date',
            'akhir' => 'nullable|date',
            'department_id' => 'nullable|integer|exists:departments,id',
        ], [
            'awal.date' => 'Format tanggal awal tidak valid.',
            'akhir.date' => 'Format tanggal akhir tidak valid.',
            'department_id.exists' => 'Departemen tidak ditemukan.',
        ]);

        $awal = $r->filled('awal')
            ? Carbon::parse($r->input('awal'))->toDateString()
            : now()->startOfMonth()->toDateString();
        $akhir = $r->filled('akhir')
            ? Carbon::parse($r->input('akhir'))->toDateString()
            : now()->endOfMonth()->toDateString();
        if (Carbon::parse($akhir)->lt(Carbon::parse($awal))) {
            throw ValidationException::withMessages(['akhir' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
        }
        $departmentId = $r->filled('department_id') ? $r->integer('department_id') : null;

        return [$awal, $akhir, $departmentId];
    }

    private function queryAbsensi(string $awal, string $akhir, ?int $departmentId)
    {
        return Attendance::with(['employee.user', 'employee.department'])
            ->whereDate('tanggal', '>=', $awal)
            ->whereDate('tanggal', '<=', $akhir)
            ->when($departmentId, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $departmentId)))
            ->orderBy('tanggal')->orderBy('id');
    }

    private function queryCuti(string $awal, string $akhir, ?int $departmentId)
    {
        return LeaveRequest::with(['employee.user', 'employee.department', 'leaveType'])
            ->whereDate('mulai', '<=', $akhir)
            ->whereDate('selesai', '>=', $awal)
            ->when($departmentId, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $departmentId)))
            ->orderBy('mulai')->orderBy('id');
    }

    private function csv(string $namaFile, array $headers, array $rows)
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, $headers);
            foreach ($rows as $row) {
                fputcsv($f, array_map(fn ($nilai) => $this->amanCsv($nilai), $row));
            }
            fclose($f);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function amanCsv(mixed $nilai): mixed
    {
        if (! is_string($nilai)) {
            return $nilai;
        }
        $trim = ltrim($nilai);
        if ($trim !== '' && in_array($trim[0], ['=', '+', '-', '@'], true)) {
            return "'".$nilai;
        }

        return $nilai;
    }
}
