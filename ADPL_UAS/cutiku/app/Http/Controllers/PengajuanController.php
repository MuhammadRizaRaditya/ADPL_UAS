<?php
namespace App\Http\Controllers;

use App\Models\{JenisCuti, PengajuanCuti, SaldoCuti, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};

class PengajuanController extends Controller
{
    public function form()
    {
        $saldo = Auth::user()->saldoTahun(now()->year)->keyBy('jenis_cuti_id');
        return view('ajukan', ['jenis' => JenisCuti::where('aktif', true)->get(), 'saldo' => $saldo]);
    }

    // FR-02: validasi tanggal, hari kerja, lampiran, saldo; simpan berstatus Diajukan
    public function ajukan(Request $r)
    {
        $r->validate([
            'jenis_cuti_id' => 'required|exists:jenis_cutis,id',
            'mulai' => 'required|date|after_or_equal:today',
            'selesai' => 'required|date|after_or_equal:mulai',
            'alasan' => 'required|string|max:500',
            'lampiran' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ], [
            'mulai.after_or_equal' => 'Tanggal mulai tidak boleh sudah lewat.',
            'selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'alasan.required' => 'Alasan wajib diisi.', 'lampiran.mimes' => 'Lampiran harus PDF/JPG/PNG.', 'lampiran.max' => 'Lampiran maksimal 2 MB.',
        ]);
        $u = Auth::user(); $j = JenisCuti::findOrFail($r->jenis_cuti_id);
        $err = fn ($m) => back()->withInput()->withErrors(['umum' => $m]);

        if (PengajuanCuti::tumpang($u->id, $r->mulai, $r->selesai)) return $err('Tanggal bertumpang tindih dengan pengajuan aktif Anda.');
        $hari = PengajuanCuti::hitungHari($r->mulai, $r->selesai);
        if ($hari < 1) return $err('Rentang tanggal tidak mengandung hari kerja.');
        if ($j->tahunan && $u->tanggal_masuk && $u->tanggal_masuk->copy()->addYear()->gt($r->mulai))
            return $err('Cuti tahunan baru berlaku setelah 12 bulan masa kerja.');
        if ($j->wajib_lampiran && !$r->hasFile('lampiran')) return $err('Jenis cuti ini wajib melampirkan surat/bukti.');

        $saldo = SaldoCuti::where(['user_id' => $u->id, 'jenis_cuti_id' => $j->id, 'tahun' => (int) substr($r->mulai, 0, 4)])->first();
        if ($j->memotong_saldo) {
            if (!$saldo) return $err('Saldo belum tersedia, hubungi HRD.');
            if ($saldo->sisa() < $hari) return $err("Saldo tidak mencukupi. Sisa {$saldo->sisa()} hari, dibutuhkan $hari hari.");
        }
        $peringatan = $u->divisi && $u->divisi->hadir($r->mulai, $r->selesai, $u->id) < $u->divisi->min_hadir
            ? 'Peringatan: personel hadir divisi pada rentang ini di bawah minimum. Pengajuan tetap terkirim.' : null;

        $p = DB::transaction(function () use ($r, $u, $j, $hari, $saldo) {
            $p = PengajuanCuti::create([
                'user_id' => $u->id, 'jenis_cuti_id' => $j->id, 'mulai' => $r->mulai, 'selesai' => $r->selesai, 'jumlah_hari' => $hari,
                'alasan' => $r->alasan, 'status' => 'DIAJUKAN',
                'lampiran_path' => $r->hasFile('lampiran') ? $r->file('lampiran')->store('lampiran') : null,
            ]);
            if ($j->memotong_saldo) $saldo->increment('dalam_proses', $hari);
            $tujuan = $u->role === User::ROLE_ATASAN
                ? User::where('role', User::ROLE_HRD)->get()
                : User::where('role', User::ROLE_ATASAN)->where('divisi_id', $u->divisi_id)->get();
            foreach ($tujuan as $t) $t->notif("Pengajuan baru dari {$u->name} ($hari hari).");
            return $p;
        });
        return redirect('/riwayat')->with('ok', "Pengajuan #{$p->id} terkirim dengan status Diajukan.")->with('warn', $peringatan);
    }

    // UC-06 / FR-07
    public function riwayat()
    {
        return view('riwayat', ['data' => Auth::user()->pengajuan()->with(['jenis', 'persetujuan'])->latest('id')->get()]);
    }
}
