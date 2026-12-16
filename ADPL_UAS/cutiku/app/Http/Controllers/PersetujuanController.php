<?php
namespace App\Http\Controllers;

use App\Models\{PengajuanCuti, PersetujuanCuti, SaldoCuti, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};

class PersetujuanController extends Controller
{
    public function daftar() { return view('persetujuan', ['data' => PengajuanCuti::menunggu(Auth::user())->get()]); }

    // FR-03: keputusan dua tingkat, saldo diperbarui atomik, jejak audit dicatat
    public function proses(Request $r, $id)
    {
        $u = Auth::user();
        $r->validate(['keputusan' => 'required|in:setuju,tolak', 'catatan' => 'required_if:keputusan,tolak|nullable|string|max:500'],
            ['catatan.required_if' => 'Catatan penolakan wajib diisi.']);
        DB::transaction(function () use ($r, $u, $id) {
            $p = PengajuanCuti::menunggu($u)->lockForUpdate()->findOrFail($id); // 404 bila bukan haknya (BR-05)
            $level = $u->role === User::ROLE_HRD ? 2 : 1;
            $j = $p->jenis;
            $saldo = SaldoCuti::where(['user_id' => $p->user_id, 'jenis_cuti_id' => $j->id, 'tahun' => $p->mulai->year])->first();
            PersetujuanCuti::create(['pengajuan_cuti_id' => $p->id, 'user_id' => $u->id, 'level' => $level,
                'keputusan' => $r->keputusan === 'setuju' ? 'DISETUJUI' : 'DITOLAK', 'catatan' => $r->catatan]);
            if ($r->keputusan === 'tolak') {
                $p->update(['status' => 'DITOLAK']);
                if ($j->memotong_saldo && $saldo) $saldo->decrement('dalam_proses', $p->jumlah_hari); // BR-06
                $p->user->notif("Pengajuan #{$p->id} ditolak {$u->name}. {$r->catatan}");
            } elseif ($level === 1) {
                $p->update(['status' => 'DISETUJUI_ATASAN']);
                foreach (User::where('role', User::ROLE_HRD)->get() as $h) $h->notif("Pengajuan #{$p->id} dari {$p->user->name} menunggu persetujuan final.");
                $p->user->notif("Pengajuan #{$p->id} disetujui atasan, diteruskan ke HRD.");
            } else {
                $p->update(['status' => 'DISETUJUI']);
                if ($j->memotong_saldo && $saldo) { $saldo->increment('terpakai', $p->jumlah_hari); $saldo->decrement('dalam_proses', $p->jumlah_hari); }
                $p->user->notif("Pengajuan #{$p->id} disetujui final oleh HRD.");
            }
        });
        return back()->with('ok', 'Keputusan tersimpan.');
    }

    // UC-08 / FR-08
    public function kalender(Request $r)
    {
        $bulan = preg_match('/^\d{4}-\d{2}$/', $r->bulan ?? '') ? $r->bulan : now()->format('Y-m');
        $awal = \Carbon\Carbon::parse($bulan . '-01');
        $div = Auth::user()->divisi;
        $peta = [];
        for ($d = 1; $d <= $awal->daysInMonth; $d++) {
            $t = $awal->copy()->day($d)->toDateString();
            $peta[$d] = $div->cutiNama($t, $t, 0)->all();
        }
        $libur = \DB::table('hari_liburs')->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
            ->pluck('tanggal')->map(fn ($x) => (int) substr($x, 8, 2))->all();
        return view('kalender', compact('awal', 'peta', 'libur', 'div'));
    }
}
