<?php
namespace Database\Seeders;

use App\Models\{Divisi, JenisCuti, PengajuanCuti, PersetujuanCuti, SaldoCuti, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tek = Divisi::create(['nama' => 'Teknologi', 'min_hadir' => 2]);
        $keu = Divisi::create(['nama' => 'Keuangan', 'min_hadir' => 2]);
        JenisCuti::create(['nama' => 'Cuti Tahunan', 'kuota' => 12, 'tahunan' => true]);
        JenisCuti::create(['nama' => 'Cuti Sakit', 'kuota' => 14, 'wajib_lampiran' => true]);
        JenisCuti::create(['nama' => 'Cuti Melahirkan', 'kuota' => 90]);
        JenisCuti::create(['nama' => 'Cuti Besar', 'kuota' => 60]);
        $y = now()->year;
        foreach (["$y-12-24" => 'Cuti bersama Natal', "$y-12-25" => 'Hari Raya Natal', ($y + 1) . '-01-01' => 'Tahun Baru'] as $t => $k)
            DB::table('hari_liburs')->insert(['tanggal' => $t, 'keterangan' => $k]);

        $mk = fn ($n, $u, $role, $div, $nik, $masuk) => User::create(['name' => $n, 'username' => $u, 'password' => $u . '123', 'role' => $role,
            'divisi_id' => $div?->id, 'nik' => $nik, 'tanggal_masuk' => $masuk]);
        $mk('Sinta Maharani', 'hrd', 'hrd', null, '1001', '2019-03-01');
        $budi = $mk('Budi Santoso', 'budi', 'atasan', $tek, '2001', '2018-06-10');
        $mk('Wulan Pratiwi', 'wulan', 'atasan', $keu, '2002', '2018-09-01');
        $andi = $mk('Andi Pratama', 'andi', 'karyawan', $tek, 'KRY-001', '2024-01-01');
        $dewi = $mk('Dewi Lestari', 'dewi', 'karyawan', $tek, '3002', '2022-01-03');
        $rian = $mk('Rian Hidayat', 'rian', 'karyawan', $tek, '3003', '2023-05-20');
        $mk('Tika Anggraini', 'tika', 'karyawan', $keu, '3004', '2020-08-17');
        SaldoCuti::inisialisasi($y); SaldoCuti::inisialisasi($y + 1);

        $t = JenisCuti::where('tahunan', true)->first();
        $buat = function ($u, $mulai, $status, $log) use ($t) {
            $a = $mulai->toDateString(); $b = $mulai->copy()->addDays(2)->toDateString(); $h = PengajuanCuti::hitungHari($a, $b);
            $p = PengajuanCuti::create(['user_id' => $u->id, 'jenis_cuti_id' => $t->id, 'mulai' => $a, 'selesai' => $b, 'jumlah_hari' => $h,
                'alasan' => 'Keperluan keluarga', 'status' => $status]);
            foreach ($log as [$lv, $uid]) PersetujuanCuti::create(['pengajuan_cuti_id' => $p->id, 'user_id' => $uid, 'level' => $lv, 'keputusan' => 'DISETUJUI']);
            $s = SaldoCuti::where(['user_id' => $u->id, 'jenis_cuti_id' => $t->id, 'tahun' => $mulai->year])->first();
            $status === 'DISETUJUI' ? $s->increment('terpakai', $h) : $s->increment('dalam_proses', $h);
        };
        $buat($andi, now()->next('Monday')->addWeek(), 'DIAJUKAN', []);
        $buat($dewi, now()->next('Monday')->addWeeks(2), 'DISETUJUI_ATASAN', [[1, $budi->id]]);
        $buat($rian, now()->next('Monday')->addWeeks(3), 'DISETUJUI', [[1, $budi->id], [2, 1]]);
    }
}
