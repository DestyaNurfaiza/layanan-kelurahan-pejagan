<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** PROFIL WARGA (warga/profil.php): data diri yang otomatis dipakai di setiap pengajuan surat. */
class ProfilController extends Controller
{
    public function form(Request $request)
    {
        $u = pengguna();
        $p = profil_lengkap_user($u['id']);
        return view('warga.profil', [
            'u' => $u, 'p' => $p, 'judul' => 'Profil', 'aktif' => 'profil',
            'lanjut' => (int) $request->query('lanjut', 0), // id layanan yang mau diajukan setelah profil lengkap
            'kurang' => profil_kurang($p),
        ]);
    }

    public function simpan(Request $request)
    {
        $u = pengguna();
        $lanjut = (int) $request->input('lanjut', 0);
        $s = fn (string $k, string $bawaan = '') => is_string($request->input($k)) ? $request->input($k) : $bawaan;
        $d = [
            'nama'            => mb_substr(trim(preg_replace('/\s+/', ' ', $s('nama'))), 0, 100),
            'nik'             => preg_replace('/\D/', '', $s('nik')),
            'no_kk'           => trim($s('no_kk')),
            'no_hp'           => preg_replace('/[^\d+]/', '', $s('no_hp')),
            'tempat_lahir'    => mb_substr(trim($s('tempat_lahir')), 0, 60),
            'tanggal_lahir'   => trim($s('tanggal_lahir')),
            'jenis_kelamin'   => $s('jenis_kelamin'),
            'agama'           => $s('agama'),
            'status_kawin'    => $s('status_kawin'),
            'pekerjaan'       => mb_substr(trim($s('pekerjaan')), 0, 60),
            'kewarganegaraan' => $s('kewarganegaraan', 'WNI') === 'WNA' ? 'WNA' : 'WNI',
            'alamat'          => mb_substr(trim(preg_replace('/\s+/', ' ', $s('alamat'))), 0, 255),
            'rt'              => str_pad(substr(preg_replace('/\D/', '', $s('rt')), 0, 3), 3, '0', STR_PAD_LEFT),
            'rw'              => str_pad(substr(preg_replace('/\D/', '', $s('rw')), 0, 3), 3, '0', STR_PAD_LEFT),
        ];

        $galat = null;
        if (mb_strlen($d['nama']) < 3)                                   $galat = 'Nama lengkap minimal 3 huruf.';
        elseif (!preg_match('/^\d{16}$/', $d['nik']))                    $galat = 'NIK harus 16 digit angka.';
        elseif (!preg_match('/^\d{16}$/', $d['no_kk']))                  $galat = 'Nomor KK harus 16 digit angka.';
        elseif (!preg_match('/^\+?\d{9,15}$/', $d['no_hp']))             $galat = 'Nomor HP/WA tidak valid.';
        elseif ($d['tempat_lahir'] === '')                               $galat = 'Tempat lahir wajib diisi.';
        elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['tanggal_lahir']) || !checkdate((int) substr($d['tanggal_lahir'], 5, 2), (int) substr($d['tanggal_lahir'], 8, 2), (int) substr($d['tanggal_lahir'], 0, 4)) || $d['tanggal_lahir'] > date('Y-m-d')) $galat = 'Tanggal lahir tidak valid.';
        elseif (!in_array($d['jenis_kelamin'], PILIHAN_KELAMIN, true))   $galat = 'Pilih jenis kelamin.';
        elseif (!in_array($d['agama'], PILIHAN_AGAMA, true))             $galat = 'Pilih agama.';
        elseif (!in_array($d['status_kawin'], PILIHAN_STATUS_KAWIN, true)) $galat = 'Pilih status perkawinan.';
        elseif ($d['pekerjaan'] === '')                                  $galat = 'Pekerjaan wajib diisi.';
        elseif (mb_strlen($d['alamat']) < 5)                             $galat = 'Alamat wajib diisi (nama jalan/dusun dan nomor rumah).';
        elseif ($d['rt'] === '000' || $d['rw'] === '000')                $galat = 'RT dan RW wajib diisi.';

        if (!$galat && DB::table('users')->where('nik', $d['nik'])->where('id', '<>', $u['id'])->exists()) {
            $galat = 'NIK ini sudah dipakai akun lain. Hubungi kantor kelurahan jika ini NIK kamu.';
        }
        if ($galat) {
            flash('error', $galat);
            return redirect(url('warga/profil' . ($lanjut ? '?lanjut=' . $lanjut : '')))->withInput($d);
        }

        DB::table('users')->where('id', $u['id'])->update($d + ['updated_at' => sekarang()]);
        flash('success', 'Profil berhasil disimpan.');
        return redirect(url($lanjut ? 'warga/ajukan?layanan=' . $lanjut : 'warga/profil'));
    }
}
