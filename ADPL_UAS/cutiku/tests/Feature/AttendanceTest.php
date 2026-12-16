<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function buatAbsensi(string $username, string $tanggal, array $override = []): Attendance
    {
        return Attendance::create(array_merge([
            'employee_id' => $this->user($username)->employee->id,
            'tanggal' => $tanggal,
            'jam_masuk' => '08:00:00',
            'jam_keluar' => '17:00:00',
            'status' => Attendance::STATUS_HADIR,
            'keterangan' => null,
        ], $override));
    }

    public static function peranProvider(): array
    {
        return [
            'karyawan' => ['andi'],
            'atasan' => ['budi'],
            'hrd' => ['hrd'],
        ];
    }

    #[DataProvider('peranProvider')]
    public function test_check_in_dan_check_out_berhasil_untuk_semua_peran(string $username): void
    {
        $this->travelTo('2026-12-16 08:30:00');
        $user = $this->user($username);

        $this->actingAs($user)->post('/absensi/check-in')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $attendance = Attendance::where('employee_id', $user->employee->id)->firstOrFail();
        $this->assertSame('2026-12-16', $attendance->tanggal->toDateString());
        $this->assertSame('08:30:00', $attendance->jam_masuk);
        $this->assertNull($attendance->jam_keluar);
        $this->assertSame(Attendance::STATUS_HADIR, $attendance->status);
        $this->assertSame($user->id, $attendance->dicatat_oleh);

        $this->travelTo('2026-12-16 17:00:00');
        $this->actingAs($user)->post('/absensi/check-out')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('17:00:00', $attendance->fresh()->jam_keluar);
    }

    public function test_status_telat_mengikuti_jam_batas_default_09_00(): void
    {
        $this->travelTo('2026-12-16 09:00:00');
        $this->actingAs($this->user('andi'))->post('/absensi/check-in');

        $andi = Attendance::where('employee_id', $this->user('andi')->employee->id)->firstOrFail();
        $this->assertSame(Attendance::STATUS_HADIR, $andi->status);

        $this->travelTo('2026-12-16 09:00:01');
        $this->actingAs($this->user('budi'))->post('/absensi/check-in');

        $budi = Attendance::where('employee_id', $this->user('budi')->employee->id)->firstOrFail();
        $this->assertSame(Attendance::STATUS_TELAT, $budi->status);
    }

    public function test_status_telat_mengikuti_konfigurasi_jam_batas(): void
    {
        config(['cutiku.jam_batas_masuk' => '08:00']);

        $this->travelTo('2026-12-16 08:00:00');
        $this->actingAs($this->user('hrd'))->post('/absensi/check-in');
        $this->assertSame(Attendance::STATUS_HADIR,
            Attendance::where('employee_id', $this->user('hrd')->employee->id)->firstOrFail()->status);

        $this->travelTo('2026-12-16 08:01:00');
        $this->actingAs($this->user('andi'))->post('/absensi/check-in');
        $this->assertSame(Attendance::STATUS_TELAT,
            Attendance::where('employee_id', $this->user('andi')->employee->id)->firstOrFail()->status);
    }

    public function test_check_in_ditolak_pada_akhir_pekan_dan_hari_libur(): void
    {
        $this->travelTo('2026-12-19 08:00:00'); // Sabtu
        $this->actingAs($this->user('andi'))->post('/absensi/check-in')->assertSessionHasErrors('umum');
        $this->assertSame(0, Attendance::count());

        DB::table('hari_liburs')->insert(['tanggal' => '2026-12-17', 'keterangan' => 'Libur uji']);
        $this->travelTo('2026-12-17 08:00:00'); // Kamis, libur
        $this->actingAs($this->user('andi'))->post('/absensi/check-in')->assertSessionHasErrors('umum');
        $this->assertSame(0, Attendance::count());
    }

    public function test_check_in_ditolak_saat_cuti_approved_dan_cuti_pending_tidak_memblokir(): void
    {
        $this->travelTo('2026-12-16 08:00:00');
        $jenis = LeaveType::where('nama', 'Tahunan')->firstOrFail();

        LeaveRequest::create([
            'employee_id' => $this->user('andi')->employee->id,
            'leave_type_id' => $jenis->id,
            'mulai' => '2026-12-16', 'selesai' => '2026-12-16',
            'jumlah_hari' => 1, 'alasan' => 'Cuti approved', 'status' => LeaveRequest::STATUS_APPROVED,
        ]);
        $this->actingAs($this->user('andi'))->post('/absensi/check-in')->assertSessionHasErrors('umum');
        $this->assertSame(0, Attendance::where('employee_id', $this->user('andi')->employee->id)->count());

        $dewi = $this->user('dewi');
        LeaveRequest::create([
            'employee_id' => $dewi->employee->id,
            'leave_type_id' => $jenis->id,
            'mulai' => '2026-12-16', 'selesai' => '2026-12-16',
            'jumlah_hari' => 1, 'alasan' => 'Cuti pending', 'status' => LeaveRequest::STATUS_PENDING_ATASAN,
        ]);
        $this->actingAs($dewi)->post('/absensi/check-in')->assertSessionHasNoErrors();
        $this->assertSame(1, Attendance::where('employee_id', $dewi->employee->id)->count());
    }

    public function test_rekap_turunan_menghitung_cuti_alpa_konflik_dan_abaikan_libur_akhir_pekan_masa_depan(): void
    {
        $this->travelTo('2026-12-16 10:00:00');
        DB::table('hari_liburs')->insert(['tanggal' => '2026-12-15', 'keterangan' => 'Libur uji']);

        $andi = $this->user('andi');
        $jenis = LeaveType::where('nama', 'Tahunan')->firstOrFail();
        LeaveRequest::create([
            'employee_id' => $andi->employee->id,
            'leave_type_id' => $jenis->id,
            'mulai' => '2026-12-16', 'selesai' => '2026-12-16',
            'jumlah_hari' => 1, 'alasan' => 'Cuti', 'status' => LeaveRequest::STATUS_APPROVED,
        ]);
        $this->buatAbsensi('andi', '2026-12-16', ['status' => Attendance::STATUS_HADIR]); // konflik HADIR vs CUTI
        $karyawanBaru = Employee::factory()->create(['tanggal_masuk' => '2026-12-16', 'tanggal_keluar' => null]);

        $hrd = $this->user('hrd');
        $res = $this->actingAs($hrd)->get('/admin/absensi?bulan=2026-12');
        $res->assertOk()->assertSee('Rekap Kehadiran Bulanan')->assertViewHas('rekap', function ($rekap) use ($andi, $karyawanBaru) {
            $r = $rekap[$andi->employee->id];
            $baru = $rekap[$karyawanBaru->id];

            return $rekap[$andi->employee->id]['harian']['2026-12-16'] === 'CUTI'
                && $r['ringkasan']['CUTI'] === 1
                && $r['ringkasan']['KONFLIK'] === 1
                && $r['ringkasan']['HADIR'] === 0
                && $r['harian']['2026-12-14'] === 'ALPA' // Senin lampau tanpa catatan
                && $r['harian']['2026-12-15'] === null // hari libur
                && $r['harian']['2026-12-19'] === null // Sabtu
                && $r['harian']['2026-12-17'] === null // masa depan
                && $baru['harian']['2026-12-14'] === null // sebelum tanggal masuk
                && $baru['ringkasan']['ALPA'] === 0;
        });

        $this->actingAs($andi)->get('/absensi?bulan=2026-12')
            ->assertViewHas('rekap', fn ($r) => count($r) === 1 && isset($r[$andi->employee->id]));

        $budi = $this->user('budi');
        $this->actingAs($budi)->get('/absensi/tim?bulan=2026-12')
            ->assertViewHas('rekap', fn ($r) => count($r) === 3 && ! isset($r[$this->user('tika')->employee->id]));
    }

    public function test_check_in_ganda_ditolak(): void
    {
        $this->travelTo('2026-12-16 08:00:00');
        $andi = $this->user('andi');

        $this->actingAs($andi)->post('/absensi/check-in')->assertSessionHasNoErrors();
        $this->travelTo('2026-12-16 08:15:00');
        $this->actingAs($andi)->post('/absensi/check-in')->assertSessionHasErrors('umum');

        $records = Attendance::where('employee_id', $andi->employee->id)->get();
        $this->assertCount(1, $records);
        $this->assertSame('08:00:00', $records->first()->jam_masuk);
    }

    public function test_check_out_harus_setelah_check_in_dan_tidak_bisa_dua_kali(): void
    {
        $this->travelTo('2026-12-16 08:00:00');
        $andi = $this->user('andi');

        $this->actingAs($andi)->post('/absensi/check-out')->assertSessionHasErrors('umum');
        $this->assertSame(0, Attendance::count());

        $this->actingAs($andi)->post('/absensi/check-in')->assertSessionHasNoErrors();

        $this->travelTo('2026-12-16 07:59:00');
        $this->actingAs($andi)->post('/absensi/check-out')->assertSessionHasErrors('umum');

        $this->travelTo('2026-12-16 08:00:00');
        $this->actingAs($andi)->post('/absensi/check-out')->assertSessionHasErrors('umum');
        $this->assertNull(Attendance::first()->jam_keluar);

        $this->travelTo('2026-12-16 16:00:00');
        $this->actingAs($andi)->post('/absensi/check-out')->assertSessionHasNoErrors();
        $this->assertSame('16:00:00', Attendance::first()->jam_keluar);

        $this->travelTo('2026-12-16 16:30:00');
        $this->actingAs($andi)->post('/absensi/check-out')->assertSessionHasErrors('umum');
        $this->assertSame('16:00:00', Attendance::first()->jam_keluar);
    }

    public function test_pengguna_tanpa_data_karyawan_tidak_bisa_check_in(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_KARYAWAN]);
        $this->travelTo('2026-12-16 08:00:00');

        $this->actingAs($user)->post('/absensi/check-in')->assertSessionHasErrors('umum');
        $this->assertSame(0, Attendance::count());
    }

    public function test_riwayat_absensi_pribadi_dengan_filter_bulan(): void
    {
        $andi = $this->user('andi');
        $this->buatAbsensi('andi', '2026-11-10', ['keterangan' => 'Catatan November Andi']);
        $this->buatAbsensi('andi', '2026-12-03', ['keterangan' => 'Catatan Desember Andi']);
        $this->buatAbsensi('dewi', '2026-12-04', ['keterangan' => 'Catatan Desember Dewi']);

        $des = $this->actingAs($andi)->get('/absensi?bulan=2026-12');
        $des->assertOk()
            ->assertSee('Catatan Desember Andi')
            ->assertDontSee('Catatan November Andi')
            ->assertDontSee('Catatan Desember Dewi');
        $des->assertViewHas('riwayat', fn ($c) => $c->count() === 1);

        $nov = $this->actingAs($andi)->get('/absensi?bulan=2026-11');
        $nov->assertOk()
            ->assertSee('Catatan November Andi')
            ->assertDontSee('Catatan Desember Andi');
        $nov->assertViewHas('riwayat', fn ($c) => $c->count() === 1);
    }

    public function test_atasan_hanya_melihat_rekap_bawahan_langsung(): void
    {
        $this->buatAbsensi('andi', '2026-12-01', ['keterangan' => 'Andi Des']);
        $this->buatAbsensi('dewi', '2026-12-02', ['keterangan' => 'Dewi Des']);
        $this->buatAbsensi('tika', '2026-12-03', ['keterangan' => 'Tika Des']);
        $this->buatAbsensi('budi', '2026-12-04', ['keterangan' => 'Budi Des']);
        $this->buatAbsensi('andi', '2026-11-05', ['keterangan' => 'Andi Nov']);

        $budi = $this->user('budi');
        $res = $this->actingAs($budi)->get('/absensi/tim?bulan=2026-12');

        $res->assertOk()
            ->assertSee('Andi Des')
            ->assertSee('Dewi Des')
            ->assertDontSee('Tika Des')
            ->assertDontSee('Budi Des')
            ->assertDontSee('Andi Nov');
        $res->assertViewHas('data', function ($data) {
            $ids = $data->pluck('employee_id')->unique()->values()->all();
            sort($ids);

            return $ids === [$this->user('andi')->employee->id, $this->user('dewi')->employee->id];
        });

        $nov = $this->actingAs($budi)->get('/absensi/tim?bulan=2026-11');
        $nov->assertOk()->assertSee('Andi Nov')->assertDontSee('Andi Des');
    }

    public function test_hrd_rekap_seluruh_karyawan_dengan_filter_departemen_bulan_dan_status(): void
    {
        $this->buatAbsensi('andi', '2026-12-01', ['status' => Attendance::STATUS_TELAT, 'keterangan' => 'Andi Telat']);
        $this->buatAbsensi('tika', '2026-12-02', ['status' => Attendance::STATUS_HADIR, 'keterangan' => 'Tika Hadir']);
        $this->buatAbsensi('dewi', '2026-11-03', ['status' => Attendance::STATUS_HADIR, 'keterangan' => 'Dewi Nov']);
        $this->buatAbsensi('wulan', '2026-12-04', ['status' => Attendance::STATUS_IZIN, 'keterangan' => 'Wulan Izin']);

        $hrd = $this->user('hrd');
        $semua = $this->actingAs($hrd)->get('/admin/absensi?bulan=2026-12');
        $semua->assertOk()
            ->assertSee('Andi Telat')
            ->assertSee('Tika Hadir')
            ->assertSee('Wulan Izin')
            ->assertDontSee('Dewi Nov');
        $semua->assertViewHas('data', fn ($p) => $p->total() === 3);

        $keuangan = Department::where('nama', 'Keuangan')->firstOrFail();
        $filterDept = $this->actingAs($hrd)->get('/admin/absensi?bulan=2026-12&department_id='.$keuangan->id);
        $filterDept->assertOk()
            ->assertSee('Tika Hadir')
            ->assertSee('Wulan Izin')
            ->assertDontSee('Andi Telat');
        $filterDept->assertViewHas('data', fn ($p) => $p->total() === 2);

        $filterStatus = $this->actingAs($hrd)->get('/admin/absensi?bulan=2026-12&status=TELAT');
        $filterStatus->assertOk()
            ->assertSee('Andi Telat')
            ->assertDontSee('Tika Hadir');
        $filterStatus->assertViewHas('data', fn ($p) => $p->total() === 1);

        $nov = $this->actingAs($hrd)->get('/admin/absensi?bulan=2026-11');
        $nov->assertOk()
            ->assertSee('Dewi Nov')
            ->assertDontSee('Andi Telat');
        $nov->assertViewHas('data', fn ($p) => $p->total() === 1);
    }

    public function test_koreksi_absensi_hrd_wajib_alasan_dan_tercatat_di_audit_log(): void
    {
        $hrd = $this->user('hrd');
        $andi = $this->user('andi');
        $existing = $this->buatAbsensi('andi', '2026-12-10', ['jam_keluar' => null, 'keterangan' => null]);

        $this->actingAs($hrd)->post('/admin/absensi/koreksi', [
            'employee_id' => $andi->employee->id,
            'tanggal' => '2026-12-10',
            'status' => 'IZIN',
            'jam_masuk' => '08:00',
            'jam_keluar' => '12:00',
            'keterangan' => 'Ada surat izin resmi',
        ])->assertRedirect('/admin/absensi?bulan=2026-12')->assertSessionHasNoErrors();

        $existing->refresh();
        $this->assertSame('IZIN', $existing->status);
        $this->assertSame('08:00:00', $existing->jam_masuk);
        $this->assertSame('12:00:00', $existing->jam_keluar);
        $this->assertSame('Ada surat izin resmi', $existing->keterangan);
        $this->assertSame($hrd->id, $existing->dicatat_oleh);

        $audit = AuditLog::where('auditable_type', 'attendances')
            ->where('auditable_id', $existing->id)
            ->where('action', 'UPDATE')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame($hrd->id, $audit->user_id);
        $this->assertSame(Attendance::STATUS_HADIR, $audit->old_values['status']);
        $this->assertSame('IZIN', $audit->new_values['status']);
        $this->assertSame('Ada surat izin resmi', $audit->new_values['keterangan']);

        // Koreksi untuk tanggal yang belum punya record -> membuat record baru + audit CREATE
        $dewi = $this->user('dewi');
        $this->actingAs($hrd)->post('/admin/absensi/koreksi', [
            'employee_id' => $dewi->employee->id,
            'tanggal' => '2026-12-11',
            'status' => 'SAKIT',
            'keterangan' => 'Surat sakit dokter',
        ])->assertSessionHasNoErrors();

        $baru = Attendance::where('employee_id', $dewi->employee->id)->firstOrFail();
        $this->assertSame('SAKIT', $baru->status);
        $this->assertSame('Surat sakit dokter', $baru->keterangan);
        $this->assertSame($hrd->id, $baru->dicatat_oleh);

        $auditBaru = AuditLog::where('auditable_type', 'attendances')
            ->where('auditable_id', $baru->id)
            ->where('action', 'CREATE')
            ->firstOrFail();
        $this->assertSame($hrd->id, $auditBaru->user_id);
        $this->assertSame([], $auditBaru->old_values);
        $this->assertSame('SAKIT', $auditBaru->new_values['status']);

        // Validasi: alasan wajib, status valid, jam keluar setelah jam masuk
        $this->actingAs($hrd)->post('/admin/absensi/koreksi', [
            'employee_id' => $andi->employee->id,
            'tanggal' => '2026-12-12',
            'status' => 'HADIR',
        ])->assertSessionHasErrors('keterangan');

        $this->actingAs($hrd)->post('/admin/absensi/koreksi', [
            'employee_id' => $andi->employee->id,
            'tanggal' => '2026-12-12',
            'status' => 'LIBUR',
            'keterangan' => 'x',
        ])->assertSessionHasErrors('status');

        $this->actingAs($hrd)->post('/admin/absensi/koreksi', [
            'employee_id' => $andi->employee->id,
            'tanggal' => '2026-12-12',
            'status' => 'HADIR',
            'jam_masuk' => '10:00',
            'jam_keluar' => '09:00',
            'keterangan' => 'x',
        ])->assertSessionHasErrors('jam_keluar');

        $this->assertSame(2, Attendance::count());
    }

    public function test_karyawan_dan_atasan_ditolak_mengakses_rekap_dan_koreksi_hrd(): void
    {
        $hrd = $this->user('hrd');
        $andi = $this->user('andi');

        foreach (['andi', 'budi'] as $username) {
            $user = $this->user($username);
            $this->actingAs($user)->get('/admin/absensi')->assertForbidden();
            $this->actingAs($user)->post('/admin/absensi/koreksi', [
                'employee_id' => $andi->employee->id,
                'tanggal' => '2026-12-10',
                'status' => 'HADIR',
                'keterangan' => 'Coba koreksi',
            ])->assertForbidden();
        }

        $this->actingAs($andi)->get('/absensi/tim')->assertForbidden();
        $this->actingAs($this->user('budi'))->get('/absensi/tim')->assertOk();
        $this->actingAs($hrd)->get('/absensi/tim')->assertForbidden();

        $this->assertSame(0, Attendance::count());
        $this->assertSame(0, AuditLog::count());
        $this->actingAs($hrd)->get('/admin/absensi')->assertOk();
    }

    public static function routeAbsensiGuestProvider(): array
    {
        return [
            'halaman absensi' => ['GET', '/absensi'],
            'check-in' => ['POST', '/absensi/check-in'],
            'check-out' => ['POST', '/absensi/check-out'],
            'rekap tim' => ['GET', '/absensi/tim'],
            'rekap hrd' => ['GET', '/admin/absensi'],
            'koreksi hrd' => ['POST', '/admin/absensi/koreksi'],
        ];
    }

    #[DataProvider('routeAbsensiGuestProvider')]
    public function test_tanpa_login_diarahkan_ke_halaman_login(string $method, string $uri): void
    {
        $this->call($method, $uri)->assertRedirect('/login');
    }
}
