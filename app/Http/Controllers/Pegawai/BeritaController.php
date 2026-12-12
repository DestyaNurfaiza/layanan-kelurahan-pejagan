<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use App\Services\SupabaseStorageService;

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
            $this->hapusVideo($b['video_file'] ?? null);
            flash('success', 'Berita dihapus.');
        } elseif ($b && $aksi === 'terbit') {
            DB::table('berita')->where('id', $id)->update(['terbit' => $b['terbit'] ? 0 : 1, 'updated_at' => sekarang()]);
            flash('success', $b['terbit'] ? 'Berita disembunyikan dari website.' : 'Berita diterbitkan.');
        }
        return redirect(url('pegawai/berita'));
    }

    private function hapusVideo(?string $path): void
    {
        $cloud = app(SupabaseStorageService::class);
        if ($cloud->aktif() && ($remote = $cloud->pathDariUrlPublik($path)) && preg_match('~^berita-video/[a-f0-9]{32}\.mp4$~', $remote)) {
            $cloud->hapus(config('services.supabase.public_bucket'), $remote);
            return;
        }
        if (!$path || !preg_match('~^assets/video/berita/[a-f0-9]{32}\.mp4$~', $path)) return;
        $file = public_path($path);
        if (is_file($file)) @unlink($file);
    }

    private function cari(int $id): ?array
    {
        if (!$id) return ['judul' => '', 'kategori' => 'Berita', 'tanggal' => date('Y-m-d'), 'gambar' => null, 'video_url' => null, 'video_file' => null, 'ringkas' => '', 'isi' => '', 'terbit' => 1];
        return baris(DB::table('berita')->where('id', $id));
    }

    public function form(Request $request)
    {
        $id = (int) $request->query('id', 0);
        $b = $this->cari($id);
        if (!$b) { flash('error', 'Berita tidak ditemukan.'); return redirect(url('pegawai/berita')); }
        return view('pegawai.berita-form', ['u' => pengguna(), 'id' => $id, 'b' => $b, 'judul' => $id ? 'Ubah berita' : 'Tulis berita', 'aktif' => 'berita']);
    }

    public function siapkanVideo(Request $request)
    {
        $data = $request->validate(['size' => ['required', 'integer', 'min:12', 'max:20971520'], 'type' => ['required', 'in:video/mp4']]);
        $cloud = app(SupabaseStorageService::class);
        abort_unless($cloud->aktif(), 404);
        $tickets = array_filter($request->session()->get('berita_video_uploads', []), fn ($v) => $v['expires'] > time());
        abort_if(count($tickets) >= 5, 429, 'Terlalu banyak unggahan video. Coba lagi nanti.');
        $id = bin2hex(random_bytes(16));
        $path = 'berita-video/'.$id.'.mp4';
        $url = $cloud->tautanUnggahVideo($path);
        $tickets[$id] = ['path' => $path, 'size' => (int) $data['size'], 'user_id' => pengguna()['id'], 'expires' => time() + 7200];
        $request->session()->put('berita_video_uploads', $tickets);
        return response()->json(['id' => $id, 'url' => $url])->header('Cache-Control', 'no-store');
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
        $videoUrl = trim($s('video_url'));
        if (!$galat && $videoUrl !== '' && !embed_video_berita($videoUrl)) $galat = 'Tautan video harus berupa URL HTTPS YouTube atau Vimeo yang valid.';
        if ($d['ringkas'] === '') $d['ringkas'] = mb_substr(preg_replace('/\s+/', ' ', $d['isi']), 0, 180);

        $gambarBaru = null;
        $videoBaru = null;
        $f = $request->file('gambar');
        $video = $request->file('video_file');
        $ticketId = (string) $request->input('video_upload', '');
        $cloud = app(SupabaseStorageService::class);
        if (!$galat && $ticketId !== '') {
            $ticket = $request->session()->get('berita_video_uploads.'.$ticketId);
            if (!$ticket || $ticket['user_id'] !== $u['id'] || $ticket['expires'] < time()) {
                $galat = 'Unggahan video kedaluwarsa. Pilih ulang video.';
            } else {
                try {
                    $cloud->periksaVideo($ticket['path'], $ticket['size']);
                    $videoBaru = $cloud->urlPublik($ticket['path']);
                } catch (RuntimeException $ex) { $galat = $ex->getMessage(); }
            }
        }
        if (!$galat && $f && !is_array($f)) {
            try { $gambarBaru = simpan_gambar_publik($f, 'berita'); }
            catch (RuntimeException $ex) { $galat = $ex->getMessage(); }
        }
        if (!$galat && $video) {
            if (is_array($video) || !$video->isValid() || $video->getSize() <= 0 || $video->getSize() > 20 * 1024 * 1024 ||
                (new \finfo(FILEINFO_MIME_TYPE))->file($video->getRealPath()) !== 'video/mp4') {
                $galat = 'Video harus MP4 valid dengan ukuran maksimal 20 MB.';
            } else {
                try {
                    if ($cloud->aktif()) {
                        $path = 'berita-video/'.bin2hex(random_bytes(16)).'.mp4';
                        $cloud->simpan(config('services.supabase.public_bucket'), $path, $video->getRealPath(), 'video/mp4');
                        $videoBaru = $cloud->urlPublik($path);
                    } else {
                    $folder = public_path('assets/video/berita');
                    if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
                        throw new RuntimeException('Folder video tidak dapat dibuat.');
                    }
                    $nama = bin2hex(random_bytes(16)) . '.mp4';
                    $video->move($folder, $nama);
                    $videoBaru = 'assets/video/berita/' . $nama;
                    }
                } catch (\Throwable $ex) { $galat = 'Video gagal disimpan.'; }
            }
        }
        if ($galat) {
            if ($gambarBaru) hapus_gambar_publik($gambarBaru);
            if ($videoBaru) $this->hapusVideo($videoBaru);
            flash('error', $galat);
            return redirect(url('pegawai/berita-form' . ($id ? '?id=' . $id : '')))->withInput();
        }

        $hapusGambar = $request->boolean('hapus_gambar');
        $hapusVideo = $request->boolean('hapus_video');
        $gambar = $gambarBaru ?? ($hapusGambar ? null : $b['gambar']);
        $videoFile = $videoBaru ?? ($hapusVideo ? null : ($b['video_file'] ?? null));
        $d['video_url'] = $hapusVideo ? null : ($videoUrl !== '' ? $videoUrl : null);
        // Video baru menggantikan video lama, dan URL yang baru dapat disimpan bersama MP4.
        $kini = sekarang();
        try {
            if ($id) {
                DB::table('berita')->where('id', $id)->update($d + ['gambar' => $gambar, 'video_file' => $videoFile, 'updated_at' => $kini]);
            } else {
                DB::table('berita')->insert($d + ['gambar' => $gambar, 'video_file' => $videoFile, 'penulis_id' => $u['id'], 'created_at' => $kini, 'updated_at' => $kini]);
            }
        } catch (\Throwable $ex) {
            if ($gambarBaru) hapus_gambar_publik($gambarBaru);
            if ($videoBaru) $this->hapusVideo($videoBaru);
            throw $ex;
        }
        if (($gambarBaru || $hapusGambar) && $b['gambar']) hapus_gambar_publik($b['gambar']);
        if (($videoBaru || $hapusVideo) && !empty($b['video_file'])) $this->hapusVideo($b['video_file']);
        if ($ticketId !== '') $request->session()->forget('berita_video_uploads.'.$ticketId);
        flash('success', $id ? 'Perubahan berita berhasil disimpan.' : 'Berita berhasil ditambahkan.');
        return redirect(url('pegawai/berita'));
    }
}
