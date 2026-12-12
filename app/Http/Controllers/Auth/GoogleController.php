<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Login Google (khusus WARGA). Pengganti google-login.php & google-callback.php.
 * Akun pegawai tidak boleh masuk lewat Google.
 */
class GoogleController extends Controller
{
    private function aktif(): bool
    {
        return config('services.google.client_id') !== '' && config('services.google.client_secret') !== '';
    }

    private function gagal(string $pesan)
    {
        flash('error', $pesan);
        return redirect(url('login'));
    }

    /** Langkah 1: arahkan warga ke halaman pilih akun Google. */
    public function arahkan(Request $request)
    {
        if (!$this->aktif()) {
            flash('error', 'Login Google belum diatur oleh admin.');
            return redirect(url('login'));
        }

        $state = bin2hex(random_bytes(16)); // cegah pemalsuan permintaan (CSRF pada OAuth)
        session(['google_state' => $state]);

        $params = http_build_query([
            'client_id'     => config('services.google.client_id'),
            'redirect_uri'  => config('services.google.redirect'),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
            'access_type'   => 'online',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $params)
            ->withCookie(cookie('google_state', $state, 10, '/', null, $request->isSecure(), true, false, 'lax'));
    }

    /** Langkah 2: Google mengembalikan warga ke sini membawa "code". */
    public function kembali(Request $request)
    {
        if (!$this->aktif()) return $this->gagal('Login Google belum diatur oleh admin.');

        // 1. Cek state dan code
        if ($request->has('error')) return $this->gagal('Login Google dibatalkan.');
        $state = $request->query('state', '');
        $dariSesi   = (string) session()->pull('google_state', '');
        $dariCookie = (string) $request->cookie('google_state', '');
        cookie()->queue(cookie()->forget('google_state'));
        $cocok = is_string($state) && $state !== ''
            && (($dariSesi !== '' && hash_equals($dariSesi, $state)) || ($dariCookie !== '' && hash_equals($dariCookie, $state)));
        if (!$cocok) {
            catat_keamanan('State login Google tidak valid', [
                'ada_di_sesi' => $dariSesi !== '', 'ada_di_cookie' => $dariCookie !== '', 'host' => $request->getHost(),
            ]);
            return $this->gagal('Permintaan login Google tidak valid. Silakan coba lagi.');
        }
        $code = $request->query('code', '');
        if (!is_string($code) || $code === '' || strlen($code) > 2048) return $this->gagal('Kode dari Google tidak ditemukan.');

        try {
            // 2. Tukar code dengan access token
            $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code'          => $code,
                'client_id'     => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri'  => config('services.google.redirect'),
                'grant_type'    => 'authorization_code',
            ])->json();
            if (empty($token['access_token'])) return $this->gagal('Gagal terhubung ke Google. Silakan coba lagi.');

            // 3. Ambil profil Google
            $g = Http::withToken($token['access_token'])->timeout(15)
                ->get('https://openidconnect.googleapis.com/v1/userinfo')->json();
        } catch (Throwable) {
            return $this->gagal('Gagal terhubung ke Google. Silakan coba lagi.');
        }

        if (empty($g['sub']) || empty($g['email'])) return $this->gagal('Data akun Google tidak lengkap.');
        if (empty($g['email_verified'])) return $this->gagal('Email Google kamu belum terverifikasi.');

        $googleId = mb_substr((string) $g['sub'], 0, 64);
        $email    = strtolower((string) $g['email']);
        $nama     = mb_substr(trim((string) ($g['name'] ?? '')) ?: strstr($email, '@', true), 0, 100);

        // 4. Cari atau daftarkan akun warga
        $u = User::where('google_id', $googleId)->orWhere('email', $email)->first();

        if ($u && $u->role !== 'warga') {
            flash('error', 'Akun petugas/RT/RW tidak boleh masuk dengan Google. Gunakan form masuk Pegawai / RT / RW.');
            return redirect(url('login?peran=pegawai'));
        }

        if (!$u) {
            $id = DB::table('users')->insertGetId([
                'google_id'  => $googleId,
                'email'      => $email,
                'nama'       => $nama,
                'role'       => 'warga',
                'created_at' => sekarang(),
                'updated_at' => sekarang(),
            ]);
            $u = User::find($id);
            flash('success', 'Akun kamu berhasil dibuat. Selamat datang di Layanan Kelurahan!');
        } else {
            if (!$u->is_active) return $this->gagal('Akun kamu dinonaktifkan. Hubungi kantor kelurahan.');

            $ubah = [];
            if ($u->google_id === null) $ubah['google_id'] = $googleId;
            if ($u->nama === '' || $u->nama === null) $ubah['nama'] = $nama;
            if ($ubah) {
                $ubah['updated_at'] = sekarang();
                DB::table('users')->where('id', $u->id)->update($ubah);
                $u->refresh();
            }
            flash('success', 'Selamat datang kembali, ' . $u->nama . '!');
        }

        login_user($u);
        return redirect(tujuan_setelah_login(pengguna()));
    }
}
