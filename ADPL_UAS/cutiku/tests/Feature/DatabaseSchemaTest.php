<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_relasi_employee_ke_user_department_position_dan_manager(): void
    {
        $manager = Employee::factory()->create();
        $staff = Employee::factory()->create(['manager_id' => $manager->id]);

        $this->assertTrue($staff->manager->is($manager));
        $this->assertTrue($manager->subordinates->first()->is($staff));
        $this->assertInstanceOf(User::class, $staff->user);
        $this->assertInstanceOf(Department::class, $staff->department);
        $this->assertInstanceOf(Position::class, $staff->position);
        $this->assertNull($manager->manager);
    }

    public function test_manager_id_null_tetap_valid(): void
    {
        $employee = Employee::factory()->create(['manager_id' => null]);

        $this->assertNull($employee->manager_id);
        $this->assertNotNull($employee->nip);
    }

    public function test_username_harus_unik(): void
    {
        User::factory()->create(['username' => 'andi']);

        $this->expectException(QueryException::class);
        User::factory()->create(['username' => 'andi']);
    }

    public function test_nip_harus_unik(): void
    {
        Employee::factory()->create(['nip' => '3001']);

        $this->expectException(QueryException::class);
        Employee::factory()->create(['nip' => '3001']);
    }

    public function test_user_id_karyawan_harus_unik(): void
    {
        $employee = Employee::factory()->create();

        $this->expectException(QueryException::class);
        Employee::factory()->create(['user_id' => $employee->user_id]);
    }

    public function test_absensi_harus_unik_per_karyawan_per_tanggal(): void
    {
        $attendance = Attendance::factory()->create();

        $this->expectException(QueryException::class);
        Attendance::factory()->create([
            'employee_id' => $attendance->employee_id,
            'tanggal' => $attendance->tanggal,
        ]);
    }

    public function test_saldo_cuti_harus_unik_per_karyawan_jenis_dan_tahun(): void
    {
        $balance = LeaveBalance::factory()->create();

        $this->expectException(QueryException::class);
        LeaveBalance::factory()->create([
            'employee_id' => $balance->employee_id,
            'leave_type_id' => $balance->leave_type_id,
            'tahun' => $balance->tahun,
        ]);
    }

    public function test_absensi_menghalangi_hapus_karyawan(): void
    {
        $attendance = Attendance::factory()->create();

        $this->expectException(QueryException::class);
        $attendance->employee->delete();
    }

    public function test_hapus_manager_mengosongkan_manager_id_bawahan(): void
    {
        $manager = Employee::factory()->create();
        $staff = Employee::factory()->create(['manager_id' => $manager->id]);

        $manager->delete();

        $this->assertNull($staff->fresh()->manager_id);
    }

    public function test_relasi_pengajuan_cuti_dan_saldo_tersisa(): void
    {
        $request = LeaveRequest::factory()->create();
        $balance = LeaveBalance::factory()->create([
            'employee_id' => $request->employee_id,
            'leave_type_id' => $request->leave_type_id,
            'kuota' => 12,
            'terpakai' => 3,
            'dalam_proses' => 2,
        ]);

        $this->assertTrue($request->employee->is($balance->employee));
        $this->assertTrue($request->leaveType->is($balance->leaveType));
        $this->assertSame(7, $balance->sisa());
    }

    public function test_audit_log_menyimpan_json_dan_relasi_user(): void
    {
        $log = AuditLog::factory()->create([
            'old_values' => ['status' => 'DIAJUKAN'],
            'new_values' => ['status' => 'DISETUJUI_ATASAN'],
        ]);

        $this->assertSame(['status' => 'DIAJUKAN'], $log->old_values);
        $this->assertSame(['status' => 'DISETUJUI_ATASAN'], $log->new_values);
        $this->assertInstanceOf(User::class, $log->user);
    }

    public function test_seeder_idempoten_dan_mengisi_data_awal(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('role', User::ROLE_HRD)->count());
        $this->assertSame(2, User::where('role', User::ROLE_ATASAN)->count());
        $this->assertSame(6, User::where('role', User::ROLE_KARYAWAN)->count());
        $this->assertSame(3, Department::count());
        $this->assertSame(3, LeaveType::whereIn('nama', ['Tahunan', 'Sakit', 'Izin'])->count());
        $this->assertSame(9, Employee::count());
        $this->assertSame(6, Employee::whereNotNull('manager_id')->count());

        foreach (Employee::whereNotNull('manager_id')->get() as $staff) {
            $this->assertSame(User::ROLE_ATASAN, $staff->manager->user->role);
        }

        $this->assertSame(27, LeaveBalance::count());
        $this->assertSame(12, LeaveBalance::whereHas('leaveType', fn ($q) => $q->where('nama', 'Tahunan'))
            ->where('tahun', now()->year)->first()->kuota);
    }
}
