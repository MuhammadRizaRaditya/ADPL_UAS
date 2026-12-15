<?php
use App\Http\Controllers\{AuthController, PengajuanController, PersetujuanController, LaporanController, AdminController};
use App\Http\Middleware\Peran;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/login', [AuthController::class, 'formLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', [AuthController::class, 'dashboard']);

    Route::middleware(Peran::class . ':karyawan,atasan')->group(function () {
        Route::get('/profil', [AuthController::class, 'profil']);
        Route::get('/ajukan', [PengajuanController::class, 'form']);
        Route::post('/ajukan', [PengajuanController::class, 'ajukan']);
        Route::get('/riwayat', [PengajuanController::class, 'riwayat']);
    });
    Route::middleware(Peran::class . ':atasan,hrd')->group(function () {
        Route::get('/persetujuan', [PersetujuanController::class, 'daftar']);
        Route::post('/persetujuan/{id}', [PersetujuanController::class, 'proses']);
    });
    Route::get('/kalender', [PersetujuanController::class, 'kalender'])->middleware(Peran::class . ':atasan');

    Route::middleware(Peran::class . ':hrd')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index']);
        Route::get('/admin/karyawan', [AdminController::class, 'karyawan']);
        Route::post('/admin/karyawan', [AdminController::class, 'simpanKaryawan']);
        Route::post('/admin/karyawan/{id}/toggle', [AdminController::class, 'toggle']);
        Route::post('/admin/divisi/{id}', [AdminController::class, 'divisi']);
        Route::get('/admin/jenis', [AdminController::class, 'jenis']);
        Route::post('/admin/jenis/{id}', [AdminController::class, 'simpanJenis']);
        Route::post('/admin/saldo', [AdminController::class, 'inisialisasi']);
    });
});
