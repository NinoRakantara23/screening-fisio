<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar untuk semua respons web:
 * - X-Frame-Options       : halaman tidak bisa disisipkan (iframe) di situs lain (anti-clickjacking).
 * - X-Content-Type-Options: browser tidak menebak-nebak jenis file (mis. gambar dianggap script).
 * - Referrer-Policy       : alamat lengkap halaman tidak dibocorkan ke situs lain.
 * - Permissions-Policy    : kamera, mikrofon, dan lokasi tidak dipakai aplikasi ini.
 * - X-Powered-By dihapus  : versi PHP tidak diumumkan ke publik.
 * - Cache-Control no-store: halaman tidak disimpan di cache browser (aman setelah Logout).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->remove('X-Powered-By');

        // Halaman HTML dan respons untuk pengguna yang login tidak boleh disimpan browser,
        // supaya setelah Logout tombol Back tidak menampilkan salinan halaman lama.
        $isHtml = str_contains((string) $response->headers->get('Content-Type'), 'text/html');
        if ($isHtml || $request->user()) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        if (function_exists('header_remove') && !headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
