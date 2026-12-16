<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public static function akunLoginProvider(): array
    {
        return [
            'karyawan' => ['andi', 'Sisa cuti tahunan'],
            'atasan' => ['budi', 'Menunggu keputusan Anda'],
            'hrd' => ['hrd', 'Karyawan aktif'],
        ];
    }

    #[DataProvider('akunLoginProvider')]
    public function test_login_sukses_diarahkan_ke_dashboard_sesuai_peran(string $username, string $penandaDashboard): void
    {
        $response = $this->post('/login', ['username' => $username, 'password' => 'password']);

        $response->assertRedirect('/dashboard');
        $user = User::where('username', $username)->firstOrFail();
        $this->assertAuthenticatedAs($user);

        $this->assertNotSame('password', $user->password);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertContains(password_get_info($user->password)['algoName'], ['bcrypt', 'argon2i', 'argon2id']);

        $page = $this->get('/dashboard');
        $page->assertOk();
        $page->assertSee($penandaDashboard);
        if ($username === 'hrd') {
            $page->assertDontSee('Sisa cuti tahunan');
        }
        if ($username === 'karyawan') {
            $page->assertDontSee('Menunggu keputusan Anda');
        }
    }

    public function test_login_lima_kali_gagal_mengunci_sementara_lalu_pulih_setelah_15_menit(): void
    {
        $user = User::where('username', 'andi')->firstOrFail();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'andi', 'password' => 'salah'])
                ->assertSessionHasErrors();
            $this->assertGuest();
        }

        $user->refresh();
        $this->assertTrue($user->aktif);
        $this->assertNotNull($user->terkunci_sampai);
        $this->assertTrue($user->terkunci_sampai->isFuture());

        $this->post('/login', ['username' => 'andi', 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->travel(16)->minutes();

        $this->post('/login', ['username' => 'andi', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertNull($user->terkunci_sampai);
        $this->assertSame(0, $user->percobaan_gagal);
    }

    public function test_akun_nonaktif_ditolak_saat_login(): void
    {
        $user = User::where('username', 'andi')->firstOrFail();
        $user->update(['aktif' => false]);

        $this->post('/login', ['username' => 'andi', 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_akun_dinonaktifkan_saat_sesi_berjalan_dikeluarkan_dari_semua_route(): void
    {
        $user = User::where('username', 'andi')->firstOrFail();
        $this->actingAs($user);

        $user->update(['aktif' => false]);

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_menu_profil_dashboard_memiliki_tombol_logout(): void
    {
        $res = $this->actingAs(User::where('username', 'andi')->firstOrFail())->get('/dashboard');
        $res->assertOk()
            ->assertSee('class="usr-menu"', false)
            ->assertSee('action="/logout"', false)
            ->assertSee('Keluar')
            ->assertSee('/profil', false);
    }

    public function test_logout_mengakhiri_sesi_dan_mengembalikan_ke_login(): void
    {
        $this->actingAs(User::where('username', 'andi')->firstOrFail());

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_ganti_password_memverifikasi_password_lama_dan_menyimpan_hash_baru(): void
    {
        $user = User::where('username', 'andi')->firstOrFail();
        $this->actingAs($user);

        $this->get('/password')->assertOk()->assertSee('Ubah Password');

        $this->post('/password', [
            'password_lama' => 'salah',
            'password_baru' => 'PasswordBaru123',
            'password_baru_confirmation' => 'PasswordBaru123',
        ])->assertSessionHasErrors('password_lama');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->post('/password', [
            'password_lama' => 'password',
            'password_baru' => 'PasswordBaru123',
            'password_baru_confirmation' => 'beda',
        ])->assertSessionHasErrors('password_baru');

        $this->post('/password', [
            'password_lama' => 'password',
            'password_baru' => 'PasswordBaru123',
            'password_baru_confirmation' => 'PasswordBaru123',
        ])->assertRedirect('/dashboard');

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertNotSame('PasswordBaru123', $user->password);
        $this->assertTrue(Hash::check('PasswordBaru123', $user->password));

        $this->post('/logout');
        $this->post('/login', ['username' => 'andi', 'password' => 'password'])
            ->assertSessionHasErrors();
        $this->assertGuest();

        $this->post('/login', ['username' => 'andi', 'password' => 'PasswordBaru123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_profil_menampilkan_saldo_dari_leave_balances(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_KARYAWAN]);
        $employee = Employee::factory()->create(['user_id' => $user->id, 'manager_id' => null]);
        $jenis = LeaveType::where('nama', 'Tahunan')->firstOrFail();
        LeaveBalance::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $jenis->id,
            'tahun' => now()->year,
            'kuota' => 12,
            'terpakai' => 3,
            'dalam_proses' => 0,
        ]);

        $res = $this->actingAs($user)->get('/profil');
        $res->assertOk()
            ->assertSee('Tahunan')
            ->assertDontSee('Saldo belum tersedia');
        $res->assertViewHas('saldo', fn ($s) => $s->count() === 1 && $s->first()->sisa() === 9);
    }

    public function test_hrd_reset_password_membuka_kunci_dan_mewajibkan_ganti_password(): void
    {
        $hrd = User::where('username', 'hrd')->firstOrFail();
        $dewi = User::where('username', 'dewi')->firstOrFail();
        $employee = $dewi->employee;

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'dewi', 'password' => 'salah']);
        }
        $this->assertNotNull($dewi->fresh()->terkunci_sampai);

        $this->actingAs($hrd);
        $response = $this->post('/admin/employees/'.$employee->id.'/reset-password');

        $response->assertRedirect('/employees/'.$employee->id);
        $response->assertSessionHas('password_sementara');
        $temp = session('password_sementara');

        $dewi->refresh();
        $this->assertTrue($dewi->must_change_password);
        $this->assertNull($dewi->terkunci_sampai);
        $this->assertSame(0, $dewi->percobaan_gagal);
        $this->assertNotSame($temp, $dewi->password);
        $this->assertTrue(Hash::check($temp, $dewi->password));

        $this->get('/employees/'.$employee->id)->assertOk()->assertSee($temp);
        $this->get('/employees/'.$employee->id)->assertDontSee($temp);

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['username' => 'dewi', 'password' => 'password'])
            ->assertSessionHasErrors();
        $this->assertGuest();

        $this->post('/login', ['username' => 'dewi', 'password' => $temp])
            ->assertRedirect('/password');
        $this->assertAuthenticatedAs($dewi);

        $this->get('/dashboard')->assertRedirect('/password');
        $this->get('/password')->assertOk()->assertSee('wajib');

        $this->post('/password', [
            'password_lama' => $temp,
            'password_baru' => 'PasswordBaru123',
            'password_baru_confirmation' => 'PasswordBaru123',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk();
        $dewi->refresh();
        $this->assertFalse($dewi->must_change_password);
        $this->assertTrue(Hash::check('PasswordBaru123', $dewi->password));
    }
}
