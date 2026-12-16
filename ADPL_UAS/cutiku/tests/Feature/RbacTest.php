<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EmployeeAccess;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function resolveUri(string $uri): string
    {
        return preg_replace_callback('/@(\w+)/', function ($m) {
            return (string) $this->user($m[1])->employee->id;
        }, $uri);
    }

    public function test_can_access_employee_hanya_diri_atasan_langsung_atau_hrd(): void
    {
        $andi = $this->user('andi');
        $dewi = $this->user('dewi');
        $budi = $this->user('budi');
        $wulan = $this->user('wulan');
        $hrd = $this->user('hrd');
        $tika = $this->user('tika');

        $this->assertTrue(EmployeeAccess::can_access_employee($andi, $andi->employee->id));
        $this->assertFalse(EmployeeAccess::can_access_employee($andi, $dewi->employee->id));
        $this->assertFalse(EmployeeAccess::can_access_employee($andi, $budi->employee->id));

        $this->assertTrue(EmployeeAccess::can_access_employee($budi, $andi->employee->id));
        $this->assertTrue(EmployeeAccess::can_access_employee($budi, $dewi->employee->id));
        $this->assertTrue(EmployeeAccess::can_access_employee($budi, $budi->employee->id));
        $this->assertFalse(EmployeeAccess::can_access_employee($budi, $tika->employee->id));
        $this->assertFalse(EmployeeAccess::can_access_employee($wulan, $andi->employee->id));

        $this->assertTrue(EmployeeAccess::can_access_employee($hrd, $tika->employee->id));
        $this->assertTrue(EmployeeAccess::can_access_employee($hrd, $andi->employee->id));
        $this->assertFalse(EmployeeAccess::can_access_employee($hrd, 999999));
        $this->assertFalse(EmployeeAccess::can_access_employee(null, $andi->employee->id));

        $tanpaEmployee = User::factory()->create(['role' => User::ROLE_KARYAWAN]);
        $this->assertFalse(EmployeeAccess::can_access_employee($tanpaEmployee, $andi->employee->id));
    }

    public static function matriksAksesProvider(): array
    {
        return [
            'karyawan dashboard' => ['andi', 'GET', '/dashboard', 200],
            'atasan dashboard' => ['budi', 'GET', '/dashboard', 200],
            'hrd dashboard' => ['hrd', 'GET', '/dashboard', 200],

            'karyawan profil' => ['andi', 'GET', '/profil', 200],
            'atasan profil' => ['budi', 'GET', '/profil', 200],
            'hrd profil' => ['hrd', 'GET', '/profil', 200],

            'karyawan ubah password' => ['andi', 'GET', '/password', 200],
            'atasan ubah password' => ['budi', 'GET', '/password', 200],
            'hrd ubah password' => ['hrd', 'GET', '/password', 200],

            'karyawan ajukan' => ['andi', 'GET', '/ajukan', 200],
            'atasan ajukan' => ['budi', 'GET', '/ajukan', 200],
            'hrd ajukan' => ['hrd', 'GET', '/ajukan', 403],

            'karyawan riwayat' => ['andi', 'GET', '/riwayat', 200],
            'atasan riwayat' => ['budi', 'GET', '/riwayat', 200],
            'hrd riwayat' => ['hrd', 'GET', '/riwayat', 403],

            'karyawan persetujuan' => ['andi', 'GET', '/persetujuan', 403],
            'atasan persetujuan' => ['budi', 'GET', '/persetujuan', 200],
            'hrd persetujuan' => ['hrd', 'GET', '/persetujuan', 200],

            'karyawan kalender' => ['andi', 'GET', '/kalender', 403],
            'atasan kalender' => ['budi', 'GET', '/kalender', 200],
            'hrd kalender' => ['hrd', 'GET', '/kalender', 403],

            'karyawan laporan' => ['andi', 'GET', '/laporan', 403],
            'atasan laporan' => ['budi', 'GET', '/laporan', 403],
            'hrd laporan' => ['hrd', 'GET', '/laporan', 200],

            'karyawan admin karyawan' => ['andi', 'GET', '/admin/karyawan', 403],
            'atasan admin karyawan' => ['budi', 'GET', '/admin/karyawan', 403],
            'hrd admin karyawan' => ['hrd', 'GET', '/admin/karyawan', 200],

            'karyawan admin jenis' => ['andi', 'GET', '/admin/jenis', 403],
            'atasan admin jenis' => ['budi', 'GET', '/admin/jenis', 403],
            'hrd admin jenis' => ['hrd', 'GET', '/admin/jenis', 200],

            'karyawan detail diri sendiri' => ['andi', 'GET', '/employees/@andi', 200],
            'karyawan detail rekan' => ['andi', 'GET', '/employees/@dewi', 403],
            'karyawan detail atasan' => ['andi', 'GET', '/employees/@budi', 403],
            'atasan detail bawahan' => ['budi', 'GET', '/employees/@dewi', 200],
            'atasan detail atasan lain' => ['budi', 'GET', '/employees/@wulan', 403],
            'atasan detail bawahan orang lain' => ['budi', 'GET', '/employees/@tika', 403],
            'hrd detail karyawan' => ['hrd', 'GET', '/employees/@tika', 200],

            'karyawan reset password' => ['andi', 'POST', '/admin/employees/@dewi/reset-password', 403],
            'atasan reset password' => ['budi', 'POST', '/admin/employees/@dewi/reset-password', 403],
            'hrd reset password' => ['hrd', 'POST', '/admin/employees/@dewi/reset-password', 302],

            'karyawan ajukan cuti post' => ['andi', 'POST', '/ajukan', 302],
            'atasan ajukan cuti post' => ['budi', 'POST', '/ajukan', 302],
            'hrd ajukan cuti post' => ['hrd', 'POST', '/ajukan', 403],
        ];
    }

    #[DataProvider('matriksAksesProvider')]
    public function test_matriks_akses_setiap_peran_ke_endpoint_penting(string $username, string $method, string $uri, int $expected): void
    {
        $this->actingAs($this->user($username));

        $response = $this->call($method, $this->resolveUri($uri));

        $this->assertSame($expected, $response->getStatusCode(), "{$username} {$method} {$uri}");
    }

    public static function endpointTerlindungiProvider(): array
    {
        return [
            'dashboard' => ['GET', '/dashboard'],
            'profil' => ['GET', '/profil'],
            'ubah password' => ['GET', '/password'],
            'detail karyawan' => ['GET', '/employees/@andi'],
            'ajukan' => ['GET', '/ajukan'],
            'riwayat' => ['GET', '/riwayat'],
            'persetujuan' => ['GET', '/persetujuan'],
            'kalender' => ['GET', '/kalender'],
            'laporan' => ['GET', '/laporan'],
            'admin karyawan' => ['GET', '/admin/karyawan'],
            'admin jenis' => ['GET', '/admin/jenis'],
            'logout' => ['POST', '/logout'],
            'simpan password' => ['POST', '/password'],
            'kirim pengajuan' => ['POST', '/ajukan'],
            'proses persetujuan' => ['POST', '/persetujuan/1'],
            'reset password' => ['POST', '/admin/employees/@andi/reset-password'],
        ];
    }

    #[DataProvider('endpointTerlindungiProvider')]
    public function test_tanpa_login_diarahkan_ke_halaman_login(string $method, string $uri): void
    {
        $response = $this->call($method, $this->resolveUri($uri));

        $response->assertRedirect('/login');
    }

    public function test_manipulasi_id_di_url_ditolak_403(): void
    {
        $andi = $this->user('andi');
        $dewi = $this->user('dewi');
        $budi = $this->user('budi');
        $wulan = $this->user('wulan');
        $tika = $this->user('tika');

        $this->actingAs($andi);
        $this->get('/employees/'.$andi->employee->id)->assertOk();
        $this->get('/employees/'.$dewi->employee->id)->assertForbidden();
        $this->get('/employees/'.$budi->employee->id)->assertForbidden();
        $this->post('/admin/employees/'.$dewi->employee->id.'/reset-password')->assertForbidden();
        $this->assertFalse($dewi->fresh()->must_change_password);

        $this->actingAs($budi);
        $this->get('/employees/'.$andi->employee->id)->assertOk();
        $this->get('/employees/'.$tika->employee->id)->assertForbidden();
        $this->get('/employees/'.$wulan->employee->id)->assertForbidden();
        $this->post('/admin/employees/'.$tika->employee->id.'/reset-password')->assertForbidden();

        $this->actingAs($this->user('hrd'));
        $this->get('/employees/'.$dewi->employee->id)->assertOk();
        $this->post('/admin/employees/'.$tika->employee->id.'/reset-password')
            ->assertRedirect('/employees/'.$tika->employee->id);
    }
}
