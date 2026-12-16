<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-16 10:00:00');
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function jenis(string $nama): LeaveType
    {
        return LeaveType::where('nama', $nama)->firstOrFail();
    }

    private function saldo(string $username, string $jenis = 'Tahunan'): LeaveBalance
    {
        return LeaveBalance::where('employee_id', $this->user($username)->employee->id)
            ->where('leave_type_id', $this->jenis($jenis)->id)
            ->where('tahun', 2026)
            ->firstOrFail();
    }

    private function buatCuti(Employee $employee, LeaveType $jenis, string $mulai, string $selesai, string $status, array $extra = []): LeaveRequest
    {
        return LeaveRequest::create(array_merge([
            'employee_id' => $employee->id,
            'leave_type_id' => $jenis->id,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'jumlah_hari' => LeaveRequest::hitungHariKerja($mulai, $selesai),
            'alasan' => 'Alasan uji',
            'status' => $status,
        ], $extra));
    }

    private function buatAbsensi(string $username, string $tanggal, string $status, array $override = []): Attendance
    {
        return Attendance::create(array_merge([
            'employee_id' => $this->user($username)->employee->id,
            'tanggal' => $tanggal,
            'jam_masuk' => '08:00:00',
            'jam_keluar' => '17:00:00',
            'status' => $status,
        ], $override));
    }

    private function seedLaporanData(): void
    {
        $jenisTahunan = $this->jenis('Tahunan');
        $jenisIzin = $this->jenis('Izin');

        $this->buatAbsensi('andi', '2026-12-10', Attendance::STATUS_HADIR);
        $this->buatAbsensi('dewi', '2026-12-11', Attendance::STATUS_TELAT, ['jam_masuk' => '09:10:00']);
        $this->buatAbsensi('tika', '2026-12-14', Attendance::STATUS_IZIN, ['jam_masuk' => null, 'jam_keluar' => null]);
        $this->buatAbsensi('eko', '2026-11-20', Attendance::STATUS_HADIR);

        $this->buatCuti($this->user('andi')->employee, $jenisTahunan, '2026-12-10', '2026-12-11', LeaveRequest::STATUS_APPROVED, ['alasan' => 'Cuti Andi Des']);
        $this->buatCuti($this->user('tika')->employee, $jenisIzin, '2026-12-14', '2026-12-14', LeaveRequest::STATUS_PENDING_HRD, ['alasan' => 'Cuti Tika Des']);
        $this->buatCuti($this->user('eko')->employee, $jenisTahunan, '2026-11-20', '2026-11-20', LeaveRequest::STATUS_REJECTED, ['alasan' => 'Cuti Eko Nov']);
    }

    public function test_dashboard_karyawan_menampilkan_saldo_absen_dan_lima_pengajuan_terakhir_miliknya(): void
    {
        $andi = $this->user('andi');
        $dewi = $this->user('dewi');
        $jenis = $this->jenis('Tahunan');
        $this->saldo('andi')->update(['terpakai' => 3]); // sisa 9

        $this->buatAbsensi('andi', '2026-12-16', Attendance::STATUS_TELAT, ['jam_masuk' => '09:15:00', 'jam_keluar' => null]);
        $this->buatAbsensi('dewi', '2026-12-16', Attendance::STATUS_HADIR, ['keterangan' => 'Hadir Dewi']);

        for ($i = 1; $i <= 6; $i++) {
            $this->buatCuti($andi->employee, $jenis, '2026-10-0'.$i, '2026-10-0'.$i, LeaveRequest::STATUS_APPROVED, [
                'alasan' => 'Pengajuan Andi ke-'.$i,
            ]);
        }
        $this->buatCuti($dewi->employee, $jenis, '2026-10-10', '2026-10-10', LeaveRequest::STATUS_APPROVED, [
            'alasan' => 'Pengajuan Dewi Lain',
        ]);

        $res = $this->actingAs($andi)->get('/dashboard');
        $res->assertOk()
            ->assertSee('Sisa cuti tahunan')
            ->assertSee('9 hari')
            ->assertSee('TELAT')
            ->assertSee('09:15')
            ->assertSee('Pengajuan Andi ke-6')
            ->assertDontSee('Pengajuan Andi ke-1')
            ->assertDontSee('Pengajuan Dewi Lain')
            ->assertDontSee('Hadir Dewi');

        $res->assertViewHas('saldo', fn ($c) => $c->firstWhere('leave_type_id', $jenis->id)->sisa() === 9);
        $res->assertViewHas('absen', fn ($a) => $a->status === Attendance::STATUS_TELAT && $a->jam_masuk === '09:15:00');
        $res->assertViewHas('pengajuan', fn ($c) => $c->count() === 5 && $c->first()->alasan === 'Pengajuan Andi ke-6');

        // Manipulasi query string tidak mengubah data yang ditampilkan
        $this->actingAs($andi)->get('/dashboard?employee_id='.$dewi->employee->id)
            ->assertOk()->assertDontSee('Pengajuan Dewi Lain');
    }

    public function test_dashboard_atasan_hanya_menghitung_bawahan_langsung(): void
    {
        $budi = $this->user('budi');
        $andi = $this->user('andi');
        $dewi = $this->user('dewi');
        $rian = $this->user('rian');
        $tika = $this->user('tika');
        $jenis = $this->jenis('Tahunan');

        $this->buatCuti($andi->employee, $jenis, '2026-12-21', '2026-12-22', LeaveRequest::STATUS_PENDING_ATASAN, ['alasan' => 'Pending Andi']);
        $this->buatCuti($dewi->employee, $jenis, '2026-12-21', '2026-12-22', LeaveRequest::STATUS_PENDING_ATASAN, ['alasan' => 'Pending Dewi']);
        $this->buatCuti($rian->employee, $jenis, '2026-12-21', '2026-12-22', LeaveRequest::STATUS_PENDING_HRD, ['alasan' => 'Pending HRD Rian']);
        $this->buatCuti($tika->employee, $jenis, '2026-12-21', '2026-12-22', LeaveRequest::STATUS_PENDING_ATASAN, ['alasan' => 'Pending Tika Tim Lain']);

        $this->buatAbsensi('andi', '2026-12-16', Attendance::STATUS_HADIR);
        $this->buatAbsensi('dewi', '2026-12-16', Attendance::STATUS_TELAT, ['jam_masuk' => '09:30:00']);
        $this->buatAbsensi('tika', '2026-12-16', Attendance::STATUS_HADIR, ['keterangan' => 'Hadir Tika Tim Lain']);

        $this->buatCuti($andi->employee, $jenis, '2026-12-15', '2026-12-17', LeaveRequest::STATUS_APPROVED, ['alasan' => 'Cuti Andi Hari Ini']);
        $this->buatCuti($dewi->employee, $jenis, '2026-12-16', '2026-12-16', LeaveRequest::STATUS_APPROVED, ['alasan' => 'Cuti Dewi Hari Ini']);
        $this->buatCuti($tika->employee, $jenis, '2026-12-16', '2026-12-16', LeaveRequest::STATUS_APPROVED, ['alasan' => 'Cuti Tika Tim Lain']);

        $res = $this->actingAs($budi)->get('/dashboard');
        $res->assertOk()
            ->assertSee('Menunggu keputusan Anda')
            ->assertSee('Andi Pratama')
            ->assertSee('Dewi Lestari')
            ->assertDontSee('Tika Anggraini');
        $res->assertViewHas('menunggu', 2);
        $res->assertViewHas('bawahan', fn ($c) => $c->count() === 3);
        $res->assertViewHas('kehadiran', function ($k) use ($andi, $dewi, $tika) {
            return $k->count() === 2 && $k->has($andi->employee->id) && $k->has($dewi->employee->id)
                && ! $k->has($tika->employee->id);
        });
        $res->assertViewHas('cutiHariIni', function ($c) use ($andi, $dewi) {
            return $c->count() === 2
                && $c->pluck('employee_id')->sort()->values()->all() === collect([$andi->employee->id, $dewi->employee->id])->sort()->values()->all();
        });
    }

    public function test_dashboard_hrd_menampilkan_agregat_global_dan_saldo_menipis(): void
    {
        $hrd = $this->user('hrd');
        $andi = $this->user('andi');
        $dewi = $this->user('dewi');
        $tika = $this->user('tika');
        $rian = $this->user('rian');
        $eko = $this->user('eko');
        $jenis = $this->jenis('Tahunan');

        $eko->employee->update(['aktif' => false]); // total karyawan aktif = 8
        $this->saldo('andi')->update(['terpakai' => 11]);   // sisa 1 -> menipis
        $this->saldo('tika', 'Izin')->update(['terpakai' => 3]); // sisa 0 -> menipis
        $this->saldo('eko')->update(['terpakai' => 11]);   // nonaktif -> tidak dihitung

        $this->buatAbsensi('andi', '2026-12-16', Attendance::STATUS_HADIR);
        $this->buatAbsensi('dewi', '2026-12-16', Attendance::STATUS_TELAT);
        $this->buatAbsensi('tika', '2026-12-16', Attendance::STATUS_IZIN);
        $this->buatAbsensi('rian', '2026-12-16', Attendance::STATUS_SAKIT);
        $this->buatAbsensi('budi', '2026-12-15', Attendance::STATUS_HADIR);

        $this->buatCuti($andi->employee, $jenis, '2026-12-21', '2026-12-22', LeaveRequest::STATUS_PENDING_HRD);
        $this->buatCuti($dewi->employee, $jenis, '2026-12-21', '2026-12-22', LeaveRequest::STATUS_PENDING_HRD);
        $this->buatCuti($tika->employee, $jenis, '2026-12-21', '2026-12-22', LeaveRequest::STATUS_PENDING_ATASAN);
        $this->buatCuti($rian->employee, $jenis, '2026-12-21', '2026-12-22', LeaveRequest::STATUS_APPROVED);

        $res = $this->actingAs($hrd)->get('/dashboard');
        $res->assertOk()
            ->assertSee('Karyawan aktif')
            ->assertDontSee('Sisa cuti tahunan');
        $res->assertViewHas('totalAktif', 8);
        $res->assertViewHas('hadir', 1);
        $res->assertViewHas('telat', 1);
        $res->assertViewHas('izin', 1);
        $res->assertViewHas('menungguFinal', 2);
        $res->assertViewHas('saldoMenipis', function ($c) use ($andi, $tika) {
            return $c->count() === 2
                && $c->pluck('employee_id')->sort()->values()->all() === collect([$andi->employee->id, $tika->employee->id])->sort()->values()->all()
                && $c->every(fn ($s) => $s->sisa() <= 2);
        });
    }

    public function test_laporan_hrd_filter_periode_departemen_dan_ringkasan(): void
    {
        $this->seedLaporanData();
        $hrd = $this->user('hrd');
        $keuangan = Department::where('nama', 'Keuangan')->firstOrFail();

        $res = $this->actingAs($hrd)->get('/laporan?awal=2026-12-01&akhir=2026-12-31');
        $res->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('Tika Anggraini')
            ->assertDontSee('Eko Saputra');
        $res->assertViewHas('absensi', fn ($p) => $p->total() === 3);
        $res->assertViewHas('cuti', fn ($p) => $p->total() === 2);
        $res->assertViewHas('ringkasanAbsensi', fn ($c) => (int) $c->get('HADIR') === 1
            && (int) $c->get('TELAT') === 1 && (int) $c->get('IZIN') === 1);
        $res->assertViewHas('ringkasanCuti', fn ($c) => (int) $c->get('APPROVED')->jumlah === 1
            && (int) $c->get('PENDING_HRD')->jumlah === 1 && (int) $c->sum('total_hari') === 3);

        $dept = $this->actingAs($hrd)->get('/laporan?awal=2026-12-01&akhir=2026-12-31&department_id='.$keuangan->id);
        $dept->assertOk()
            ->assertSee('Tika Anggraini')
            ->assertDontSee('Andi Pratama')
            ->assertDontSee('Dewi Lestari');
        $dept->assertViewHas('absensi', fn ($p) => $p->total() === 1);
        $dept->assertViewHas('cuti', fn ($p) => $p->total() === 1);
        $dept->assertViewHas('ringkasanAbsensi', fn ($c) => (int) $c->get('IZIN') === 1 && ! $c->has('HADIR'));
        $dept->assertViewHas('ringkasanCuti', fn ($c) => (int) $c->get('PENDING_HRD')->jumlah === 1 && (int) $c->sum('total_hari') === 1);

        $nov = $this->actingAs($hrd)->get('/laporan?awal=2026-11-01&akhir=2026-11-30');
        $nov->assertOk()
            ->assertSee('Eko Saputra')
            ->assertDontSee('Andi Pratama');
        $nov->assertViewHas('absensi', fn ($p) => $p->total() === 1);
        $nov->assertViewHas('cuti', fn ($p) => $p->total() === 1);

        $this->actingAs($hrd)->get('/laporan?awal=2026-12-31&akhir=2026-12-01')
            ->assertSessionHasErrors('akhir');
    }

    public function test_ekspor_laporan_absensi_csv_dan_excel(): void
    {
        $this->seedLaporanData();
        $hrd = $this->user('hrd');
        $keuangan = Department::where('nama', 'Keuangan')->firstOrFail();
        $query = 'awal=2026-12-01&akhir=2026-12-31&department_id='.$keuangan->id;

        $csv = $this->actingAs($hrd)->get('/laporan/absensi/export?format=csv&'.$query);
        $csv->assertOk();
        $csv->assertDownload('rekap-absensi-2026-12-01_2026-12-31.csv');
        $csv->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Karyawan,NIP,Departemen', $content);
        $this->assertStringContainsString('Tika Anggraini', $content);
        $this->assertStringContainsString('IZIN', $content);
        $this->assertStringNotContainsString('Andi Pratama', $content);

        $xlsx = $this->actingAs($hrd)->get('/laporan/absensi/export?format=excel&'.$query);
        $xlsx->assertOk();
        $xlsx->assertDownload('rekap-absensi-2026-12-01_2026-12-31.xlsx');
        $xlsx->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $sheet = $this->bacaSheetXlsx($xlsx->streamedContent());
        $this->assertStringContainsString('Tika Anggraini', $sheet);
        $this->assertStringContainsString('IZIN', $sheet);
        $this->assertStringNotContainsString('Andi Pratama', $sheet);
    }

    public function test_ekspor_laporan_cuti_csv_dan_excel(): void
    {
        $this->seedLaporanData();
        $hrd = $this->user('hrd');
        $query = 'awal=2026-12-01&akhir=2026-12-31';

        $csv = $this->actingAs($hrd)->get('/laporan/cuti/export?format=csv&'.$query);
        $csv->assertOk();
        $csv->assertDownload('rekap-cuti-2026-12-01_2026-12-31.csv');
        $csv->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Karyawan,NIP,Departemen', $content);
        $this->assertStringContainsString('Jenis Cuti', $content);
        $this->assertStringContainsString('Hari Kerja', $content);
        $this->assertStringContainsString('Andi Pratama', $content);
        $this->assertStringContainsString('APPROVED', $content);
        $this->assertStringContainsString('Tika Anggraini', $content);
        $this->assertStringContainsString('PENDING_HRD', $content);
        $this->assertStringNotContainsString('Eko Saputra', $content);

        $xlsx = $this->actingAs($hrd)->get('/laporan/cuti/export?format=xlsx&'.$query);
        $xlsx->assertOk();
        $xlsx->assertDownload('rekap-cuti-2026-12-01_2026-12-31.xlsx');
        $xlsx->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $sheet = $this->bacaSheetXlsx($xlsx->streamedContent());
        $this->assertStringContainsString('Andi Pratama', $sheet);
        $this->assertStringContainsString('APPROVED', $sheet);
        $this->assertStringContainsString('Tika Anggraini', $sheet);
        $this->assertStringNotContainsString('Eko Saputra', $sheet);
    }

    public function test_ekspor_csv_menetralkan_formula_injection(): void
    {
        $this->seedLaporanData();
        $jenis = $this->jenis('Tahunan');
        foreach ([
            'andi' => '=1+1',
            'dewi' => '+cmd',
            'tika' => '-cmd',
            'eko' => '@cmd',
        ] as $username => $alasan) {
            $this->buatCuti($this->user($username)->employee, $jenis, '2026-12-15', '2026-12-15', LeaveRequest::STATUS_APPROVED, [
                'alasan' => $alasan,
            ]);
        }

        $res = $this->actingAs($this->user('hrd'))
            ->get('/laporan/cuti/export?format=csv&awal=2026-12-01&akhir=2026-12-31');
        $res->assertOk();
        $content = $res->streamedContent();

        $this->assertStringContainsString("'=1+1", $content);
        $this->assertStringContainsString("'+cmd", $content);
        $this->assertStringContainsString("'-cmd", $content);
        $this->assertStringContainsString("'@cmd", $content);
        $this->assertStringContainsString('Cuti Andi Des', $content);
        $this->assertStringNotContainsString("\n=1+1", $content);
    }

    private function bacaSheetXlsx(string $binary): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cutiku-test-xlsx-');
        file_put_contents($tmp, $binary);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmp) === true, 'File XLSX tidak dapat dibuka sebagai arsip ZIP.');
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($sheet);
        $this->assertNotFalse(simplexml_load_string($sheet), 'Sheet XML tidak valid.');

        return $sheet;
    }

    public function test_hanya_hrd_yang_bisa_mengakses_laporan_dan_ekspor(): void
    {
        $this->call('GET', '/laporan/absensi/export?format=csv')->assertRedirect('/login');
        $this->call('GET', '/laporan/cuti/export?format=excel')->assertRedirect('/login');

        foreach (['andi', 'budi'] as $username) {
            $user = $this->user($username);
            $this->actingAs($user)->get('/laporan')->assertForbidden();
            $this->actingAs($user)->get('/laporan/absensi/export?format=csv')->assertForbidden();
            $this->actingAs($user)->get('/laporan/cuti/export?format=excel')->assertForbidden();
        }

        $this->actingAs($this->user('hrd'))->get('/laporan')->assertOk();
    }

    public function test_query_dashboard_dan_laporan_tidak_n_plus_one(): void
    {
        $this->seedLaporanData();
        $jenis = $this->jenis('Tahunan');
        foreach (['andi', 'dewi', 'rian'] as $username) {
            $employee = $this->user($username)->employee;
            $this->buatAbsensi($username, '2026-12-16', Attendance::STATUS_HADIR);
            $this->buatCuti($employee, $jenis, '2026-12-28', '2026-12-29', LeaveRequest::STATUS_PENDING_ATASAN);
        }

        DB::enableQueryLog();
        $this->actingAs($this->user('budi'))->get('/dashboard')->assertOk();
        $this->assertLessThanOrEqual(25, count(DB::getQueryLog()));
        DB::flushQueryLog();

        $this->actingAs($this->user('hrd'))->get('/dashboard')->assertOk();
        $this->assertLessThanOrEqual(25, count(DB::getQueryLog()));
        DB::flushQueryLog();

        $this->actingAs($this->user('hrd'))->get('/laporan?awal=2026-12-01&akhir=2026-12-31')->assertOk();
        $this->assertLessThanOrEqual(25, count(DB::getQueryLog()));
        DB::disableQueryLog();
    }
}
