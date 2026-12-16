<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisis', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->unsignedTinyInteger('min_hadir')->default(2);
            $t->timestamps();
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('username')->unique();
            $t->string('nik')->unique()->nullable();
            $t->string('password');
            $t->string('role')->default('karyawan'); // karyawan|atasan|hrd
            $t->foreignId('divisi_id')->nullable()->constrained('divisis');
            $t->date('tanggal_masuk')->nullable();
            $t->boolean('aktif')->default(true);
            $t->unsignedTinyInteger('percobaan_gagal')->default(0);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('jenis_cutis', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->unsignedSmallInteger('kuota')->default(0);
            $t->boolean('wajib_lampiran')->default(false);
            $t->boolean('memotong_saldo')->default(true);
            $t->boolean('tahunan')->default(false);
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });
        Schema::create('saldo_cutis', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('jenis_cuti_id')->constrained();
            $t->unsignedSmallInteger('tahun');
            $t->unsignedSmallInteger('kuota');
            $t->unsignedSmallInteger('terpakai')->default(0);
            $t->unsignedSmallInteger('dalam_proses')->default(0);
            $t->timestamps();
            $t->unique(['user_id', 'jenis_cuti_id', 'tahun']);
        });
        Schema::create('hari_liburs', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->unique();
            $t->string('keterangan')->nullable();
        });
        Schema::create('pengajuan_cutis', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('jenis_cuti_id')->constrained();
            $t->date('mulai');
            $t->date('selesai');
            $t->unsignedSmallInteger('jumlah_hari');
            $t->text('alasan');
            $t->string('status')->default('DIAJUKAN');
            $t->string('lampiran_path')->nullable();
            $t->timestamps();
        });
        Schema::create('persetujuan_cutis', function (Blueprint $t) { // jejak audit
            $t->id();
            $t->foreignId('pengajuan_cuti_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->unsignedTinyInteger('level');
            $t->string('keputusan');
            $t->text('catatan')->nullable();
            $t->timestamps();
        });
        Schema::create('notifikasis', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('teks');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifikasis', 'persetujuan_cutis', 'pengajuan_cutis', 'hari_liburs', 'saldo_cutis', 'jenis_cutis', 'sessions', 'password_reset_tokens', 'users', 'divisis'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
