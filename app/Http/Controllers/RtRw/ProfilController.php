<?php

namespace App\Http\Controllers\RtRw;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Profil akun Ketua RT / Ketua RW (wilayah penugasan bersifat read-only, hanya diubah oleh admin).
 */
class ProfilController extends Controller
{
    public function form()
    {
        $u = pengguna();
        $p = profil_lengkap_user($u['id']);

        return view('rtrw.profil', [
            'u'     => $u,
            'p'     => $p,
            'judul' => 'Profil Saya',
            'aktif' => 'profil',
        ]);
    }

    public function simpan(Request $request)
    {
        $u = pengguna();
        $nama = mb_substr(trim(preg_replace('/\s+/', ' ', (string) $request->input('nama', ''))), 0, 100);
        $noHp = preg_replace('/[^\d+]/', '', (string) $request->input('no_hp', ''));

        if (mb_strlen($nama) < 3) {
            flash('error', 'Nama lengkap minimal 3 huruf.');
            return redirect(url('rtrw/profil'))->withInput();
        }
        if ($noHp !== '' && !preg_match('/^\+?\d{9,15}$/', $noHp)) {
            flash('error', 'Nomor telepon tidak valid.');
            return redirect(url('rtrw/profil'))->withInput();
        }

        // Wilayah RT/RW, role, dan email tidak dapat diubah sendiri oleh pengguna
        DB::table('users')->where('id', $u['id'])->update([
            'nama'       => $nama,
            'no_hp'      => $noHp !== '' ? $noHp : null,
            'updated_at' => sekarang(),
        ]);

        flash('success', 'Profil berhasil diperbarui.');
        return redirect(url('rtrw/profil'));
    }
}
