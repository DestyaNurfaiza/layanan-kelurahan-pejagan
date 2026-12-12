<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!app()->isProduction() || config('deployment.environment') === 'preview') {
            return $next($request);
        }

        $url = rtrim((string) config('app.url'), '/');
        $host = parse_url($url, PHP_URL_HOST);
        // TrustHosts berjalan sebelum middleware ini dan menolak host yang tidak terdaftar.
        if ($host && strcasecmp($request->getHost(), $host) !== 0) {
            // Alihkan sebelum sesi dibuat, sehingga cookie dan callback Google selalu satu host.
            if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                return redirect()->away($url.$request->getRequestUri(), 302);
            }
            abort(400, 'Gunakan alamat utama aplikasi untuk mengirim formulir.');
        }

        return $next($request);
    }
}
