<?php

use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\CanonicalHost;
use App\Http\Middleware\KhususTamu;
use App\Http\Middleware\WajibLogin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        if (getenv('VERCEL') === '1') {
            $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);
        }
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

        // Terima domain utama dan host resmi deployment ini, tanpa wildcard seluruh Vercel.
        $middleware->trustHosts(at: function () {
            $hosts = array_merge(
                [parse_url((string) config('app.url'), PHP_URL_HOST)],
                (array) config('deployment.trusted_hosts', []),
            );
            $hosts = array_filter(array_map(fn ($host) => trim((string) $host), $hosts),
                fn ($host) => $host !== '' && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME));

            return array_map(fn ($host) => '^'.preg_quote($host).'$', array_unique($hosts));
        }, subdomains: false);
        $middleware->append(CanonicalHost::class);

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

// Hanya direktori sementara yang dapat ditulis di Vercel. Data permanen ada di Supabase.
if (getenv('VERCEL') === '1') {
    $storage = sys_get_temp_dir().'/layanan-kelurahan';
    foreach (['framework/cache/data', 'framework/sessions', 'framework/views', 'logs', 'app/private/berkas'] as $folder) {
        $path = $storage.'/'.$folder;
        if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
            throw new RuntimeException('Direktori sementara aplikasi tidak tersedia.');
        }
    }
    $app->useStoragePath($storage);
}

return $app;
