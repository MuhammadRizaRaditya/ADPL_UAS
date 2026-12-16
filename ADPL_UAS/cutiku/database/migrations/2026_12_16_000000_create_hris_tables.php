<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Skema HRIS target. Tabel lama (divisis, jenis_cutis, saldo_cutis,
     * pengajuan_cutis, dan tabel pendukung lain) sengaja dipertahankan agar
     * data dan aplikasi lama tidak hilang. Tabel baru memakai nama Inggris
     * dengan kolom domain Bahasa Indonesia agar konsisten dengan PRD.
     */
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->unsignedTinyInteger('min_hadir')->default(2);
            $table->timestamps();
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('nip')->unique();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('tanggal_masuk')->nullable();
            $table->date('tanggal_keluar')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index('department_id');
            $table->index('position_id');
            $table->index('manager_id');
            $table->index('aktif');
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_keluar')->nullable();
            $table->string('status')->default('HADIR');
            $table->string('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'tanggal']);
            $table->index('tanggal');
            $table->index('status');
            $table->index('dicatat_oleh');
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->unsignedSmallInteger('kuota')->default(0);
            $table->boolean('wajib_lampiran')->default(false);
            $table->boolean('memotong_saldo')->default(true);
            $table->boolean('tahunan')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedSmallInteger('kuota');
            $table->unsignedSmallInteger('terpakai')->default(0);
            $table->unsignedSmallInteger('dalam_proses')->default(0);
            $table->string('alasan_koreksi')->nullable();
            $table->foreignId('dikoreksi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikoreksi_pada')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'leave_type_id', 'tahun']);
            $table->index('leave_type_id');
            $table->index('tahun');
            $table->index('dikoreksi_oleh');
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            $table->date('mulai');
            $table->date('selesai');
            $table->unsignedSmallInteger('jumlah_hari');
            $table->text('alasan');
            $table->string('status')->default('DIAJUKAN');
            $table->string('lampiran_path')->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->timestamps();

            $table->index('employee_id');
            $table->index('leave_type_id');
            $table->index('status');
            $table->index(['mulai', 'selesai']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index(['auditable_type', 'auditable_id']);
            $table->index('action');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('departments');
    }
};
