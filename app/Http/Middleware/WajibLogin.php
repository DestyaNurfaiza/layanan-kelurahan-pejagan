<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengganti wajib_login() / wajib_admin() versi lama.
 * Pemakaian di route: ->middleware('peran')          (asal sudah masuk)
 *                     ->middleware('peran:warga')    (khusus warga)
 *                     ->middleware('peran:pegawai')  (pegawai & admin)
 *                     ->middleware('peran:admin')    (khusus admin)
 */
class WajibLogin
{
    public function handle(Request $request, Closure $next, ?string $peran = null): Response
    {
        $u = pengguna();
        if (!$u) {
            // Ingat halaman yang dituju, supaya setelah masuk langsung kembali ke sana
            if ($request->isMethod('GET')) {
                session(['setelah_login' => $request->fullUrl()]);
            }
            flash('info', 'Silakan masuk terlebih dahulu.');
            return redirect(url('login' . (in_array($peran, ['pegawai', 'admin', 'rtrw'], true) ? '?peran=pegawai' : '')));
        }

        if ($peran === 'warga' && $u['role'] !== 'warga') {
            return redirect(url(halaman_awal($u)));
        }
        if ($peran === 'rtrw' && !is_rtrw($u)) {
            catat_keamanan('Pengguna non-RT/RW mencoba membuka halaman RT/RW');
            return redirect(url(halaman_awal($u)));
        }
        if (in_array($peran, ['pegawai', 'admin'], true) && !is_pegawai($u)) {
            catat_keamanan('Pengguna non-pegawai mencoba membuka halaman pegawai');
            return redirect(url(halaman_awal($u)));
        }
        if ($peran === 'admin' && $u['role'] !== 'admin') {
            catat_keamanan('Pegawai mencoba membuka halaman khusus admin');
            flash('error', 'Halaman ini khusus admin.');
            return redirect(url('pegawai'));
        }

        $request->attributes->set('pengguna', $u);
        return $next($request);
    }
}
