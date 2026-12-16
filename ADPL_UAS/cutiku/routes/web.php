<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\PersetujuanController;
use App\Http\Controllers\PositionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/login', [AuthController::class, 'formLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::post('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [AuthController::class, 'profil']);
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');

    Route::get('/absensi', [AttendanceController::class, 'index']);
    Route::post('/absensi/check-in', [AttendanceController::class, 'checkIn']);
    Route::post('/absensi/check-out', [AttendanceController::class, 'checkOut']);
    Route::get('/absensi/tim', [AttendanceController::class, 'tim'])->middleware('role_required:ATASAN');

    Route::middleware('role_required:KARYAWAN,ATASAN')->group(function () {
        Route::get('/ajukan', [PengajuanController::class, 'form']);
        Route::post('/ajukan', [PengajuanController::class, 'ajukan']);
        Route::get('/riwayat', [PengajuanController::class, 'riwayat']);
        Route::post('/riwayat/{id}/batal', [PengajuanController::class, 'batal']);
    });
    Route::middleware('role_required:ATASAN,HRD')->group(function () {
        Route::get('/persetujuan', [PersetujuanController::class, 'daftar']);
        Route::post('/persetujuan/{id}', [PersetujuanController::class, 'proses']);
    });
    Route::get('/kalender', [PersetujuanController::class, 'kalender'])->middleware('role_required:ATASAN');

    Route::middleware('role_required:HRD')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index']);
        Route::get('/laporan/absensi/export', [LaporanController::class, 'exportAbsensi']);
        Route::get('/laporan/cuti/export', [LaporanController::class, 'exportCuti']);

        Route::post('/persetujuan/{id}/override', [PersetujuanController::class, 'override']);

        Route::get('/admin/absensi', [AttendanceController::class, 'rekap']);
        Route::post('/admin/absensi/koreksi', [AttendanceController::class, 'koreksi']);

        Route::get('/admin/karyawan', [EmployeeController::class, 'index']);
        Route::get('/admin/karyawan/create', [EmployeeController::class, 'create']);
        Route::post('/admin/karyawan', [EmployeeController::class, 'store']);
        Route::get('/admin/karyawan/{employee}/edit', [EmployeeController::class, 'edit']);
        Route::put('/admin/karyawan/{employee}', [EmployeeController::class, 'update']);
        Route::post('/admin/karyawan/{employee}/toggle', [EmployeeController::class, 'toggleAktif']);

        Route::get('/admin/departemen', [DepartmentController::class, 'index']);
        Route::post('/admin/departemen', [DepartmentController::class, 'store']);
        Route::put('/admin/departemen/{department}', [DepartmentController::class, 'update']);
        Route::delete('/admin/departemen/{department}', [DepartmentController::class, 'destroy']);

        Route::get('/admin/jabatan', [PositionController::class, 'index']);
        Route::post('/admin/jabatan', [PositionController::class, 'store']);
        Route::put('/admin/jabatan/{position}', [PositionController::class, 'update']);
        Route::delete('/admin/jabatan/{position}', [PositionController::class, 'destroy']);

        Route::get('/admin/jenis', [LeaveTypeController::class, 'index']);
        Route::post('/admin/jenis', [LeaveTypeController::class, 'store']);
        Route::put('/admin/jenis/{leaveType}', [LeaveTypeController::class, 'update']);
        Route::delete('/admin/jenis/{leaveType}', [LeaveTypeController::class, 'destroy']);

        Route::post('/admin/employees/{employee}/reset-password', [EmployeeController::class, 'resetPassword'])->name('employees.reset-password');
    });
});
