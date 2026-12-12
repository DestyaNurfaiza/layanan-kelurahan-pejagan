<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DaftarRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\LupaPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UbahPasswordRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Controller Otentikasi: formLogin, login, daftar, logout, lupa password, reset password, ubah password.
 */
class AuthController extends Controller
{
    private function googleAktif(): bool
    {
        $clientId = config('services.google.client_id') ?? env('GOOGLE_CLIENT_ID');
        $clientSecret = config('services.google.client_secret') ?? env('GOOGLE_CLIENT_SECRET');
        return !empty(trim((string) $clientId)) && !empty(trim((string) $clientSecret));
    }

    // =================================================================
    //  MASUK
    // =================================================================
    public function formLogin(Request $request)
    {
        $peran = $request->query('peran') === 'pegawai' ? 'pegawai' : 'warga';
        return view('auth.login', ['judul' => 'Masuk', 'peran' => $peran, 'googleAktif' => $this->googleAktif()]);
    }

    public function login(LoginRequest $request)
    {
        $peran = $request->input('peran') === 'pegawai' ? 'pegawai' : 'warga';
        $email = strtolower(trim((string) $request->input('email', '')));
        $sandi = (string) $request->input('password', '');
        $kembali = fn () => redirect(url('login?peran=' . $peran))->withInput(['email' => $email]);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $sandi === '' || mb_strlen($email) > 150) {
            flash('error', 'Isi email dan kata sandi dengan benar.');
            return $kembali();
        }

        $u = User::where('email', $email)->first();

        // Akun dikunci sementara karena terlalu sering salah
        if ($u && $u->locked_until && strtotime($u->locked_until) > time()) {
            $sisa = ceil((strtotime($u->locked_until) - time()) / 60);
            catat_keamanan('Percobaan masuk ke akun yang terkunci', ['email' => $email]);
            flash('error', "Terlalu banyak percobaan gagal. Coba lagi dalam $sisa menit, atau gunakan Lupa kata sandi.");
            return $kembali();
        }

        if ($u && $u->password_hash === null) {
            flash('info', 'Akun ini terdaftar lewat Google. Gunakan tombol "Masuk dengan Google", atau buat kata sandi lewat "Lupa kata sandi".');
            return $kembali();
        }

        // Timing-attack safe hash check
        $hashUji = $u?->password_hash ?? '$2y$12$HWhj6YOTqQJWdw67MN6wiOgLZCN5TT1K7PKqi9yqcuqlLaKrDoysi';
        $cocok = strlen($sandi) <= 72 && Hash::check($sandi, $hashUji);

        if (!$u || !$cocok) {
            if ($u) {
                $gagal = $u->failed_attempts + 1;
                $kunci = $gagal >= kel('maks_gagal_login') ? date('Y-m-d H:i:s', time() + kel('kunci_menit') * 60) : null;
                DB::table('users')->where('id', $u->id)->update(['failed_attempts' => $kunci ? 0 : $gagal, 'locked_until' => $kunci]);
                if ($kunci) catat_keamanan('Akun dikunci karena terlalu banyak salah kata sandi', ['email' => $email]);
            }
            catat_keamanan('Login gagal', ['email' => $email]);
            flash('error', 'Email atau kata sandi salah.');
            return $kembali();
        }

        if (!$u->is_active) {
            flash('error', 'Akun kamu dinonaktifkan. Hubungi kantor kelurahan.');
            return $kembali();
        }

        // Akun harus masuk lewat tab yang sesuai
        if ($peran === 'warga' && $u->role !== 'warga') {
            flash('info', 'Ini akun ' . label_role($u->role) . '. Silakan masuk lewat tab "Pegawai / RT / RW".');
            return redirect(url('login?peran=pegawai'))->withInput(['email' => $email]);
        }
        if ($peran === 'pegawai' && $u->role === 'warga') {
            flash('info', 'Ini akun warga. Silakan masuk lewat tab "Warga".');
            return redirect(url('login?peran=warga'))->withInput(['email' => $email]);
        }

        // Perbarui hash kalau algoritma/biaya bcrypt berubah
        if (Hash::needsRehash($u->password_hash)) {
            DB::table('users')->where('id', $u->id)->update(['password_hash' => Hash::make($sandi)]);
            $u->refresh();
        }

