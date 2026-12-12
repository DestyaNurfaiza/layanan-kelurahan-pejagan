<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * AKUN (pegawai/akun) — khusus admin:
 * - Tab pegawai: kelola akun pegawai & admin
 * - Tab rtrw: kelola akun Ketua RT & Ketua RW beserta wilayah tugasnya
 * - Tab warga: lihat daftar warga, aktivasi akun warga yang didaftarkan RT/RW, reset sandi, nonaktifkan
 */
class AkunController extends Controller
{
    /** Kata sandi sementara: 10 huruf acak + 2 angka (dibuat dengan generator acak kriptografis). */
    private function sandiSementara(): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
        $s = '';
        for ($i = 0; $i < 10; $i++) $s .= $huruf[random_int(0, strlen($huruf) - 1)];
        return $s . random_int(10, 99);
    }

    public function index(Request $request)
    {
        $tabInput = $request->query('tab');
        $tab = in_array($tabInput, ['pegawai', 'rtrw', 'warga'], true) ? $tabInput : 'pegawai';
        $cari = mb_substr(trim(is_string($request->query('cari')) ? $request->query('cari') : ''), 0, 100);
        $filterRole = is_string($request->query('role')) ? $request->query('role') : '';
        $filterRw = normalisasi_rt_rw(is_string($request->query('rw')) ? $request->query('rw') : '');
        $filterRt = normalisasi_rt_rw(is_string($request->query('rt')) ? $request->query('rt') : '');
        $editId = (int) $request->query('edit', 0);
        $editAkun = null;

        if ($tab === 'pegawai') {
            $q = DB::table('users')->whereIn('role', ['pegawai', 'admin']);
            if (in_array($filterRole, ['pegawai', 'admin'], true)) {
                $q->where('role', $filterRole);
            }
            if ($cari !== '') {
                $pola = like_aman($cari);
                $q->where(fn ($w) => $w->where('nama', 'like', $pola)->orWhere('email', 'like', $pola));
            }
            $daftar = semua($q->orderBy('role')->orderBy('nama'));
        } elseif ($tab === 'rtrw') {
            $q = DB::table('users')->whereIn('role', ['rt', 'rw']);
            if (in_array($filterRole, ['rt', 'rw'], true)) {
                $q->where('role', $filterRole);
            }
            if ($filterRw) {
                $q->where('rw', $filterRw);
            }
            if ($filterRt) {
                $q->where('rt', $filterRt);
            }
            if ($cari !== '') {
                $pola = like_aman($cari);
                $q->where(fn ($w) => $w->where('nama', 'like', $pola)->orWhere('email', 'like', $pola)->orWhere('nik', 'like', $pola)->orWhere('no_hp', 'like', $pola));
            }
            $daftar = semua($q->orderBy('rw')->orderBy('rt')->orderBy('role')->orderBy('nama'));
            if ($editId) {
                $editAkun = baris(DB::table('users')->where('id', $editId)->whereIn('role', ['rt', 'rw']));
                if ($editAkun) unset($editAkun['password_hash'], $editAkun['google_id']);
            }
        } else {
            $pola = like_aman($cari);
            $q = DB::table('users as u')
                ->select('u.*', DB::raw('(SELECT COUNT(*) FROM pengajuan p WHERE p.user_id = u.id) AS jml'))
                ->where('u.role', 'warga');
            if ($cari !== '') {
                $q->where(fn ($w) => $w->where('u.nama', 'like', $pola)->orWhere('u.email', 'like', $pola)->orWhere('u.nik', 'like', $pola));
            }
            if ($filterRw) $q->where('u.rw', $filterRw);
            if ($filterRt) $q->where('u.rt', $filterRt);
            $daftar = semua($q->orderByDesc('u.id')->limit(100));
        }

        foreach ($daftar as &$a) unset($a['password_hash'], $a['google_id']);

        return response()->view('pegawai.akun', [
            'u' => pengguna(),
            'judul' => 'Kelola akun',
            'aktif' => 'akun',
            'tab' => $tab,
            'cari' => $cari,
            'filterRole' => $filterRole,
            'filterRw' => $filterRw ?? '',
            'filterRt' => $filterRt ?? '',
            'editAkun' => $editAkun,
            'daftar' => $daftar,
            'sandiBaru' => session()->pull('sandi_baru'),
        ])->header('Cache-Control', 'no-store'); // kata sandi sementara jangan disimpan di cache browser
    }

    public function aksi(Request $request)
    {
        $u = pengguna();
        $aksi = $request->input('aksi');
        $tabInput = $request->input('tab');
        $tab = in_array($tabInput, ['pegawai', 'rtrw', 'warga'], true) ? $tabInput : 'pegawai';
        $id   = (int) $request->input('id', 0);
        $kini = sekarang();

        if ($aksi === 'tambah') {
            $nama  = mb_substr(trim(is_string($request->input('nama')) ? $request->input('nama') : ''), 0, 100);
            $email = strtolower(trim(is_string($request->input('email')) ? $request->input('email') : ''));
            $roleInput = $request->input('role');

            if ($tab === 'rtrw') {
                $role = $roleInput === 'rw' ? 'rw' : 'rt';
                $nik  = preg_replace('/\D/', '', (string) $request->input('nik', ''));
                $noHp = preg_replace('/[^\d+]/', '', (string) $request->input('no_hp', ''));
                $rt   = $role === 'rt' ? normalisasi_rt_rw((string) $request->input('rt', '')) : null;
                $rw   = normalisasi_rt_rw((string) $request->input('rw', ''));
                $sandiInput = (string) $request->input('password', '');

                $galat = null;
                if (mb_strlen($nama) < 3) {
                    $galat = 'Nama lengkap minimal 3 huruf.';
                } elseif ($nik !== '' && !preg_match('/^\d{16}$/', $nik)) {
                    $galat = 'NIK harus 16 digit angka.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                    $galat = 'Format email tidak valid.';
                } elseif ($noHp !== '' && !preg_match('/^\+?\d{9,15}$/', $noHp)) {
                    $galat = 'Nomor telepon tidak valid.';
                } elseif (!$rw) {
                    $galat = 'Wilayah RW wajib ditentukan.';
                } elseif ($role === 'rt' && !$rt) {
                    $galat = 'Untuk Ketua RT, nomor RT dan RW wajib ditentukan.';
                } elseif ($sandiInput !== '' && ($errSandi = cek_kata_sandi($sandiInput, $sandiInput))) {
                    $galat = $errSandi;
                } elseif (DB::table('users')->where('email', $email)->exists()) {
                    $galat = 'Email sudah dipakai akun lain.';
                } elseif ($nik !== '' && DB::table('users')->where('nik', $nik)->exists()) {
                    $galat = 'NIK sudah terdaftar di akun lain.';
                }

                if ($galat) {
                    flash('error', $galat);
                    return redirect(url('pegawai/akun?tab=rtrw'))->withInput();
                }

                $sandi = $sandiInput !== '' ? $sandiInput : $this->sandiSementara();
                DB::table('users')->insert([
                    'nama'          => $nama,
                    'email'         => $email,
                    'nik'           => $nik !== '' ? $nik : null,
                    'no_hp'         => $noHp !== '' ? $noHp : null,
                    'password_hash' => Hash::make($sandi),
                    'role'          => $role,
                    'rt'            => $rt,
                    'rw'            => $rw,
                    'is_active'     => 1,
                    'created_at'    => $kini,
                    'updated_at'    => $kini,
                ]);
                if ($sandiInput === '') {
                    session(['sandi_baru' => ['email' => $email, 'sandi' => $sandi]]);
                }
                catat_keamanan('Admin membuat akun ' . $role, ['email' => $email, 'rt' => $rt, 'rw' => $rw]);
                flash('success', 'Akun ' . label_role($role) . ' berhasil dibuat.');
            } else {
                $role = $roleInput === 'admin' ? 'admin' : 'pegawai';
                if (mb_strlen($nama) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                    flash('error', 'Isi nama dan email yang valid.');
                } elseif (DB::table('users')->where('email', $email)->exists()) {
                    flash('error', 'Email sudah dipakai akun lain.');
                } else {
                    $sandi = $this->sandiSementara();
                    DB::table('users')->insert([
                        'nama' => $nama, 'email' => $email, 'password_hash' => Hash::make($sandi), 'role' => $role,
                        'created_at' => $kini, 'updated_at' => $kini,
                    ]);
                    session(['sandi_baru' => ['email' => $email, 'sandi' => $sandi]]);
                    catat_keamanan('Admin membuat akun ' . $role, ['email' => $email]);
                    flash('success', 'Akun ' . $role . ' dibuat.');
                }
            }
        } elseif ($aksi === 'ubah_rtrw' && $id) {
            $target = DB::table('users')->where('id', $id)->whereIn('role', ['rt', 'rw'])->first();
            if (!$target) {
                flash('error', 'Akun RT/RW tidak ditemukan.');
                return redirect(url('pegawai/akun?tab=rtrw'));
            }
            $nama  = mb_substr(trim(is_string($request->input('nama')) ? $request->input('nama') : ''), 0, 100);
            $email = strtolower(trim(is_string($request->input('email')) ? $request->input('email') : ''));
            $role  = $request->input('role') === 'rw' ? 'rw' : 'rt';
            $nik   = preg_replace('/\D/', '', (string) $request->input('nik', ''));
            $noHp  = preg_replace('/[^\d+]/', '', (string) $request->input('no_hp', ''));
            $rt    = $role === 'rt' ? normalisasi_rt_rw((string) $request->input('rt', '')) : null;
            $rw    = normalisasi_rt_rw((string) $request->input('rw', ''));

            $galat = null;
            if (mb_strlen($nama) < 3) {
                $galat = 'Nama lengkap minimal 3 huruf.';
            } elseif ($nik !== '' && !preg_match('/^\d{16}$/', $nik)) {
                $galat = 'NIK harus 16 digit angka.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                $galat = 'Format email tidak valid.';
            } elseif ($noHp !== '' && !preg_match('/^\+?\d{9,15}$/', $noHp)) {
                $galat = 'Nomor telepon tidak valid.';
            } elseif (!$rw) {
                $galat = 'Wilayah RW wajib ditentukan.';
            } elseif ($role === 'rt' && !$rt) {
                $galat = 'Untuk Ketua RT, nomor RT dan RW wajib ditentukan.';
            } elseif (DB::table('users')->where('email', $email)->where('id', '<>', $id)->exists()) {
                $galat = 'Email sudah dipakai akun lain.';
            } elseif ($nik !== '' && DB::table('users')->where('nik', $nik)->where('id', '<>', $id)->exists()) {
                $galat = 'NIK sudah terdaftar di akun lain.';
            }

            if ($galat) {
                flash('error', $galat);
                return redirect(url('pegawai/akun?tab=rtrw&edit=' . $id))->withInput();
            }

            DB::table('users')->where('id', $id)->update([
                'nama'       => $nama,
                'email'      => $email,
                'nik'        => $nik !== '' ? $nik : null,
                'no_hp'      => $noHp !== '' ? $noHp : null,
                'role'       => $role,
                'rt'         => $rt,
                'rw'         => $rw,
                'updated_at' => $kini,
            ]);
            catat_keamanan('Admin mengubah akun RT/RW', ['target_id' => $id, 'role' => $role, 'rt' => $rt, 'rw' => $rw]);
            flash('success', 'Informasi akun RT/RW berhasil diperbarui.');
            return redirect(url('pegawai/akun?tab=rtrw'));
        } elseif ($aksi === 'aktivasi_warga' && $id) {
            $target = DB::table('users')->where('id', $id)->where('role', 'warga')->first();
            $email = strtolower(trim(is_string($request->input('email')) ? $request->input('email') : ''));
            if (!$target) {
                flash('error', 'Data warga tidak ditemukan.');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                flash('error', 'Masukkan email warga yang valid untuk mengaktifkan akun.');
            } elseif (DB::table('users')->where('email', $email)->where('id', '<>', $id)->exists()) {
                flash('error', 'Email sudah dipakai akun lain.');
            } else {
                $sandi = $this->sandiSementara();
                DB::table('users')->where('id', $id)->update([
                    'email'           => $email,
                    'password_hash'   => Hash::make($sandi),
                    'is_active'       => 1,
                    'failed_attempts' => 0,
                    'locked_until'    => null,
                    'updated_at'      => $kini,
                ]);
                session(['sandi_baru' => ['email' => $email, 'sandi' => $sandi]]);
                catat_keamanan('Admin mengaktifkan akun warga mandiri', ['target_id' => $id, 'email' => $email]);
                flash('success', 'Akun warga berhasil diaktifkan. Warga dapat masuk menggunakan email dan kata sandi sementara.');
            }
        } elseif ($id && $id !== (int) $u['id'] && DB::table('users')->where('id', $id)->exists()) {
            if ($aksi === 'aktif') {
                DB::table('users')->where('id', $id)->update(['is_active' => DB::raw('NOT is_active'), 'updated_at' => $kini]);
                catat_keamanan('Admin mengubah status aktif akun', ['target_id' => $id]);
                flash('success', 'Status akun diubah.');
            } elseif ($aksi === 'reset') {
                $targetEmail = DB::table('users')->where('id', $id)->value('email');
                if (!$targetEmail) {
                    flash('error', 'Warga ini belum memiliki email. Gunakan fitur Aktivasi Akun Mandiri.');
                } else {
                    $sandi = $this->sandiSementara();
                    DB::table('users')->where('id', $id)->update([
                        'password_hash' => Hash::make($sandi), 'failed_attempts' => 0, 'locked_until' => null, 'updated_at' => $kini,
                    ]);
                    session(['sandi_baru' => ['email' => $targetEmail, 'sandi' => $sandi]]);
                    catat_keamanan('Admin mengatur ulang kata sandi akun', ['target_id' => $id]);
                    flash('success', 'Kata sandi diatur ulang.');
                }
            }
        } else {
            flash('error', 'Akun kamu sendiri tidak bisa diubah dari sini. Gunakan menu Ubah Kata Sandi.');
        }

        return redirect(url('pegawai/akun?tab=' . $tab));
    }
}
