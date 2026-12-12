<?php

use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\KhususTamu;
use App\Http\Middleware\WajibLogin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'peran' => WajibLogin::class,
            'tamu'  => KhususTamu::class,
        ]);

        // Header keamanan (CSP, anti-clickjacking, dll.) untuk semua halaman web
        $middleware->web(append: [HeaderKeamanan::class, 'throttle:umum']);

        // Logika lama memperlakukan isian kosong sebagai "" (bukan null) -> pertahankan
        $middleware->remove(\Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class);
        // Kata sandi tidak di-trim (spasi di awal/akhir tetap bagian dari kata sandi)
        $middleware->trimStrings(except: ['password', 'password_confirm', 'password_lama']);

        // Hanya menerima Host yang sama dengan APP_URL (mencegah Host header injection
        // pada tautan reset kata sandi). Aktif saat APP_ENV=production.
        $middleware->trustHosts();

        // Cookie sesi & CSRF dienkripsi (bawaan). Token CSRF wajib di semua form POST (bawaan web).
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Token CSRF kedaluwarsa / tidak cocok (sama seperti cek_csrf() versi lama)
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }
            catat_keamanan('Token CSRF tidak valid / kedaluwarsa');
            flash('error', 'Sesi formulir sudah kedaluwarsa. Silakan coba lagi.');
            $asal = (string) $request->headers->get('referer', '');
            $akar = rtrim(url('/'), '/') . '/';
            return redirect(str_starts_with($asal, $akar) ? $asal : url('login'));
        });
    })->create();
