<?php

use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\RoleRequired;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['role_required' => RoleRequired::class]);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [EnsureAccountReady::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
