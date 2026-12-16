<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Support\EmployeeAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EmployeeController extends Controller
{
    public function show(Request $r, Employee $employee)
    {
        abort_unless(
            EmployeeAccess::can_access_employee($r->user(), $employee->id),
            403,
            'Anda tidak memiliki akses ke data karyawan ini.'
        );

        return view('employee', [
            'employee' => $employee->load(['user', 'department', 'position', 'manager.user']),
        ]);
    }

    // F-03: HRD membuat password sementara dan membuka kunci akun
    public function resetPassword(Request $r, Employee $employee)
    {
        abort_unless(
            EmployeeAccess::can_access_employee($r->user(), $employee->id),
            403,
            'Anda tidak memiliki akses ke data karyawan ini.'
        );

        $sementara = Str::password(12);
        $employee->user->update([
            'password' => $sementara,
            'must_change_password' => true,
            'percobaan_gagal' => 0,
            'terkunci_sampai' => null,
        ]);

        return redirect('/employees/'.$employee->id)
            ->with('ok', 'Password sementara dibuat. Tampilkan sekali lalu minta karyawan menggantinya.')
            ->with('password_sementara', $sementara);
    }
}
