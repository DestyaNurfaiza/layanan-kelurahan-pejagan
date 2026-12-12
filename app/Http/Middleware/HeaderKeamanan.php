<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk setiap halaman:
 *  - Content-Security-Policy dengan nonce: skrip sisipan (XSS) yang tidak punya nonce tidak akan dijalankan browser,
 *  - X-Frame-Options / frame-ancestors: situs tidak bisa dimasukkan ke <iframe> situs lain (clickjacking),
 *  - X-Content-Type-Options: browser tidak menebak-nebak jenis file (MIME sniffing),
 *  - Referrer-Policy, Permissions-Policy, Cross-Origin-Opener-Policy,
 *  - Strict-Transport-Security saat memakai https.
 */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(18));
        app()->instance('csp-nonce', $nonce);
        Vite::useCspNonce($nonce);

        $response = $next($request);

        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }
        $h = $response->headers;
        $h->remove('X-Powered-By');
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        if (!$h->has('Referrer-Policy')) $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');
        $h->set('X-Permitted-Cross-Domain-Policies', 'none');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // CSP hanya untuk halaman HTML (berkas PDF/gambar tidak diberi CSP supaya penampil PDF browser tetap jalan)
        $html = str_contains((string) $h->get('Content-Type', 'text/html'), 'text/html');
        if ($html && config('kelurahan.csp_aktif') && !$h->has('Content-Security-Policy')) {
            $cdn = config('kelurahan.tailwind_cdn') ? ' https://cdn.tailwindcss.com' : '';
            $storageOrigin = '';
            if (config('services.supabase.storage_enabled')) {
                $url = (string) config('services.supabase.url');
                if (filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https') {
                    $storageOrigin = ' https://'.parse_url($url, PHP_URL_HOST);
                }
            }
            $csp = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'{$cdn}",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
                "font-src 'self' https://fonts.gstatic.com data:",
                "img-src 'self' data: blob: https://*.googleusercontent.com https://i.ytimg.com{$storageOrigin}",
                "media-src 'self' blob:{$storageOrigin}",
                "connect-src 'self'{$storageOrigin}",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self' https://accounts.google.com",
                "frame-src https://www.google.com https://maps.google.com https://www.youtube-nocookie.com https://player.vimeo.com",
                "frame-ancestors 'none'",
            ]);
            $h->set(config('kelurahan.csp_report_only') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy', $csp);
        }

        return $response;
    }
}
