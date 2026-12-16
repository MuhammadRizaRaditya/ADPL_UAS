<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Divisi;
use App\Models\Employee;
use App\Models\JenisCuti;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\SaldoCuti;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    private const DEPARTMENTS = [
        'Teknologi' => 2,
        'Keuangan' => 2,
        'HRD' => 1,
    ];

    private const POSITIONS = ['Admin HRD', 'Manajer', 'Staf'];

    private const LEAVE_TYPES = [
        'Tahunan' => ['kuota' => 12, 'tahunan' => true],
        'Sakit' => ['kuota' => 14, 'wajib_lampiran' => true],
        'Izin' => ['kuota' => 3],
    ];

    private const PEOPLE = [
        ['name' => 'Sinta Maharani', 'username' => 'hrd', 'nip' => '1001', 'role' => User::ROLE_HRD, 'department' => 'HRD', 'position' => 'Admin HRD', 'manager' => null, 'tanggal_masuk' => '2019-03-01'],
        ['name' => 'Budi Santoso', 'username' => 'budi', 'nip' => '2001', 'role' => User::ROLE_ATASAN, 'department' => 'Teknologi', 'position' => 'Manajer', 'manager' => null, 'tanggal_masuk' => '2018-06-10'],
        ['name' => 'Wulan Pratiwi', 'username' => 'wulan', 'nip' => '2002', 'role' => User::ROLE_ATASAN, 'department' => 'Keuangan', 'position' => 'Manajer', 'manager' => null, 'tanggal_masuk' => '2018-09-01'],
        ['name' => 'Andi Pratama', 'username' => 'andi', 'nip' => '3001', 'role' => User::ROLE_KARYAWAN, 'department' => 'Teknologi', 'position' => 'Staf', 'manager' => 'budi', 'tanggal_masuk' => '2024-01-01'],
        ['name' => 'Dewi Lestari', 'username' => 'dewi', 'nip' => '3002', 'role' => User::ROLE_KARYAWAN, 'department' => 'Teknologi', 'position' => 'Staf', 'manager' => 'budi', 'tanggal_masuk' => '2022-01-03'],
        ['name' => 'Rian Hidayat', 'username' => 'rian', 'nip' => '3003', 'role' => User::ROLE_KARYAWAN, 'department' => 'Teknologi', 'position' => 'Staf', 'manager' => 'budi', 'tanggal_masuk' => '2023-05-20'],
        ['name' => 'Tika Anggraini', 'username' => 'tika', 'nip' => '3004', 'role' => User::ROLE_KARYAWAN, 'department' => 'Keuangan', 'position' => 'Staf', 'manager' => 'wulan', 'tanggal_masuk' => '2020-08-17'],
        ['name' => 'Eko Saputra', 'username' => 'eko', 'nip' => '3005', 'role' => User::ROLE_KARYAWAN, 'department' => 'Keuangan', 'position' => 'Staf', 'manager' => 'wulan', 'tanggal_masuk' => '2021-02-01'],
        ['name' => 'Sari Melati', 'username' => 'sari', 'nip' => '3006', 'role' => User::ROLE_KARYAWAN, 'department' => 'Keuangan', 'position' => 'Staf', 'manager' => 'wulan', 'tanggal_masuk' => '2023-11-06'],
    ];

    public function run(): void
    {
        $sandi = env('SEED_PASSWORD');
        if (! is_string($sandi) || $sandi === '') {
            throw new \RuntimeException('SEED_PASSWORD wajib diatur di environment sebelum menjalankan seeder.');
        }

        $departments = [];
        $legacyDepartments = [];
        foreach (self::DEPARTMENTS as $nama => $minHadir) {
            $departments[$nama] = Department::updateOrCreate(['nama' => $nama], ['min_hadir' => $minHadir]);
            $legacyDepartments[$nama] = Divisi::updateOrCreate(['nama' => $nama], ['min_hadir' => $minHadir]);
        }

        $positions = [];
        foreach (self::POSITIONS as $nama) {
            $positions[$nama] = Position::updateOrCreate(['nama' => $nama]);
        }

        $leaveTypes = [];
        $legacyLeaveTypes = [];
        foreach (self::LEAVE_TYPES as $nama => $attributes) {
            $leaveTypes[$nama] = LeaveType::updateOrCreate(['nama' => $nama], $attributes + [
                'memotong_saldo' => true,
                'aktif' => true,
            ]);
            $legacyLeaveTypes[$nama] = JenisCuti::updateOrCreate(['nama' => $nama], $attributes + [
                'memotong_saldo' => true,
                'aktif' => true,
            ]);
        }

        $employees = [];
        foreach (self::PEOPLE as $person) {
            $user = User::firstOrNew(['username' => $person['username']]);
            if (! $user->exists) {
                $user->password = $sandi;
            }
            $user->fill([
                'name' => $person['name'],
                'nik' => $person['nip'],
                'role' => $person['role'],
                'divisi_id' => $legacyDepartments[$person['department']]->id,
                'tanggal_masuk' => $person['tanggal_masuk'],
                'aktif' => true,
            ])->save();

            $employees[$person['username']] = Employee::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nip' => $person['nip'],
                    'department_id' => $departments[$person['department']]->id,
                    'position_id' => $positions[$person['position']]->id,
                    'manager_id' => null,
                    'tanggal_masuk' => $person['tanggal_masuk'],
                    'tanggal_keluar' => null,
                    'aktif' => true,
                ]
            );
        }

        foreach (self::PEOPLE as $person) {
            if ($person['manager']) {
                $employees[$person['username']]->update([
                    'manager_id' => $employees[$person['manager']]->id,
                ]);
            }
        }

        $tahun = now()->year;
        foreach ($employees as $employee) {
            foreach ($leaveTypes as $nama => $leaveType) {
                LeaveBalance::firstOrCreate(
                    ['employee_id' => $employee->id, 'leave_type_id' => $leaveType->id, 'tahun' => $tahun],
                    ['kuota' => $leaveType->kuota]
                );
                SaldoCuti::firstOrCreate(
                    [
                        'user_id' => $employee->user_id,
                        'jenis_cuti_id' => $legacyLeaveTypes[$nama]->id,
                        'tahun' => $tahun,
                    ],
                    ['kuota' => $leaveType->kuota]
                );
            }
        }

        $hariLibur = [
            $tahun.'-12-24' => 'Cuti bersama Natal',
            $tahun.'-12-25' => 'Hari Raya Natal',
            ($tahun + 1).'-01-01' => 'Tahun Baru',
        ];
        foreach ($hariLibur as $tanggal => $keterangan) {
            DB::table('hari_liburs')->updateOrInsert(
                ['tanggal' => $tanggal],
                ['keterangan' => $keterangan]
            );
        }
    }
}
