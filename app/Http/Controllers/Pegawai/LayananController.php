<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** JENIS LAYANAN SURAT (pegawai/layanan.php, pegawai/layanan-form.php) — khusus admin */
class LayananController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $cari = mb_substr($cari, 0, 100);
        $query = DB::table('layanan as l')
            ->select('l.*', DB::raw('(SELECT COUNT(*) FROM pengajuan p WHERE p.layanan_id = l.id) AS jml'));
        if ($cari !== '') {
            // Ejaan alternatif: "ijin" dan "izin" harus menemukan layanan yang sama.
            $alternatif = array_unique([$cari, str_ireplace('ijin', 'izin', $cari), str_ireplace('izin', 'ijin', $cari)]);
            $query->where(function ($q) use ($alternatif) {
                foreach ($alternatif as $teks) {
                    $like = '%' . addcslashes($teks, '%_\\') . '%';
                    $q->orWhereLike('l.nama', $like)
                        ->orWhereLike('l.ringkas', $like)
                        ->orWhereLike('l.kode_surat', $like);
                }
            });
        }
        return view('pegawai.layanan', [
            'u' => pengguna(), 'judul' => 'Jenis layanan', 'aktif' => 'layanan',
            'cari' => $cari,
            'daftar' => semua($query->orderBy('l.urutan')->orderBy('l.id')),
        ]);
    }

    public function aksi(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $aksi = $request->input('aksi');
        if ($aksi === 'aktif') {
            DB::table('layanan')->where('id', $id)->update(['aktif' => DB::raw('NOT aktif'), 'updated_at' => sekarang()]);
            flash('success', 'Status layanan diubah.');
        } elseif ($aksi === 'hapus') {
            if (DB::table('pengajuan')->where('layanan_id', $id)->exists()) {
                flash('error', 'Layanan ini sudah punya pengajuan, jadi tidak bisa dihapus. Nonaktifkan saja.');
            } else {
                DB::table('layanan')->where('id', $id)->delete();
                flash('success', 'Layanan dihapus.');
            }
        }
        return redirect(url('pegawai/layanan'));
    }

    private function cari(int $id): ?array
    {
        if (!$id) {
            return ['nama' => '', 'slug' => '', 'ringkas' => '', 'ikon' => IKON_LAYANAN['Dokumen'], 'kode_surat' => '470',
                'syarat' => "Surat pengantar RT/RW\nKTP pemohon\nKSK (Kartu Keluarga) pemohon", 'isian' => '',
                'template' => "Berdasarkan keterangan yang bersangkutan, benar bahwa nama tersebut di atas adalah warga {nama_kelurahan}.\nSurat keterangan ini dibuat untuk keperluan {keperluan}.",
                'aktif' => 1, 'urutan' => 99, 'seksi' => 'sekretariat', 'jenis' => 'keterangan', 'mengetahui' => null];
        }
        return cari_layanan($id, false);
    }

    public function form(Request $request)
    {
        $id = (int) $request->query('id', 0);
        $l = $this->cari($id);
        if (!$l) { flash('error', 'Layanan tidak ditemukan.'); return redirect(url('pegawai/layanan')); }
        return view('pegawai.layanan-form', ['u' => pengguna(), 'id' => $id, 'l' => $l, 'judul' => $id ? 'Ubah layanan' : 'Tambah layanan', 'aktif' => 'layanan']);
    }

    public function simpan(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $l = $this->cari($id);
        if (!$l) { flash('error', 'Layanan tidak ditemukan.'); return redirect(url('pegawai/layanan')); }

        $s = fn (string $k) => is_string($request->input($k)) ? $request->input($k) : '';
        $d = [
            'nama'       => mb_substr(trim($s('nama')), 0, 120),
            'ringkas'    => mb_substr(trim($s('ringkas')), 0, 255),
            'ikon'       => in_array($s('ikon'), IKON_LAYANAN, true) ? $s('ikon') : IKON_LAYANAN['Dokumen'],
            'kode_surat' => mb_substr(preg_replace('/[^0-9A-Za-z.\-]/', '', $s('kode_surat')), 0, 20) ?: '470',
            'syarat'     => mb_substr(trim(str_replace("\r\n", "\n", $s('syarat'))), 0, 10000),
            'isian'      => mb_substr(trim(str_replace("\r\n", "\n", $s('isian'))), 0, 10000),
            'template'   => mb_substr(trim(str_replace("\r\n", "\n", $s('template'))), 0, 20000),
            'aktif'      => $request->filled('aktif') ? 1 : 0,
            'seksi'      => array_key_exists($s('seksi'), daftar_seksi()) ? $s('seksi') : 'sekretariat',
            'jenis'      => array_key_exists($s('jenis'), JENIS_SURAT) ? $s('jenis') : 'keterangan',
            'mengetahui' => mb_substr(implode('; ', daftar_mengetahui(mb_strtoupper(preg_replace('/\s+/', ' ', $s('mengetahui'))))), 0, 100) ?: null,
            'urutan'     => max(-100000, min(100000, (int) $request->input('urutan', 0))),
        ];
        $galat = null;
        if (mb_strlen($d['nama']) < 5) $galat = 'Nama layanan minimal 5 huruf.';
        elseif (!parse_syarat($d['syarat'])) $galat = 'Isi minimal satu syarat berkas.';
        elseif ($d['template'] === '') $galat = 'Kalimat isi surat wajib diisi.';
        else {
            // Cek setiap baris isian yang tidak bisa dibaca
            $kodeIsian = [];
            foreach (preg_split('/\R/', $d['isian']) as $n => $baris) {
                if (trim($baris) === '') continue;
                $bagian = array_map('trim', explode('|', $baris));
                if (count($bagian) < 3) { $galat = 'Isian baris ' . ($n + 1) . ' kurang lengkap. Format: kode | Label | tipe | wajib'; break; }
            }
            if (!$galat) foreach (parse_isian($d['isian']) as $i) $kodeIsian[] = $i['kode'];
            // Placeholder di template yang tidak dikenal
            if (!$galat) {
                preg_match_all('/\{([a-z0-9_]+)\}/', $d['template'], $m);
                $dikenal = array_merge($kodeIsian, array_keys(snapshot_kosong()), ['keperluan', 'nama_kelurahan', 'wilayah', 'tabel_ahli_waris']);
                $asing = array_diff(array_unique($m[1]), $dikenal);
                if ($asing) $galat = 'Kode di kalimat surat tidak dikenal: {' . implode('}, {', $asing) . '}. Pastikan sama dengan kode isian.';
            }
        }
        if ($galat) {
            flash('error', $galat);
            return redirect(url('pegawai/layanan-form' . ($id ? '?id=' . $id : '')))->withInput($d);
        }

        $kini = sekarang();
        if ($id) {
            DB::table('layanan')->where('id', $id)->update($d + ['updated_at' => $kini]);
        } else {
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(preg_replace('/^surat keterangan\s+/i', '', $d['nama']))), '-') ?: 'layanan';
            $slug = mb_substr($slug, 0, 50) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
            DB::table('layanan')->insert($d + ['slug' => $slug, 'created_at' => $kini, 'updated_at' => $kini]);
        }
        flash('success', 'Layanan disimpan.');
        return redirect(url('pegawai/layanan'));
    }
}
