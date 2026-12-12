<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        date_default_timezone_set(config('app.timezone', 'Asia/Jakarta'));

        /*
        | Pembatasan jumlah permintaan (rate limiting) — penangkal brute force,
        | spam pendaftaran, dan banjir permintaan (DoS sederhana).
        | Ini melengkapi kunci akun 15 menit setelah 5x salah kata sandi.
        */
        $tolak = fn (string $pesan) => function (Request $request, array $headers) use ($pesan) {
            catat_keamanan('Batas permintaan terlampaui', ['jalur' => $request->path()]);
            if ($request->expectsJson()) {
                return response()->json(['pesan' => $pesan], 429, $headers);
            }
            flash('error', $pesan);
            return redirect()->back(302, $headers);
        };

        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(10)->by('login-ip:' . $r->ip())->response($tolak('Terlalu banyak percobaan masuk. Tunggu 1 menit lalu coba lagi.')),
            Limit::perMinute(5)->by('login-email:' . strtolower((string) $r->input('email')) . '|' . $r->ip())->response($tolak('Terlalu banyak percobaan masuk. Tunggu 1 menit lalu coba lagi.')),
        ]);
        RateLimiter::for('daftar', fn (Request $r) => Limit::perHour(10)->by('daftar:' . $r->ip())
            ->response($tolak('Terlalu banyak pendaftaran dari jaringan ini. Coba lagi nanti.')));
        RateLimiter::for('lupa-sandi', fn (Request $r) => [
            Limit::perMinute(3)->by('lupa-ip:' . $r->ip())->response($tolak('Tunggu sebentar sebelum meminta tautan lagi.')),
            Limit::perHour(5)->by('lupa-email:' . strtolower((string) $r->input('email')))->response($tolak('Tunggu sebentar sebelum meminta tautan lagi.')),
        ]);
        RateLimiter::for('reset-sandi', fn (Request $r) => Limit::perMinute(10)->by('reset:' . $r->ip())
            ->response($tolak('Terlalu banyak percobaan. Tunggu 1 menit lalu coba lagi.')));
        RateLimiter::for('ubah-sandi', fn (Request $r) => Limit::perMinute(5)->by('ubah:' . ($r->user()?->id ?: $r->ip()))
            ->response($tolak('Terlalu banyak percobaan. Tunggu 1 menit lalu coba lagi.')));
        RateLimiter::for('google', fn (Request $r) => Limit::perMinute(10)->by('google:' . $r->ip())
            ->response($tolak('Terlalu banyak percobaan masuk dengan Google. Tunggu 1 menit.')));
        RateLimiter::for('kirim-form', fn (Request $r) => Limit::perMinute(20)->by('form:' . ($r->user()?->id ?: $r->ip()))
            ->response($tolak('Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.')));
        RateLimiter::for('notifikasi', fn (Request $r) => Limit::perMinute(30)->by('notif:' . ($r->user()?->id ?: $r->ip())));
        RateLimiter::for('umum', fn (Request $r) => Limit::perMinute(240)->by('umum:' . $r->ip()));
    }
}
