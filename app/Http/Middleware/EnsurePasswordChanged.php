<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pengguna dengan kata sandi awal (nomor HP) wajib menggantinya sebelum membuka halaman lain. */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password && !$request->routeIs('password.*', 'logout')) {
            return redirect()->route('password.edit')
                ->with('warning', 'Demi keamanan, ganti kata sandi awal Anda terlebih dahulu.');
        }

        return $next($request);
    }
}
