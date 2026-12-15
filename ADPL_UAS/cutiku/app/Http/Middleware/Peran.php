<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** RBAC: Route::middleware(Peran::class.':hrd,atasan') */
class Peran
{
    public function handle(Request $r, Closure $next, ...$roles)
    {
        $u = $r->user();
        if (!$u->aktif) { Auth::logout(); return redirect('/login'); }
        abort_unless(in_array($u->role, $roles), 403, 'Anda tidak memiliki akses ke halaman ini.');
        return $next($r);
    }
}
