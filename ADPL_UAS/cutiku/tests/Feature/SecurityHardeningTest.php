<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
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

    public function test_header_keamanan_ada_pada_respons(): void
    {
        $res = $this->get('/login');
        $res->assertOk();
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('X-Frame-Options', 'DENY');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $res->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $csp = $res->baseResponse->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);

        $notFound = $this->get('/tidak-ada');
        $notFound->assertNotFound()->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_cookie_sesi_memakai_http_only_dan_same_site_lax(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));

        $res = $this->get('/login');
        $cookie = $res->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_post_tanpa_token_csrf_ditolak_419(): void
    {
        $this->app['env'] = 'local';

        $this->post('/login', ['username' => 'andi', 'password' => 'password'])
            ->assertStatus(419);
    }

    public function test_form_penting_memiliki_token_csrf_dan_post_dengan_token_diterima(): void
    {
        $this->get('/login')->assertOk()->assertSee('name="_token"', false);

        $andi = $this->user('andi');
        foreach (['/dashboard', '/ajukan', '/absensi', '/password', '/riwayat'] as $uri) {
            $this->actingAs($andi)->get($uri)->assertOk()->assertSee('name="_token"', false);
        }
    }

    public function test_post_dengan_token_csrf_diterima(): void
    {
        $this->app['env'] = 'local';
        $page = $this->get('/login');
        $page->assertOk();
        preg_match('/name="_token" value="([^"]+)"/', $page->getContent(), $m);
        $token = $m[1] ?? '';
        $this->assertNotEmpty($token);

        $this->post('/login', [
            '_token' => $token,
            'username' => 'andi',
            'password' => 'password',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_output_pengguna_di_escape_untuk_mencegah_xss(): void
    {
        $andi = $this->user('andi');
        $jenis = LeaveType::where('nama', 'Tahunan')->firstOrFail();
        LeaveRequest::create([
            'employee_id' => $andi->employee->id,
            'leave_type_id' => $jenis->id,
            'mulai' => '2026-12-21',
            'selesai' => '2026-12-22',
            'jumlah_hari' => 2,
            'alasan' => '<script>alert("xss")</script>',
            'status' => LeaveRequest::STATUS_PENDING_ATASAN,
        ]);

        $res = $this->actingAs($andi)->get('/riwayat');
        $res->assertOk();
        $res->assertDontSee('<script>alert("xss")</script>', false);
        $res->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_pencarian_memakai_query_terparameterisasi(): void
    {
        $res = $this->actingAs($this->user('hrd'))
            ->get('/admin/karyawan?q='.urlencode("' OR 1=1 --"));

        $res->assertOk();
        $res->assertViewHas('employees', fn ($p) => $p->total() === 0);
    }

    public function test_upload_file_berbahaya_ditolak_dan_tidak_disimpan(): void
    {
        Storage::fake('local');
        $sakit = LeaveType::where('nama', 'Sakit')->firstOrFail();

        $res = $this->actingAs($this->user('andi'))->post('/ajukan', [
            'leave_type_id' => $sakit->id,
            'mulai' => '2026-12-21',
            'selesai' => '2026-12-22',
            'alasan' => 'Sakit',
            'lampiran' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ]);

        $res->assertSessionHasErrors('lampiran');
        $this->assertSame(0, LeaveRequest::count());
        $this->assertSame([], Storage::disk('local')->allFiles('lampiran'));
    }

    public function test_idor_endpoint_berbasis_id_karyawan_dan_pengajuan(): void
    {
        $andi = $this->user('andi');
        $budi = $this->user('budi');
        $dewi = $this->user('dewi');
        $tika = $this->user('tika');

        // Karyawan ditolak membuka data rekan dan endpoint HRD berbasis id
        $this->actingAs($andi)->get('/employees/'.$dewi->employee->id)->assertForbidden();
        $this->actingAs($andi)->get('/admin/karyawan/'.$dewi->employee->id.'/edit')->assertForbidden();
        $this->actingAs($andi)->put('/admin/karyawan/'.$dewi->employee->id, [])->assertForbidden();
        $this->actingAs($andi)->post('/admin/karyawan/'.$dewi->employee->id.'/toggle')->assertForbidden();

        // Atasan ditolak membuka bawahan tim lain dan endpoint HRD berbasis id
        $this->actingAs($budi)->get('/employees/'.$tika->employee->id)->assertForbidden();
        $this->actingAs($budi)->get('/admin/karyawan/'.$tika->employee->id.'/edit')->assertForbidden();
        $this->actingAs($budi)->put('/admin/karyawan/'.$tika->employee->id, [])->assertForbidden();
        $this->actingAs($budi)->post('/admin/karyawan/'.$tika->employee->id.'/toggle')->assertForbidden();

        // Pembatalan pengajuan milik orang lain ditolak
        $jenis = LeaveType::where('nama', 'Tahunan')->firstOrFail();
        $leaveDewi = LeaveRequest::create([
            'employee_id' => $dewi->employee->id,
            'leave_type_id' => $jenis->id,
            'mulai' => '2026-12-21',
            'selesai' => '2026-12-22',
            'jumlah_hari' => 2,
            'alasan' => 'Milik Dewi',
            'status' => LeaveRequest::STATUS_PENDING_ATASAN,
        ]);
        $this->actingAs($andi)->post('/riwayat/'.$leaveDewi->id.'/batal')->assertForbidden();
        $this->assertSame(LeaveRequest::STATUS_PENDING_ATASAN, $leaveDewi->fresh()->status);

        // HRD tetap dapat mengakses endpoint global
        $this->actingAs($this->user('hrd'))->get('/admin/karyawan/'.$dewi->employee->id.'/edit')->assertOk();
        $this->actingAs($this->user('hrd'))->get('/employees/'.$tika->employee->id)->assertOk();
    }

    public function test_navbar_menyesuaikan_peran(): void
    {
        $this->actingAs($this->user('andi'))->get('/dashboard')->assertOk()
            ->assertSee('/ajukan', false)
            ->assertSee('/riwayat', false)
            ->assertDontSee('/admin/karyawan', false)
            ->assertDontSee('/absensi/tim', false)
            ->assertDontSee('/laporan', false);

        $this->actingAs($this->user('budi'))->get('/dashboard')->assertOk()
            ->assertSee('/persetujuan', false)
            ->assertSee('/absensi/tim', false)
            ->assertDontSee('/admin/karyawan', false);

        $this->actingAs($this->user('hrd'))->get('/dashboard')->assertOk()
            ->assertSee('/admin/karyawan', false)
            ->assertSee('/laporan', false)
            ->assertDontSee('/ajukan', false)
            ->assertDontSee('/riwayat', false);
    }

    public function test_halaman_error_403_404_500(): void
    {
        $this->actingAs($this->user('andi'))->get('/admin/karyawan')
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('Akses Ditolak');

        $this->get('/halaman-tidak-ada')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Halaman Tidak Ditemukan');

        $html = view('errors.500')->render();
        $this->assertStringContainsString('500', $html);
        $this->assertStringContainsString('Terjadi Kesalahan Server', $html);
    }

    public function test_layout_responsif_dan_state_loading_tersedia(): void
    {
        $this->actingAs($this->user('andi'))->get('/dashboard')
            ->assertOk()
            ->assertSee('css/cutiku.css', false)
            ->assertSee('js/cutiku.js', false);

        $this->assertFileExists(public_path('js/cutiku.js'));
        $this->assertStringContainsString('Memproses...', file_get_contents(public_path('js/cutiku.js')));
        $this->assertStringContainsString('@media(max-width:800px)', file_get_contents(public_path('css/cutiku.css')));
    }
}
