<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LeaveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-16 10:00:00');
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function jenis(string $nama): LeaveType
    {
        return LeaveType::where('nama', $nama)->firstOrFail();
    }

    private function saldo(string $username, string $jenis = 'Tahunan'): LeaveBalance
    {
        return LeaveBalance::where('employee_id', $this->user($username)->employee->id)
            ->where('leave_type_id', $this->jenis($jenis)->id)
            ->where('tahun', 2026)
            ->firstOrFail();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'leave_type_id' => $this->jenis('Tahunan')->id,
            'mulai' => '2026-12-21',
            'selesai' => '2026-12-22',
            'alasan' => 'Keperluan keluarga',
        ], $override);
    }

    private function buatPengajuan(string $username, array $override = []): LeaveRequest
    {
        $this->actingAs($this->user($username))
            ->post('/ajukan', $this->payload($override))
            ->assertRedirect('/riwayat')
            ->assertSessionHasNoErrors();

        return LeaveRequest::where('employee_id', $this->user($username)->employee->id)
            ->latest('id')->firstOrFail();
    }

    private function auditStatus(LeaveRequest $leave): AuditLog
    {
        return AuditLog::where('auditable_type', 'leave_requests')
            ->where('auditable_id', $leave->id)
            ->latest('id')
            ->firstOrFail();
    }

    public function test_pengajuan_tanpa_atasan_langsung_pending_hrd(): void
    {
        $budi = $this->user('budi');
        $this->assertNull($budi->employee->manager_id);

        $this->actingAs($budi)->post('/ajukan', $this->payload())
            ->assertRedirect('/riwayat')
            ->assertSessionHasNoErrors();

        $leave = LeaveRequest::firstOrFail();
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $leave->status);
        $this->assertSame(2, $leave->jumlah_hari);
        $this->assertSame(0, $this->saldo('budi')->terpakai);

        $audit = AuditLog::where('auditable_type', 'leave_requests')
            ->where('auditable_id', $leave->id)->where('action', 'CREATE')->firstOrFail();
        $this->assertSame($budi->id, $audit->user_id);
        $this->assertSame([], $audit->old_values);
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $audit->new_values['status']);
    }

    public function test_pengajuan_dengan_atasan_mulai_pending_atasan_dan_menolak_input_tidak_valid(): void
    {
        $leave = $this->buatPengajuan('andi');
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $leave->status);
        $this->assertSame(0, $this->saldo('andi')->terpakai);

        $andi = $this->user('andi');
        $this->actingAs($andi)->post('/ajukan', $this->payload())
            ->assertSessionHasErrors('mulai'); // bentrok pengajuan aktif

        $this->actingAs($andi)->post('/ajukan', $this->payload([
            'mulai' => '2026-12-22', 'selesai' => '2026-12-21',
        ]))->assertSessionHasErrors('selesai');

        $this->actingAs($andi)->post('/ajukan', $this->payload([
            'mulai' => '2026-12-19', 'selesai' => '2026-12-20', // Sabtu-Minggu
        ]))->assertSessionHasErrors('selesai');

        $this->actingAs($andi)->post('/ajukan', $this->payload([
            'alasan' => '',
        ]))->assertSessionHasErrors('alasan');

        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_aturan_masa_kerja_dan_validasi_tanggal_cuti_tahunan(): void
    {
        $andi = $this->user('andi');
        $dewi = $this->user('dewi');
        $ekonomi = $this->payload();

        $andi->employee->update(['tanggal_masuk' => '2026-01-01']);
        $this->actingAs($andi)->post('/ajukan', $ekonomi)->assertSessionHasErrors('mulai');

        $andi->employee->update(['tanggal_masuk' => null]);
        $this->actingAs($andi)->post('/ajukan', $ekonomi)->assertSessionHasErrors('mulai');

        // Tepat 12 bulan masa kerja diterima
        $andi->employee->update(['tanggal_masuk' => '2025-12-21']);
        $this->actingAs($andi)->post('/ajukan', $ekonomi)
            ->assertRedirect('/riwayat')->assertSessionHasNoErrors();
        $this->assertSame(1, LeaveRequest::count());

        // Tanggal lampau ditolak
        $this->actingAs($dewi)->post('/ajukan', $this->payload([
            'mulai' => '2026-12-15', 'selesai' => '2026-12-15',
        ]))->assertSessionHasErrors('mulai');

        // Lintas tahun ditolak
        $this->actingAs($dewi)->post('/ajukan', $this->payload([
            'mulai' => '2026-12-31', 'selesai' => '2027-01-04',
        ]))->assertSessionHasErrors('selesai');

        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_routing_ke_hrd_untuk_atasan_dan_atasan_nonaktif(): void
    {
        $budi = $this->user('budi');
        $wulan = $this->user('wulan');
        $budi->employee->update(['manager_id' => $wulan->employee->id]);

        $this->actingAs($budi)->post('/ajukan', $this->payload())
            ->assertRedirect('/riwayat')->assertSessionHasNoErrors();
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD,
            LeaveRequest::where('employee_id', $budi->employee->id)->firstOrFail()->status);

        $budi->update(['aktif' => false]);
        $this->actingAs($this->user('andi'))->post('/ajukan', $this->payload([
            'mulai' => '2026-12-28', 'selesai' => '2026-12-29',
        ]))->assertRedirect('/riwayat')->assertSessionHasNoErrors();
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD,
            LeaveRequest::where('employee_id', $this->user('andi')->employee->id)->firstOrFail()->status);
    }

    public function test_hitung_hari_kerja_mengabaikan_akhir_pekan_dan_hari_libur(): void
    {
        DB::table('hari_liburs')->insert(['tanggal' => '2026-12-21', 'keterangan' => 'Libur uji']);

        // Jumat 18 Des, Sabtu-Minggu, Senin 21 libur, Selasa 22 Des => 2 hari kerja
        $this->assertSame(2, LeaveRequest::hitungHariKerja('2026-12-18', '2026-12-22'));

        $leave = $this->buatPengajuan('andi', [
            'mulai' => '2026-12-18', 'selesai' => '2026-12-22',
        ]);
        $this->assertSame(2, $leave->jumlah_hari);
    }

    public function test_pengajuan_ditolak_bila_saldo_tidak_cukup(): void
    {
        $saldo = $this->saldo('andi');
        $saldo->update(['kuota' => 1]);

        $this->actingAs($this->user('andi'))->post('/ajukan', $this->payload())
            ->assertSessionHasErrors('saldo');

        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_lampiran_wajib_dan_validasi_tipe_serta_ukuran(): void
    {
        Storage::fake('local');
        $sakit = $this->jenis('Sakit');
        $andi = $this->user('andi');
        $base = ['leave_type_id' => $sakit->id];

        $this->actingAs($andi)->post('/ajukan', $this->payload($base))
            ->assertSessionHasErrors('lampiran');

        $this->actingAs($andi)->post('/ajukan', $this->payload($base + [
            'lampiran' => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
        ]))->assertSessionHasErrors('lampiran');

        $this->actingAs($andi)->post('/ajukan', $this->payload($base + [
            'lampiran' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
        ]))->assertSessionHasErrors('lampiran');

        $this->assertSame(0, LeaveRequest::count());

        $this->actingAs($andi)->post('/ajukan', $this->payload($base + [
            'lampiran' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ]))->assertRedirect('/riwayat')->assertSessionHasNoErrors();

        $leave = LeaveRequest::firstOrFail();
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $leave->status);
        $this->assertNotNull($leave->lampiran_path);
        Storage::disk('local')->assertExists($leave->lampiran_path);
    }

    public function test_alur_lengkap_approve_saldo_dipotong_dan_dikembalikan_saat_override_reject(): void
    {
        $andi = $this->user('andi');
        $budi = $this->user('budi');
        $hrd = $this->user('hrd');
        $leave = $this->buatPengajuan('andi');

        $this->actingAs($budi)->post('/persetujuan/'.$leave->id, ['keputusan' => 'approve'])
            ->assertRedirect('/persetujuan')->assertSessionHasNoErrors();
        $leave->refresh();
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $leave->status);
        $this->assertSame(0, $this->saldo('andi')->terpakai);
        $audit1 = $this->auditStatus($leave);
        $this->assertSame($budi->id, $audit1->user_id);
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $audit1->old_values['status']);
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $audit1->new_values['status']);

        $this->actingAs($hrd)->post('/persetujuan/'.$leave->id, ['keputusan' => 'approve'])
            ->assertRedirect('/persetujuan')->assertSessionHasNoErrors();
        $leave->refresh();
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $leave->status);
        $this->assertSame($hrd->id, $leave->diproses_oleh);
        $this->assertSame(2, $this->saldo('andi')->terpakai);
        $audit2 = $this->auditStatus($leave);
        $this->assertSame($hrd->id, $audit2->user_id);
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $audit2->old_values['status']);
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $audit2->new_values['status']);

        // Pemohon tidak dapat membatalkan setelah APPROVED
        $this->actingAs($andi)->post('/riwayat/'.$leave->id.'/batal')
            ->assertSessionHasErrors('status');
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $leave->fresh()->status);
        $this->assertSame(2, $this->saldo('andi')->terpakai);

        // HRD override menolak pengajuan yang sudah APPROVED -> saldo dikembalikan
        $this->actingAs($hrd)->post('/persetujuan/'.$leave->id.'/override', [
            'keputusan' => 'reject',
            'alasan' => 'Salah input data cuti',
        ])->assertRedirect('/persetujuan')->assertSessionHasNoErrors();
        $leave->refresh();
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $leave->status);
        $this->assertSame('Salah input data cuti', $leave->catatan);
        $this->assertSame(0, $this->saldo('andi')->terpakai);
        $audit3 = $this->auditStatus($leave);
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $audit3->old_values['status']);
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $audit3->new_values['status']);
    }

    public function test_reject_di_tahap_atasan_dan_hrd_wajib_alasan_dan_saldo_tidak_berubah(): void
    {
        $budi = $this->user('budi');
        $hrd = $this->user('hrd');

        $leave = $this->buatPengajuan('andi');
        $this->actingAs($budi)->post('/persetujuan/'.$leave->id, ['keputusan' => 'reject'])
            ->assertSessionHasErrors('alasan');
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $leave->fresh()->status);

        $this->actingAs($budi)->post('/persetujuan/'.$leave->id, [
            'keputusan' => 'reject', 'alasan' => 'Jadwal tim padat',
        ])->assertSessionHasNoErrors();
        $leave->refresh();
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $leave->status);
        $this->assertSame('Jadwal tim padat', $leave->catatan);
        $this->assertSame($budi->id, $leave->diproses_oleh);
        $this->assertSame(0, $this->saldo('andi')->terpakai);
        $audit = $this->auditStatus($leave);
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $audit->old_values['status']);
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $audit->new_values['status']);

        $leave2 = $this->buatPengajuan('andi', [
            'mulai' => '2026-12-28', 'selesai' => '2026-12-29',
        ]);
        $this->actingAs($budi)->post('/persetujuan/'.$leave2->id, ['keputusan' => 'approve'])
            ->assertSessionHasNoErrors();
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $leave2->fresh()->status);

        $this->actingAs($hrd)->post('/persetujuan/'.$leave2->id, ['keputusan' => 'reject'])
            ->assertSessionHasErrors('alasan');
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $leave2->fresh()->status);

        $this->actingAs($hrd)->post('/persetujuan/'.$leave2->id, [
            'keputusan' => 'reject', 'alasan' => 'Tidak memenuhi syarat',
        ])->assertSessionHasNoErrors();
        $leave2->refresh();
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $leave2->status);
        $this->assertSame('Tidak memenuhi syarat', $leave2->catatan);
        $this->assertSame($hrd->id, $leave2->diproses_oleh);
        $this->assertSame(0, $this->saldo('andi')->terpakai);
        $audit2 = $this->auditStatus($leave2);
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $audit2->old_values['status']);
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $audit2->new_values['status']);
    }

    public function test_cancel_oleh_pemohon_hanya_selama_belum_approved_dan_cek_kepemilikan(): void
    {
        $andi = $this->user('andi');
        $dewi = $this->user('dewi');
        $budi = $this->user('budi');
        $hrd = $this->user('hrd');

        $leave = $this->buatPengajuan('andi');
        $this->actingAs($andi)->post('/riwayat/'.$leave->id.'/batal')
            ->assertRedirect('/riwayat')->assertSessionHasNoErrors();
        $leave->refresh();
        $this->assertSame(LeaveRequest::STATUS_CANCELLED, $leave->status);
        $this->assertNotNull($leave->dibatalkan_pada);
        $this->assertSame(0, $this->saldo('andi')->terpakai);
        $audit = $this->auditStatus($leave);
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $audit->old_values['status']);
        $this->assertSame(LeaveRequest::STATUS_CANCELLED, $audit->new_values['status']);

        $this->actingAs($andi)->post('/riwayat/'.$leave->id.'/batal')
            ->assertSessionHasErrors('status');

        $dewiLeave = $this->buatPengajuan('dewi');
        $this->actingAs($andi)->post('/riwayat/'.$dewiLeave->id.'/batal')->assertForbidden();
        $this->actingAs($budi)->post('/riwayat/'.$dewiLeave->id.'/batal')->assertForbidden();
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $dewiLeave->fresh()->status);

        $this->actingAs($budi)->post('/persetujuan/'.$dewiLeave->id, ['keputusan' => 'approve']);
        $this->actingAs($hrd)->post('/persetujuan/'.$dewiLeave->id, ['keputusan' => 'approve']);
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $dewiLeave->fresh()->status);
        $this->assertSame(2, $this->saldo('dewi')->terpakai);

        $this->actingAs($dewi)->post('/riwayat/'.$dewiLeave->id.'/batal')
            ->assertSessionHasErrors('status');
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $dewiLeave->fresh()->status);
        $this->assertSame(2, $this->saldo('dewi')->terpakai);

        // Pengajuan REJECTED juga tidak bisa dibatalkan
        $rejected = $this->buatPengajuan('andi', [
            'mulai' => '2026-12-28', 'selesai' => '2026-12-29',
        ]);
        $this->actingAs($budi)->post('/persetujuan/'.$rejected->id, [
            'keputusan' => 'reject', 'alasan' => 'Tidak disetujui',
        ]);
        $this->actingAs($andi)->post('/riwayat/'.$rejected->id.'/batal')
            ->assertSessionHasErrors('status');
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $rejected->fresh()->status);
    }

    public function test_override_hrd_wajib_alasan_dan_bisa_menyelesaikan_tahap_atasan(): void
    {
        $hrd = $this->user('hrd');
        $budi = $this->user('budi');

        $leave = $this->buatPengajuan('andi');
        $this->actingAs($hrd)->post('/persetujuan/'.$leave->id.'/override', [
            'keputusan' => 'approve',
        ])->assertSessionHasErrors('alasan');
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $leave->fresh()->status);
        $this->assertSame(0, $this->saldo('andi')->terpakai);

        $this->actingAs($hrd)->post('/persetujuan/'.$leave->id.'/override', [
            'keputusan' => 'approve',
            'alasan' => 'Atasan sedang dinas luar',
        ])->assertRedirect('/persetujuan')->assertSessionHasNoErrors();
        $leave->refresh();
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $leave->status);
        $this->assertSame('Atasan sedang dinas luar', $leave->catatan);
        $this->assertSame($hrd->id, $leave->diproses_oleh);
        $this->assertSame(2, $this->saldo('andi')->terpakai);
        $audit = $this->auditStatus($leave);
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $audit->old_values['status']);
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $audit->new_values['status']);

        // Override dari REJECTED atasan menjadi APPROVED
        $dewiLeave = $this->buatPengajuan('dewi');
        $this->actingAs($budi)->post('/persetujuan/'.$dewiLeave->id, [
            'keputusan' => 'reject', 'alasan' => 'Dokumen kurang',
        ]);
        $this->actingAs($hrd)->post('/persetujuan/'.$dewiLeave->id.'/override', [
            'keputusan' => 'approve', 'alasan' => 'Dokumen menyusul',
        ])->assertSessionHasNoErrors();
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $dewiLeave->fresh()->status);
        $this->assertSame(2, $this->saldo('dewi')->terpakai);
        $auditDewi = $this->auditStatus($dewiLeave);
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $auditDewi->old_values['status']);
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $auditDewi->new_values['status']);

        // HRD tidak bisa memproses normal pengajuan yang masih PENDING_ATASAN
        $masihAtasan = $this->buatPengajuan('dewi', [
            'mulai' => '2026-12-28', 'selesai' => '2026-12-29',
        ]);
        $this->actingAs($hrd)->post('/persetujuan/'.$masihAtasan->id, ['keputusan' => 'approve'])
            ->assertSessionHasErrors('status');
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $masihAtasan->fresh()->status);
        $this->assertSame(2, $this->saldo('dewi')->terpakai);

        // Override pada pengajuan CANCELLED ditolak
        $dibatalkan = $this->buatPengajuan('andi', [
            'mulai' => '2026-12-28', 'selesai' => '2026-12-29',
        ]);
        $this->actingAs($this->user('andi'))->post('/riwayat/'.$dibatalkan->id.'/batal');
        $this->actingAs($hrd)->post('/persetujuan/'.$dibatalkan->id.'/override', [
            'keputusan' => 'approve', 'alasan' => 'Coba override',
        ])->assertSessionHasErrors('status');
        $this->assertSame(LeaveRequest::STATUS_CANCELLED, $dibatalkan->fresh()->status);
    }

    public function test_transisi_tidak_sah_ditolak(): void
    {
        $budi = $this->user('budi');
        $hrd = $this->user('hrd');
        $leave = $this->buatPengajuan('andi');

        $this->actingAs($budi)->post('/persetujuan/'.$leave->id, ['keputusan' => 'approve'])
            ->assertSessionHasNoErrors();
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $leave->fresh()->status);

        $this->actingAs($budi)->post('/persetujuan/'.$leave->id, ['keputusan' => 'approve'])
            ->assertSessionHasErrors('status');
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $leave->fresh()->status);
        $this->assertSame(0, $this->saldo('andi')->terpakai);

        $this->actingAs($hrd)->post('/persetujuan/'.$leave->id, ['keputusan' => 'approve'])
            ->assertSessionHasNoErrors();
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $leave->fresh()->status);
        $this->assertSame(2, $this->saldo('andi')->terpakai);

        $this->actingAs($hrd)->post('/persetujuan/'.$leave->id, ['keputusan' => 'approve'])
            ->assertSessionHasErrors('status');
        $this->actingAs($hrd)->post('/persetujuan/'.$leave->id, [
            'keputusan' => 'reject', 'alasan' => 'Coba tolak ulang',
        ])->assertSessionHasErrors('status');

        $this->assertSame(LeaveRequest::STATUS_APPROVED, $leave->fresh()->status);
        $this->assertSame(2, $this->saldo('andi')->terpakai);
    }

    public function test_konkurensi_dua_persetujuan_bersamaan_tidak_memotong_dua_kali(): void
    {
        $budi = $this->user('budi');
        $hrd = $this->user('hrd');

        $this->saldo('andi')->update(['kuota' => 2]);

        $a = $this->buatPengajuan('andi', ['mulai' => '2026-12-21', 'selesai' => '2026-12-22']);
        $b = $this->buatPengajuan('andi', ['mulai' => '2026-12-28', 'selesai' => '2026-12-29']);

        $this->actingAs($budi)->post('/persetujuan/'.$a->id, ['keputusan' => 'approve']);
        $this->actingAs($budi)->post('/persetujuan/'.$b->id, ['keputusan' => 'approve']);
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $a->fresh()->status);
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $b->fresh()->status);
        $this->assertSame(0, $this->saldo('andi')->terpakai);

        $this->actingAs($hrd)->post('/persetujuan/'.$a->id, ['keputusan' => 'approve'])
            ->assertSessionHasNoErrors();
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $a->fresh()->status);
        $this->assertSame(2, $this->saldo('andi')->terpakai);

        // Persetujuan kedua gagal karena saldo sudah terpakai penuh, tidak memotong dua kali
        $this->actingAs($hrd)->post('/persetujuan/'.$b->id, ['keputusan' => 'approve'])
            ->assertSessionHasErrors('saldo');
        $this->assertSame(LeaveRequest::STATUS_PENDING_HRD, $b->fresh()->status);
        $this->assertSame(2, $this->saldo('andi')->terpakai);

        // Persetujuan ulang pengajuan yang sama juga tidak menambah potongan
        $this->actingAs($hrd)->post('/persetujuan/'.$a->id, ['keputusan' => 'approve'])
            ->assertSessionHasErrors('status');
        $this->assertSame(2, $this->saldo('andi')->terpakai);
    }

    public function test_batas_akses_inbox_dan_proses_persetujuan(): void
    {
        $andi = $this->user('andi');
        $dewi = $this->user('dewi');
        $tika = $this->user('tika');
        $budi = $this->user('budi');
        $wulan = $this->user('wulan');
        $hrd = $this->user('hrd');

        $andiLeave = $this->buatPengajuan('andi', ['alasan' => 'Keperluan Andi']);
        $tikaLeave = $this->buatPengajuan('tika', ['alasan' => 'Keperluan Tika']);

        // Inbox Atasan hanya memuat bawahan langsung
        $inboxBudi = $this->actingAs($budi)->get('/persetujuan');
        $inboxBudi->assertOk()
            ->assertSee('Keperluan Andi')
            ->assertDontSee('Keperluan Tika');
        $inboxBudi->assertViewHas('pengajuan', fn ($c) => $c->count() === 1);

        // Atasan tidak bisa memproses bawahan tim lain atau atasan lain
        $this->actingAs($budi)->post('/persetujuan/'.$tikaLeave->id, ['keputusan' => 'approve'])
            ->assertForbidden();
        $this->actingAs($wulan)->post('/persetujuan/'.$andiLeave->id, ['keputusan' => 'approve'])
            ->assertForbidden();
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $tikaLeave->fresh()->status);
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $andiLeave->fresh()->status);

        // Karyawan tidak boleh mengakses persetujuan/override
        $this->actingAs($andi)->get('/persetujuan')->assertForbidden();
        $this->actingAs($andi)->post('/persetujuan/'.$andiLeave->id, ['keputusan' => 'approve'])
            ->assertForbidden();
        $this->actingAs($budi)->post('/persetujuan/'.$andiLeave->id.'/override', [
            'keputusan' => 'approve', 'alasan' => 'Coba override',
        ])->assertForbidden();

        // HRD melihat inbox PENDING_HRD dan daftar override
        $this->actingAs($budi)->post('/persetujuan/'.$andiLeave->id, ['keputusan' => 'approve'])
            ->assertSessionHasNoErrors();
        $inboxHrd = $this->actingAs($hrd)->get('/persetujuan');
        $inboxHrd->assertOk()->assertSee('Keperluan Andi');
        $inboxHrd->assertViewHas('pending', fn ($c) => $c->count() === 1);
        $inboxHrd->assertViewHas('override', fn ($c) => $c->count() >= 1);

        // HRD tetap tidak bisa mengajukan cuti
        $this->actingAs($hrd)->get('/ajukan')->assertForbidden();
        $this->actingAs($hrd)->get('/riwayat')->assertForbidden();
    }

    public function test_halaman_form_pengajuan_dan_riwayat_pribadi(): void
    {
        $andi = $this->user('andi');

        $this->actingAs($andi)->get('/ajukan')
            ->assertOk()
            ->assertSee('Ajukan Cuti')
            ->assertSee('Tahunan');

        $this->buatPengajuan('andi', ['alasan' => 'Liburan keluarga']);

        $this->actingAs($andi)->get('/riwayat')
            ->assertOk()
            ->assertSee('Liburan keluarga')
            ->assertSee('PENDING_ATASAN')
            ->assertSee('Batalkan');
    }

    public function test_tanpa_login_diarahkan_ke_halaman_login(): void
    {
        foreach ([
            ['GET', '/ajukan'],
            ['GET', '/riwayat'],
            ['GET', '/persetujuan'],
            ['POST', '/ajukan'],
            ['POST', '/riwayat/1/batal'],
            ['POST', '/persetujuan/1'],
            ['POST', '/persetujuan/1/override'],
        ] as [$method, $uri]) {
            $this->call($method, $uri)->assertRedirect('/login');
        }
    }
}
