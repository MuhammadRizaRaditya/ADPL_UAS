<?php
namespace App\Http\Controllers;

use App\Models\{Divisi, PengajuanCuti};
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    // FR-04: rekap berdasarkan periode, divisi, status; ekspor Excel (CSV) / cetak PDF
    public function index(Request $r)
    {
        $divisi = Divisi::all(); $data = null;
        if ($r->filled('awal')) {
            $r->validate(['awal' => 'required|date', 'akhir' => 'required|date|after_or_equal:awal'],
                ['akhir.after_or_equal' => 'Periode tidak valid: tanggal awal tidak boleh melebihi tanggal akhir.']);
            $data = PengajuanCuti::with(['user.divisi', 'jenis'])->where('mulai', '<=', $r->akhir)->where('selesai', '>=', $r->awal)
                ->when($r->divisi, fn ($q) => $q->whereHas('user', fn ($x) => $x->where('divisi_id', $r->divisi)))
                ->when($r->status, fn ($q) => $q->where('status', $r->status))->orderBy('mulai')->get();
            if ($r->ekspor === 'csv') return $this->csv($data);
        }
        return view('laporan', compact('divisi', 'data'));
    }

    private function csv($data)
    {
        return response()->streamDownload(function () use ($data) {
            $f = fopen('php://output', 'w'); fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, ['Karyawan', 'Divisi', 'Jenis', 'Mulai', 'Selesai', 'Hari', 'Status']);
            foreach ($data as $p) fputcsv($f, [$p->user->name, $p->user->divisi->nama ?? '-', $p->jenis->nama, $p->mulai->toDateString(), $p->selesai->toDateString(), $p->jumlah_hari, $p->label]);
            fclose($f);
        }, 'laporan-cuti.csv', ['Content-Type' => 'text/csv']);
    }
}