        login_user($u);
        flash('success', 'Selamat datang, ' . $u->nama . '!');
        return redirect(tujuan_setelah_login(pengguna()));
    }

    // =================================================================
    //  DAFTAR
    // =================================================================
    public function formDaftar()
    {
        return view('auth.daftar', ['judul' => 'Daftar Akun Warga', 'googleAktif' => $this->googleAktif()]);
    }

    public function daftar(DaftarRequest $request)
    {
        $nama  = trim(preg_replace('/\s+/', ' ', (string) $request->input('nama', '')));
        $nik   = preg_replace('/\D/', '', (string) $request->input('nik', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $sandi = (string) $request->input('password', '');
        $ulang = (string) $request->input('password_confirm', '');
        $lama  = compact('nama', 'nik', 'email');

        $galat = null;
        if (mb_strlen($nama) < 3)                            $galat = 'Nama lengkap minimal 3 huruf.';
        elseif (mb_strlen($nama) > 100)                      $galat = 'Nama lengkap maksimal 100 huruf.';
        elseif (!preg_match('/^\d{16}$/', $nik))             $galat = 'NIK harus 16 digit angka, sesuai KTP.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $galat = 'Format email tidak valid.';
        elseif ($e = cek_kata_sandi($sandi, $ulang))         $galat = $e;
        elseif (!$request->filled('setuju'))                 $galat = 'Centang persetujuan penggunaan data terlebih dahulu.';

        if (!$galat) {
            foreach (DB::table('users')->where('email', $email)->orWhere('nik', $nik)->get(['email', 'nik']) as $ada) {
                if ($ada->email === $email) $galat = 'Email sudah terdaftar. Silakan masuk atau gunakan Lupa kata sandi.';
                elseif ($ada->nik === $nik) $galat = 'NIK sudah terdaftar di akun lain. Hubungi kantor kelurahan jika ini NIK kamu.';
            }
        }

        if ($galat) {
            flash('error', $galat);
            return redirect(url('daftar'))->withInput($lama);
        }

        $kini = sekarang();
        DB::table('users')->insert([
            'nama' => $nama, 'email' => $email, 'password_hash' => Hash::make($sandi), 'role' => 'warga',
            'nik' => $nik, 'created_at' => $kini, 'updated_at' => $kini,
        ]);

        flash('success', 'Pendaftaran berhasil. Silakan masuk dengan email dan kata sandi kamu.');
        return redirect(url('login'));
    }

    // =================================================================
    //  KELUAR
    // =================================================================
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        flash('success', 'Kamu sudah keluar.');
        return redirect(url('login'));
    }

    // =================================================================
    //  LUPA KATA SANDI
    // =================================================================
    public function formLupa()
    {
        return view('auth.lupa', ['judul' => 'Lupa Kata Sandi']);
    }

    public function lupa(LupaPasswordRequest $request)
    {
        if (!email_aktif() && !app()->environment('local', 'testing')) {
            flash('error', 'Pemulihan lewat email belum tersedia. Jika akun terhubung ke Google, masuk dengan Google lalu buka Ubah Kata Sandi. Untuk akun lainnya, hubungi admin kelurahan untuk reset kata sandi.');
            return redirect(url('lupa-password'));
        }
        $email = strtolower(trim((string) $request->input('email', '')));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Format email tidak valid.');
            return redirect(url('lupa-password'));
        }

        // Batasi: satu permintaan per 60 detik per sesi
        $terakhir = (int) session('reset_terakhir', 0);
        if ($terakhir && time() - $terakhir < 60) {
            flash('error', 'Tunggu sebentar sebelum meminta tautan lagi.');
            return redirect(url('lupa-password'));
        }
        session(['reset_terakhir' => time()]);

        $u = DB::table('users')->where('email', $email)->where('is_active', 1)->first(['id', 'nama', 'email']);

        if ($u) {
            DB::table('password_resets')->where('user_id', $u->id)->whereNull('used_at')->update(['used_at' => sekarang()]);

            $token = bin2hex(random_bytes(32));
            DB::table('password_resets')->insert([
                'user_id' => $u->id, 'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + kel('reset_token_menit') * 60), 'created_at' => sekarang(),
            ]);

            $tautan = url('reset-password?token=' . $token);
            $isi = '<p>Halo ' . e($u->nama) . ',</p>'
                 . '<p>Kami menerima permintaan untuk mengatur ulang kata sandi akun kamu. Klik tombol di bawah ini:</p>'
                 . '<p style="text-align:center;margin:28px 0"><a href="' . e($tautan) . '" style="background:#2563eb;color:#fff;padding:12px 24px;border-radius:10px;text-decoration:none;font-weight:bold">Atur Ulang Kata Sandi</a></p>'
                 . '<p>Tautan berlaku ' . kel('reset_token_menit') . ' menit dan hanya bisa dipakai sekali.</p>'
                 . '<p>Kalau kamu tidak meminta ini, abaikan email ini. Kata sandi kamu tetap aman.</p>';

            if (!kirim_email($u->email, $u->nama, 'Atur ulang kata sandi - ' . kel('nama'), template_email('Atur ulang kata sandi', $isi), $tautan)) {
                DB::table('password_resets')->where('token_hash', hash('sha256', $token))->delete();
                flash('error', 'Tautan belum dapat dikirim. Coba lagi nanti, masuk dengan Google, atau hubungi admin kelurahan.');
                return redirect(url('lupa-password'));
            }
        }

        flash('success', 'Jika email tersebut terdaftar, tautan untuk mengatur ulang kata sandi sudah kami kirim. Cek kotak masuk atau folder spam.');
        return redirect(url('lupa-password'));
    }

    // =================================================================
    //  RESET KATA SANDI
    // =================================================================
    private function cariReset(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        return baris(
            DB::table('password_resets as r')->join('users as u', 'u.id', '=', 'r.user_id')
                ->where('r.token_hash', hash('sha256', $token))->whereNull('r.used_at')
                ->where('r.expires_at', '>', sekarang())->where('u.is_active', 1)
                ->select('r.id as reset_id', 'u.id', 'u.nama', 'u.email')
        );
    }

    public function formReset(Request $request)
    {
        $token = (string) $request->query('token', '');
        $reset = $this->cariReset($token);
        return response()
            ->view('auth.reset', ['judul' => 'Atur Ulang Kata Sandi', 'reset' => $reset, 'token' => $reset ? $token : ''])
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function reset(ResetPasswordRequest $request)
    {
        $token = (string) $request->input('token', '');
        $reset = $this->cariReset($token);
        if (!$reset) {
            return redirect(url('reset-password?token=' . (preg_match('/^[a-f0-9]{64}$/', $token) ? $token : '')));
        }

        $sandi = (string) $request->input('password', '');
        $ulang = (string) $request->input('password_confirm', '');
        if ($galat = cek_kata_sandi($sandi, $ulang)) {
            flash('error', $galat);
            return redirect(url('reset-password?token=' . $token));
        }

        DB::transaction(function () use ($reset, $sandi) {
            DB::table('users')->where('id', $reset['id'])
                ->update(['password_hash' => Hash::make($sandi), 'failed_attempts' => 0, 'locked_until' => null, 'updated_at' => sekarang()]);
            DB::table('password_resets')->where('user_id', $reset['id'])->whereNull('used_at')->update(['used_at' => sekarang()]);
        });

        Auth::logout();
        $request->session()->regenerate(true);
        flash('success', 'Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.');
        return redirect(url('login'));
    }

    // =================================================================
    //  UBAH KATA SANDI
    // =================================================================
    public function formUbah(Request $request)
    {
        return view('auth.ubah', ['judul' => 'Ubah Kata Sandi', 'u' => pengguna()]);
    }

    public function ubah(UbahPasswordRequest $request)
    {
        $u = pengguna();
        $lama  = (string) $request->input('password_lama', '');
        $sandi = (string) $request->input('password', '');
        $ulang = (string) $request->input('password_confirm', '');

        $hash = DB::table('users')->where('id', $u['id'])->value('password_hash');

        if ($hash && !Hash::check($lama, $hash)) {
            catat_keamanan('Ubah kata sandi: kata sandi lama salah');
            flash('error', 'Kata sandi lama salah.');
            return redirect(url('ubah-password'));
        }
        if ($galat = cek_kata_sandi($sandi, $ulang)) {
            flash('error', $galat);
            return redirect(url('ubah-password'));
        }

        DB::table('users')->where('id', $u['id'])->update(['password_hash' => Hash::make($sandi), 'updated_at' => sekarang()]);
        Auth::setUser(User::find($u['id']));
        $request->session()->regenerate(true);
        flash('success', 'Kata sandi berhasil diperbarui.');
        return redirect(url(halaman_awal($u)));
    }
}
