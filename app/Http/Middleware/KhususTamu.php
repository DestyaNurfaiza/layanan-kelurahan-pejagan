<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halaman tamu (login, daftar, lupa sandi): kalau sudah login, langsung ke dasbor. */
class KhususTamu
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($u = pengguna()) {
            return redirect(url(halaman_awal($u)));
        }
        return $next($request);
    }
}
