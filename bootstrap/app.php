<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => CheckRole::class,
            'password.changed' => EnsurePasswordChanged::class,
        ]);
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Login diblokir sementara karena terlalu banyak percobaan: kembali ke form login
        // dengan pesan yang jelas, bukan halaman "429 Too Many Requests" polos.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('login') && !$request->expectsJson()) {
                $seconds = (int) ($e->getHeaders()['Retry-After'] ?? 60);

                return redirect()->route('login')
                    ->withErrors(['login' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik."])
                    ->onlyInput('login');
            }
        });
    })
    ->create();
