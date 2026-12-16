<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HrdMasterDataTest extends TestCase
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

    private function payloadKaryawan(array $override = []): array
    {
        return array_merge([
            'name' => 'Rina Kusuma',
            'username' => 'rina',
            'password' => 'Rahasia123',
            'role' => User::ROLE_KARYAWAN,
            'nip' => '4001',
            'department_id' => Department::where('nama', 'Teknologi')->value('id'),
            'position_id' => Position::where('nama', 'Staf')->value('id'),
            'manager_id' => $this->user('budi')->employee->id,
            'tanggal_masuk' => '2026-01-05',
            'tanggal_keluar' => null,
        ], $override);
    }

    private function payloadUntuk(Employee $employee, ?int $managerId): array
    {
        return [
            'name' => $employee->user->name,
            'username' => $employee->user->username,
            'password' => '',
            'role' => $employee->user->role,
            'nip' => $employee->nip,
            'department_id' => $employee->department_id,
            'position_id' => $employee->position_id,
            'manager_id' => $managerId,
            'tanggal_masuk' => $employee->tanggal_masuk->toDateString(),
            'tanggal_keluar' => null,
        ];
    }

    public function test_hrd_menambah_karyawan_membuat_akun_dan_leave_balances_otomatis(): void
    {
        $hrd = $this->user('hrd');
        $khusus = LeaveType::create([
            'nama' => 'Cuti Khusus', 'kuota' => 5, 'wajib_lampiran' => false,
            'memotong_saldo' => true, 'tahunan' => false, 'aktif' => true,
        ]);
        LeaveType::create([
            'nama' => 'Cuti Nonaktif', 'kuota' => 9, 'wajib_lampiran' => false,
            'memotong_saldo' => true, 'tahunan' => false, 'aktif' => false,
        ]);

        $payload = $this->payloadKaryawan();
        $this->actingAs($hrd)->post('/admin/karyawan', $payload)
            ->assertRedirect('/admin/karyawan')
            ->assertSessionHasNoErrors();

        $user = User::where('username', 'rina')->firstOrFail();
        $this->assertSame('Rina Kusuma', $user->name);
        $this->assertSame(User::ROLE_KARYAWAN, $user->role);
        $this->assertSame('4001', $user->nik);
        $this->assertTrue($user->aktif);
        $this->assertTrue($user->must_change_password);
        $this->assertNotSame('Rahasia123', $user->password);
        $this->assertTrue(Hash::check('Rahasia123', $user->password));

        $employee = $user->employee;
        $this->assertNotNull($employee);
        $this->assertSame('4001', $employee->nip);
        $this->assertSame($payload['department_id'], $employee->department_id);
        $this->assertSame($payload['position_id'], $employee->position_id);
        $this->assertSame($payload['manager_id'], $employee->manager_id);
        $this->assertTrue($employee->aktif);

        // 4 jenis cuti aktif (3 seed + Cuti Khusus) x 2 tahun; Cuti Nonaktif dikecualikan
        $this->assertSame(8, $employee->leaveBalances()->count());
        $this->assertSame(4, $employee->leaveBalances()->where('tahun', now()->year)->count());
        $this->assertSame(4, $employee->leaveBalances()->where('tahun', now()->year + 1)->count());
        $this->assertSame(5, $employee->leaveBalances()
            ->where('leave_type_id', $khusus->id)->where('tahun', now()->year)->value('kuota'));
        $this->assertSame(12, $employee->leaveBalances()
            ->whereHas('leaveType', fn ($q) => $q->where('nama', 'Tahunan'))
            ->where('tahun', now()->year + 1)->value('kuota'));
        $this->assertSame(0, $employee->leaveBalances()
            ->whereHas('leaveType', fn ($q) => $q->where('nama', 'Cuti Nonaktif'))->count());

        $audit = AuditLog::where('auditable_type', 'employees')
            ->where('auditable_id', $employee->id)
            ->where('action', 'CREATE')
            ->firstOrFail();
        $this->assertSame($hrd->id, $audit->user_id);
        $this->assertSame([], $audit->old_values);
        $this->assertSame('Rina Kusuma', $audit->new_values['name']);
        $this->assertSame('4001', $audit->new_values['nip']);
        $this->assertArrayNotHasKey('password', $audit->new_values);
    }

    public function test_validasi_server_menolak_data_karyawan_tidak_valid(): void
    {
        $hrd = $this->user('hrd');

        $response = $this->actingAs($hrd)->from('/admin/karyawan/create')->post('/admin/karyawan', $this->payloadKaryawan([
            'name' => '',
            'username' => 'andi',
            'password' => '123',
            'role' => 'DIREKTUR',
            'nip' => '3001',
            'department_id' => 9999,
            'position_id' => 9999,
            'manager_id' => 9999,
            'tanggal_masuk' => '',
        ]));
        $response->assertSessionHasErrors([
            'name', 'username', 'password', 'role', 'nip',
            'department_id', 'position_id', 'manager_id', 'tanggal_masuk',
        ]);

        $this->actingAs($hrd)->post('/admin/karyawan', $this->payloadKaryawan([
            'tanggal_masuk' => '2026-01-05',
            'tanggal_keluar' => '2025-01-01',
        ]))->assertSessionHasErrors('tanggal_keluar');

        $this->assertNull(User::where('username', 'rina')->first());
        $this->assertSame(9, Employee::count());
    }

    public function test_hrd_mengubah_karyawan_dan_audit_menyimpan_nilai_lama_dan_baru(): void
    {
        $hrd = $this->user('hrd');
        $andi = $this->user('andi')->employee;
        $wulan = $this->user('wulan')->employee;

        $payload = $this->payloadUntuk($andi, $wulan->id);
        $payload['name'] = 'Andi Pratama Baru';
        $payload['role'] = User::ROLE_ATASAN;
        $payload['department_id'] = $wulan->department_id;
        $payload['position_id'] = $wulan->position_id;

        $this->actingAs($hrd)->put('/admin/karyawan/'.$andi->id, $payload)
            ->assertRedirect('/admin/karyawan')
            ->assertSessionHasNoErrors();

        $andi = $andi->fresh(['user']);
        $this->assertSame('Andi Pratama Baru', $andi->user->name);
        $this->assertSame(User::ROLE_ATASAN, $andi->user->role);
        $this->assertSame($wulan->id, $andi->manager_id);
        $this->assertSame($wulan->department_id, $andi->department_id);
        $this->assertTrue(Hash::check('password', $andi->user->password));

        $audit = AuditLog::where('auditable_type', 'employees')
            ->where('auditable_id', $andi->id)
            ->where('action', 'UPDATE')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame($hrd->id, $audit->user_id);
        $this->assertSame('Andi Pratama', $audit->old_values['name']);
        $this->assertSame('Andi Pratama Baru', $audit->new_values['name']);
        $this->assertSame(User::ROLE_KARYAWAN, $audit->old_values['role']);
        $this->assertSame(User::ROLE_ATASAN, $audit->new_values['role']);

        $payload['password'] = 'PasswordBaru123';
        $this->actingAs($hrd)->put('/admin/karyawan/'.$andi->id, $payload)->assertRedirect('/admin/karyawan');
        $this->assertTrue(Hash::check('PasswordBaru123', $andi->user->fresh()->password));
    }

    public function test_atasan_diri_sendiri_dan_siklus_atasan_ditolak(): void
    {
        $hrd = $this->user('hrd');
        $andi = $this->user('andi')->employee;
        $budi = $this->user('budi')->employee;
        $dewi = $this->user('dewi')->employee;

        $this->actingAs($hrd)->put('/admin/karyawan/'.$andi->id, $this->payloadUntuk($andi, $andi->id))
            ->assertSessionHasErrors('manager_id');
        $this->assertSame($budi->id, $andi->fresh()->manager_id);

        // A (Andi) atasan B (Budi) dan B atasan A -> siklus langsung
        $this->actingAs($hrd)->put('/admin/karyawan/'.$budi->id, $this->payloadUntuk($budi, $andi->id))
            ->assertSessionHasErrors('manager_id');
        $this->assertNull($budi->fresh()->manager_id);

        // Siklus tidak langsung: Budi -> Dewi -> Budi (Dewi saat ini bawahan Budi)
        $this->actingAs($hrd)->put('/admin/karyawan/'.$budi->id, $this->payloadUntuk($budi, $dewi->id))
            ->assertSessionHasErrors('manager_id');
        $this->assertNull($budi->fresh()->manager_id);
    }

    public function test_aktif_nonaktif_akun_adalah_soft_delete_bukan_hapus_data(): void
    {
        $hrd = $this->user('hrd');
        $andi = $this->user('andi');
        $employee = $andi->employee;

        $this->actingAs($hrd)->post('/admin/karyawan/'.$employee->id.'/toggle')->assertRedirect();

        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
        $this->assertFalse($employee->fresh()->aktif);
        $this->assertFalse($andi->fresh()->aktif);
        $this->assertNotNull($employee->fresh()->tanggal_keluar);

        $audit = AuditLog::where('auditable_type', 'employees')
            ->where('auditable_id', $employee->id)
            ->where('action', 'UPDATE')
            ->latest('id')
            ->firstOrFail();
        $this->assertTrue($audit->old_values['aktif']);
        $this->assertFalse($audit->new_values['aktif']);

        $this->post('/logout');
        $this->post('/login', ['username' => 'andi', 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->actingAs($hrd)->post('/admin/karyawan/'.$employee->id.'/toggle')->assertRedirect();
        $this->assertTrue($employee->fresh()->aktif);
        $this->assertTrue($andi->fresh()->aktif);
        $this->assertNull($employee->fresh()->tanggal_keluar);
    }

    public function test_hrd_tidak_bisa_menonaktifkan_diri_hrd_terakhir_dan_atasan_bersubordinate(): void
    {
        $hrd = $this->user('hrd');
        $budi = $this->user('budi');

        $this->actingAs($hrd)->post('/admin/karyawan/'.$hrd->employee->id.'/toggle')
            ->assertSessionHasErrors('umum');
        $this->assertTrue($hrd->employee->fresh()->aktif);

        // Atasan dengan bawahan langsung tidak dapat dinonaktifkan
        $this->actingAs($hrd)->post('/admin/karyawan/'.$budi->employee->id.'/toggle')
            ->assertSessionHasErrors('umum');
        $this->assertTrue($budi->employee->fresh()->aktif);

        // Atasan dengan bawahan langsung tidak dapat diubah perannya
        $payload = $this->payloadUntuk($budi->employee, $budi->employee->manager_id);
        $payload['role'] = User::ROLE_KARYAWAN;
        $this->actingAs($hrd)->put('/admin/karyawan/'.$budi->employee->id, $payload)
            ->assertSessionHasErrors('role');
        $this->assertSame(User::ROLE_ATASAN, $budi->fresh()->role);

        // HRD aktif terakhir tidak dapat diubah perannya
        $payloadHrd = $this->payloadUntuk($hrd->employee, null);
        $payloadHrd['role'] = User::ROLE_KARYAWAN;
        $this->actingAs($hrd)->put('/admin/karyawan/'.$hrd->employee->id, $payloadHrd)
            ->assertSessionHasErrors('role');
        $this->assertSame(User::ROLE_HRD, $hrd->fresh()->role);
    }

    public function test_hrd_crud_departemen_dan_audit(): void
    {
        $hrd = $this->user('hrd');

        $this->actingAs($hrd)->post('/admin/departemen', ['nama' => 'Riset', 'min_hadir' => 3])
            ->assertSessionHasNoErrors();
        $dept = Department::where('nama', 'Riset')->firstOrFail();
        $this->assertSame(3, $dept->min_hadir);
        $create = AuditLog::where('auditable_type', 'departments')
            ->where('auditable_id', $dept->id)->where('action', 'CREATE')->firstOrFail();
        $this->assertSame($hrd->id, $create->user_id);
        $this->assertSame('Riset', $create->new_values['nama']);

        $this->actingAs($hrd)->put('/admin/departemen/'.$dept->id, ['nama' => 'Riset & Inovasi', 'min_hadir' => 4])
            ->assertSessionHasNoErrors();
        $this->assertSame('Riset & Inovasi', $dept->fresh()->nama);
        $update = AuditLog::where('auditable_type', 'departments')
            ->where('auditable_id', $dept->id)->where('action', 'UPDATE')->firstOrFail();
        $this->assertSame('Riset', $update->old_values['nama']);
        $this->assertSame('Riset & Inovasi', $update->new_values['nama']);

        $this->actingAs($hrd)->post('/admin/departemen', ['nama' => 'Riset & Inovasi', 'min_hadir' => 2])
            ->assertSessionHasErrors('nama');
        $this->actingAs($hrd)->post('/admin/departemen', ['nama' => '', 'min_hadir' => 'x'])
            ->assertSessionHasErrors(['nama', 'min_hadir']);

        $terpakai = Department::where('nama', 'Teknologi')->firstOrFail();
        $this->actingAs($hrd)->delete('/admin/departemen/'.$terpakai->id)
            ->assertSessionHasErrors('umum');
        $this->assertDatabaseHas('departments', ['id' => $terpakai->id]);

        $this->actingAs($hrd)->delete('/admin/departemen/'.$dept->id)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('departments', ['id' => $dept->id]);
        $delete = AuditLog::where('auditable_type', 'departments')
            ->where('auditable_id', $dept->id)->where('action', 'DELETE')->firstOrFail();
        $this->assertSame('Riset & Inovasi', $delete->old_values['nama']);
        $this->assertSame([], $delete->new_values);
    }

    public function test_hrd_crud_jabatan_dan_audit(): void
    {
        $hrd = $this->user('hrd');

        $this->actingAs($hrd)->post('/admin/jabatan', ['nama' => 'Analis'])
            ->assertSessionHasNoErrors();
        $pos = Position::where('nama', 'Analis')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $hrd->id, 'action' => 'CREATE',
            'auditable_type' => 'positions', 'auditable_id' => $pos->id,
        ]);

        $this->actingAs($hrd)->put('/admin/jabatan/'.$pos->id, ['nama' => 'Analis Data'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Analis Data', $pos->fresh()->nama);
        $update = AuditLog::where('auditable_type', 'positions')
            ->where('auditable_id', $pos->id)->where('action', 'UPDATE')->firstOrFail();
        $this->assertSame('Analis', $update->old_values['nama']);
        $this->assertSame('Analis Data', $update->new_values['nama']);

        $this->actingAs($hrd)->post('/admin/jabatan', ['nama' => 'Analis Data'])
            ->assertSessionHasErrors('nama');
        $this->actingAs($hrd)->post('/admin/jabatan', ['nama' => ''])
            ->assertSessionHasErrors('nama');

        $terpakai = Position::where('nama', 'Staf')->firstOrFail();
        $this->actingAs($hrd)->delete('/admin/jabatan/'.$terpakai->id)
            ->assertSessionHasErrors('umum');
        $this->assertDatabaseHas('positions', ['id' => $terpakai->id]);

        $this->actingAs($hrd)->delete('/admin/jabatan/'.$pos->id)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('positions', ['id' => $pos->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DELETE', 'auditable_type' => 'positions', 'auditable_id' => $pos->id,
        ]);
    }

    public function test_hrd_crud_jenis_cuti_dan_jatah_tahunan(): void
    {
        $hrd = $this->user('hrd');

        $this->actingAs($hrd)->post('/admin/jenis', [
            'nama' => 'Cuti Khusus', 'kuota' => 5,
            'wajib_lampiran' => 1, 'memotong_saldo' => 1,
            'tahunan' => 0, 'aktif' => 1,
        ])->assertSessionHasNoErrors();

        $jenis = LeaveType::where('nama', 'Cuti Khusus')->firstOrFail();
        $this->assertSame(5, $jenis->kuota);
        $this->assertTrue($jenis->wajib_lampiran);
        $this->assertTrue($jenis->memotong_saldo);
        $this->assertFalse($jenis->tahunan);
        $this->assertTrue($jenis->aktif);
        $create = AuditLog::where('auditable_type', 'leave_types')
            ->where('auditable_id', $jenis->id)->where('action', 'CREATE')->firstOrFail();
        $this->assertSame($hrd->id, $create->user_id);
        $this->assertSame('Cuti Khusus', $create->new_values['nama']);

        $this->actingAs($hrd)->put('/admin/jenis/'.$jenis->id, [
            'nama' => 'Cuti Khusus', 'kuota' => 7,
            'wajib_lampiran' => 0, 'memotong_saldo' => 1,
            'tahunan' => 1, 'aktif' => 0,
        ])->assertSessionHasNoErrors();

        $jenis->refresh();
        $this->assertSame(7, $jenis->kuota);
        $this->assertFalse($jenis->wajib_lampiran);
        $this->assertTrue($jenis->tahunan);
        $this->assertFalse($jenis->aktif);
        $update = AuditLog::where('auditable_type', 'leave_types')
            ->where('auditable_id', $jenis->id)->where('action', 'UPDATE')->firstOrFail();
        $this->assertSame(5, $update->old_values['kuota']);
        $this->assertSame(7, $update->new_values['kuota']);

        $this->actingAs($hrd)->post('/admin/jenis', ['nama' => 'Tahunan', 'kuota' => 12])
            ->assertSessionHasErrors('nama');
        $this->actingAs($hrd)->post('/admin/jenis', ['nama' => '', 'kuota' => 'abc'])
            ->assertSessionHasErrors(['nama', 'kuota']);

        $tahunan = LeaveType::where('nama', 'Tahunan')->firstOrFail();
        $this->actingAs($hrd)->delete('/admin/jenis/'.$tahunan->id)
            ->assertSessionHasErrors('umum');
        $this->assertDatabaseHas('leave_types', ['id' => $tahunan->id]);

        $this->actingAs($hrd)->delete('/admin/jenis/'.$jenis->id)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('leave_types', ['id' => $jenis->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DELETE', 'auditable_type' => 'leave_types', 'auditable_id' => $jenis->id,
        ]);
    }

    public function test_daftar_karyawan_dengan_pencarian_filter_dan_pagination(): void
    {
        $hrd = $this->user('hrd');
        Employee::factory()->count(3)->create();

        $page1 = $this->actingAs($hrd)->get('/admin/karyawan');
        $page1->assertOk()->assertViewHas('employees', fn ($p) => $p->total() === 12 && $p->count() === 10 && $p->perPage() === 10);

        $this->actingAs($hrd)->get('/admin/karyawan?page=2')
            ->assertOk()
            ->assertViewHas('employees', fn ($p) => $p->count() === 2 && $p->currentPage() === 2);

        $cari = $this->actingAs($hrd)->get('/admin/karyawan?q=3001');
        $cari->assertSee('Andi Pratama')->assertDontSee('Dewi Lestari');
        $cari->assertViewHas('employees', fn ($p) => $p->total() === 1);

        $dept = Department::where('nama', 'Keuangan')->firstOrFail();
        $filter = $this->actingAs($hrd)->get('/admin/karyawan?department_id='.$dept->id);
        $filter->assertSee('Tika Anggraini')->assertDontSee('Andi Pratama');
        $filter->assertViewHas('employees', fn ($p) => $p->total() === 4);

        $this->actingAs($hrd)->get('/admin/karyawan?role=ATASAN')
            ->assertViewHas('employees', fn ($p) => $p->total() === 2);
        $this->actingAs($hrd)->get('/admin/karyawan?status=nonaktif')
            ->assertViewHas('employees', fn ($p) => $p->total() === 0);
    }

    public function test_daftar_departemen_jabatan_dan_jenis_cuti_mendukung_cari_filter_dan_pagination(): void
    {
        $hrd = $this->user('hrd');
        for ($i = 1; $i <= 8; $i++) {
            Department::create(['nama' => 'Unit '.$i, 'min_hadir' => 2]);
            Position::create(['nama' => 'Posisi '.$i]);
        }
        for ($i = 1; $i <= 9; $i++) {
            LeaveType::create([
                'nama' => 'Cuti Tambahan '.$i,
                'kuota' => $i,
                'wajib_lampiran' => false,
                'memotong_saldo' => true,
                'tahunan' => false,
                'aktif' => $i % 2 === 0,
            ]);
        }

        $this->actingAs($hrd)->get('/admin/departemen')
            ->assertOk()
            ->assertViewHas('departments', fn ($p) => $p->total() === 11 && $p->count() === 10);
        $this->actingAs($hrd)->get('/admin/departemen?page=2')
            ->assertViewHas('departments', fn ($p) => $p->count() === 1);
        $this->actingAs($hrd)->get('/admin/departemen?q=Keuangan')
            ->assertSee('Keuangan')
            ->assertViewHas('departments', fn ($p) => $p->total() === 1);

        $this->actingAs($hrd)->get('/admin/jabatan')
            ->assertOk()
            ->assertViewHas('positions', fn ($p) => $p->total() === 11 && $p->count() === 10);
        $this->actingAs($hrd)->get('/admin/jabatan?page=2')
            ->assertViewHas('positions', fn ($p) => $p->count() === 1);
        $this->actingAs($hrd)->get('/admin/jabatan?q=Staf')
            ->assertSee('Staf')
            ->assertViewHas('positions', fn ($p) => $p->total() === 1);

        $this->actingAs($hrd)->get('/admin/jenis')
            ->assertOk()
            ->assertViewHas('jenis', fn ($p) => $p->total() === 12 && $p->count() === 10);
        $this->actingAs($hrd)->get('/admin/jenis?page=2')
            ->assertViewHas('jenis', fn ($p) => $p->count() === 2);
        $this->actingAs($hrd)->get('/admin/jenis?q=Tahunan')
            ->assertSee('Tahunan')
            ->assertViewHas('jenis', fn ($p) => $p->total() === 1);
        $this->actingAs($hrd)->get('/admin/jenis?status=aktif')
            ->assertViewHas('jenis', fn ($p) => $p->total() === 7);
        $this->actingAs($hrd)->get('/admin/jenis?tahunan=1')
            ->assertViewHas('jenis', fn ($p) => $p->total() === 1);
    }

    private function resolveUri(string $uri): string
    {
        $uri = preg_replace_callback('/@emp-(\w+)/', fn ($m) => $this->user($m[1])->employee->id, $uri);
        $uri = preg_replace_callback('/@dept-(\w+)/', fn ($m) => Department::where('nama', ucfirst($m[1]))->value('id'), $uri);
        $positions = ['staf' => 'Staf', 'manajer' => 'Manajer'];
        $uri = preg_replace_callback('/@pos-(\w+)/', fn ($m) => Position::where('nama', $positions[$m[1]])->value('id'), $uri);
        $uri = preg_replace_callback('/@jenis-(\w+)/', fn ($m) => LeaveType::where('nama', ucfirst($m[1]))->value('id'), $uri);

        return $uri;
    }

    public static function aksesHrdProvider(): array
    {
        return [
            'karyawan daftar karyawan' => ['andi', 'GET', '/admin/karyawan'],
            'atasan daftar karyawan' => ['budi', 'GET', '/admin/karyawan'],
            'karyawan form tambah karyawan' => ['andi', 'GET', '/admin/karyawan/create'],
            'atasan form tambah karyawan' => ['budi', 'GET', '/admin/karyawan/create'],
            'karyawan form edit karyawan' => ['andi', 'GET', '/admin/karyawan/@emp-andi/edit'],
            'atasan form edit karyawan' => ['budi', 'GET', '/admin/karyawan/@emp-andi/edit'],
            'karyawan simpan karyawan' => ['andi', 'POST', '/admin/karyawan'],
            'atasan simpan karyawan' => ['budi', 'POST', '/admin/karyawan'],
            'karyawan ubah karyawan' => ['andi', 'PUT', '/admin/karyawan/@emp-andi'],
            'atasan ubah karyawan' => ['budi', 'PUT', '/admin/karyawan/@emp-andi'],
            'karyawan toggle karyawan' => ['andi', 'POST', '/admin/karyawan/@emp-andi/toggle'],
            'atasan toggle karyawan' => ['budi', 'POST', '/admin/karyawan/@emp-andi/toggle'],
            'karyawan daftar departemen' => ['andi', 'GET', '/admin/departemen'],
            'atasan daftar departemen' => ['budi', 'GET', '/admin/departemen'],
            'karyawan tambah departemen' => ['andi', 'POST', '/admin/departemen'],
            'atasan tambah departemen' => ['budi', 'POST', '/admin/departemen'],
            'karyawan ubah departemen' => ['andi', 'PUT', '/admin/departemen/@dept-teknologi'],
            'atasan ubah departemen' => ['budi', 'PUT', '/admin/departemen/@dept-teknologi'],
            'karyawan hapus departemen' => ['andi', 'DELETE', '/admin/departemen/@dept-teknologi'],
            'atasan hapus departemen' => ['budi', 'DELETE', '/admin/departemen/@dept-teknologi'],
            'karyawan daftar jabatan' => ['andi', 'GET', '/admin/jabatan'],
            'atasan daftar jabatan' => ['budi', 'GET', '/admin/jabatan'],
            'karyawan tambah jabatan' => ['andi', 'POST', '/admin/jabatan'],
            'atasan tambah jabatan' => ['budi', 'POST', '/admin/jabatan'],
            'karyawan ubah jabatan' => ['andi', 'PUT', '/admin/jabatan/@pos-staf'],
            'atasan ubah jabatan' => ['budi', 'PUT', '/admin/jabatan/@pos-staf'],
            'karyawan hapus jabatan' => ['andi', 'DELETE', '/admin/jabatan/@pos-staf'],
            'atasan hapus jabatan' => ['budi', 'DELETE', '/admin/jabatan/@pos-staf'],
            'karyawan daftar jenis cuti' => ['andi', 'GET', '/admin/jenis'],
            'atasan daftar jenis cuti' => ['budi', 'GET', '/admin/jenis'],
            'karyawan tambah jenis cuti' => ['andi', 'POST', '/admin/jenis'],
            'atasan tambah jenis cuti' => ['budi', 'POST', '/admin/jenis'],
            'karyawan ubah jenis cuti' => ['andi', 'PUT', '/admin/jenis/@jenis-tahunan'],
            'atasan ubah jenis cuti' => ['budi', 'PUT', '/admin/jenis/@jenis-tahunan'],
            'karyawan hapus jenis cuti' => ['andi', 'DELETE', '/admin/jenis/@jenis-tahunan'],
            'atasan hapus jenis cuti' => ['budi', 'DELETE', '/admin/jenis/@jenis-tahunan'],
        ];
    }

    #[DataProvider('aksesHrdProvider')]
    public function test_karyawan_dan_atasan_ditolak_403_pada_semua_halaman_master_data_hrd(string $username, string $method, string $uri): void
    {
        $this->actingAs($this->user($username))
            ->call($method, $this->resolveUri($uri))
            ->assertForbidden();
    }
}
