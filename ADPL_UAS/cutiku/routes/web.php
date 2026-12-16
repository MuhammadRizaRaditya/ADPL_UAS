<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\PersetujuanController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/login', [AuthController::class, 'formLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::post('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [AuthController::class, 'profil']);
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');

    Route::middleware('role_required:KARYAWAN,ATASAN')->group(function () {
        Route::get('/ajukan', [PengajuanController::class, 'form']);
        Route::post('/ajukan', [PengajuanController::class, 'ajukan']);
        Route::get('/riwayat', [PengajuanController::class, 'riwayat']);
    });
    Route::middleware('role_required:ATASAN,HRD')->group(function () {
        Route::get('/persetujuan', [PersetujuanController::class, 'daftar']);
        Route::post('/persetujuan/{id}', [PersetujuanController::class, 'proses']);
    });
    Route::get('/kalender', [PersetujuanController::class, 'kalender'])->middleware('role_required:ATASAN');

    Route::middleware('role_required:HRD')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index']);
        Route::get('/admin/karyawan', [AdminController::class, 'karyawan']);
        Route::post('/admin/karyawan', [AdminController::class, 'simpanKaryawan']);
        Route::post('/admin/karyawan/{id}/toggle', [AdminController::class, 'toggle']);
        Route::post('/admin/divisi/{id}', [AdminController::class, 'divisi']);
        Route::get('/admin/jenis', [AdminController::class, 'jenis']);
        Route::post('/admin/jenis/{id}', [AdminController::class, 'simpanJenis']);
        Route::post('/admin/saldo', [AdminController::class, 'inisialisasi']);
        Route::post('/admin/employees/{employee}/reset-password', [EmployeeController::class, 'resetPassword'])->name('employees.reset-password');
    });
});
