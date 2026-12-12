<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** KELOLA BERITA & KEGIATAN (pegawai/berita.php, pegawai/berita-form.php) — pegawai dan admin */
class BeritaController extends Controller
{
    public function index()
    {
        return view('pegawai.berita', [
            'u' => pengguna(), 'judul' => 'Berita & kegiatan', 'aktif' => 'berita',
            'daftar' => semua(DB::table('berita as b')->leftJoin('users as u', 'u.id', '=', 'b.penulis_id')
                ->orderByDesc('b.tanggal')->orderByDesc('b.id')->select('b.*', 'u.nama as penulis')),
        ]);
    }

    public function aksi(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $b = baris(DB::table('berita')->where('id', $id));
        $aksi = $request->input('aksi');
        if ($b && $aksi === 'hapus') {
            DB::table('berita')->where('id', $id)->delete();
            hapus_gambar_publik($b['gambar']);
            flash('success', 'Berita dihapus.');
        } elseif ($b && $aksi === 'terbit') {
            DB::table('berita')->where('id', $id)->update(['terbit' => $b['terbit'] ? 0 : 1, 'updated_at' => sekarang()]);
            flash('success', $b['terbit'] ? 'Berita disembunyikan dari website.' : 'Berita diterbitkan.');
        }
        return redirect(url('pegawai/berita'));
    }

    private function cari(int $id): ?array
    {
        if (!$id) return ['judul' => '', 'kategori' => 'Berita', 'tanggal' => date('Y-m-d'), 'gambar' => null, 'ringkas' => '', 'isi' => '', 'terbit' => 1];
        return baris(DB::table('berita')->where('id', $id));
    }

    public function form(Request $request)
    {
        $id = (int) $request->query('id', 0);
        $b = $this->cari($id);
        if (!$b) { flash('error', 'Berita tidak ditemukan.'); return redirect(url('pegawai/berita')); }
        return view('pegawai.berita-form', ['u' => pengguna(), 'id' => $id, 'b' => $b, 'judul' => $id ? 'Ubah berita' : 'Tulis berita', 'aktif' => 'berita']);
    }

    public function simpan(Request $request)
    {
        $u  = pengguna();
        $id = (int) $request->input('id', 0);
        $b  = $this->cari($id);
        if (!$b) { flash('error', 'Berita tidak ditemukan.'); return redirect(url('pegawai/berita')); }

        $s = fn (string $k) => is_string($request->input($k)) ? $request->input($k) : '';
        $d = [
            'judul'    => mb_substr(trim($s('judul')), 0, 200),
            'kategori' => in_array($s('kategori'), KATEGORI_BERITA, true) ? $s('kategori') : 'Berita',
            'tanggal'  => preg_match('/^\d{4}-\d{2}-\d{2}$/', $s('tanggal')) ? $s('tanggal') : date('Y-m-d'),
            'ringkas'  => mb_substr(trim(preg_replace('/\s+/', ' ', $s('ringkas'))), 0, 300),
            'isi'      => mb_substr(trim(str_replace("\r\n", "\n", $s('isi'))), 0, 60000),
            'terbit'   => $request->filled('terbit') ? 1 : 0,
        ];
        $galat = null;
        if (mb_strlen($d['judul']) < 5) $galat = 'Judul minimal 5 huruf.';
        elseif ($d['isi'] === '') $galat = 'Isi berita wajib diisi.';
        if ($d['ringkas'] === '') $d['ringkas'] = mb_substr(preg_replace('/\s+/', ' ', $d['isi']), 0, 180);

        $gambarBaru = null;
        $f = $request->file('gambar');
        if (!$galat && $f && !is_array($f)) {
            try { $gambarBaru = simpan_gambar_publik($f, 'berita'); } catch (RuntimeException $ex) { $galat = $ex->getMessage(); }
        }
        if ($galat) {
            flash('error', $galat);
            return redirect(url('pegawai/berita-form' . ($id ? '?id=' . $id : '')))->withInput($d);
        }

        $hapusGambar = $request->filled('hapus_gambar');
        $gambar = $gambarBaru ?? ($hapusGambar ? null : $b['gambar']);
        if (($gambarBaru || $hapusGambar) && $b['gambar']) hapus_gambar_publik($b['gambar']);

        $kini = sekarang();
        if ($id) {
            DB::table('berita')->where('id', $id)->update($d + ['gambar' => $gambar, 'updated_at' => $kini]);
        } else {
            DB::table('berita')->insert($d + ['gambar' => $gambar, 'penulis_id' => $u['id'], 'created_at' => $kini, 'updated_at' => $kini]);
        }
        flash('success', 'Berita disimpan.');
        return redirect(url('pegawai/berita'));
    }
}
