<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\SupabaseStorageService;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * MEMBUKA BERKAS PERSYARATAN dengan aman (pengganti berkas.php).
 * Berkas disimpan di storage/app/private/berkas (tidak bisa dibuka langsung dari web).
 * Hanya pemilik pengajuan dan pegawai yang sudah login yang boleh melihatnya.
 */
class BerkasController extends Controller
{
    public function tampil(Request $request)
    {
        $u = pengguna();
        $b = baris(
            DB::table('pengajuan_berkas as b')->join('pengajuan as p', 'p.id', '=', 'b.pengajuan_id')
                ->where('b.id', (int) $request->query('id', 0))
                ->select('b.*', 'p.user_id', 'p.diajukan_oleh_id', 'p.sumber_pengajuan', 'p.rw_pengajuan')
        );

        $boleh = false;
        if ($b) {
            if (is_pegawai($u) || (int) $b['user_id'] === (int) $u['id']) {
                $boleh = true;
            } elseif (is_rtrw($u)) {
                $boleh = (int) ($b['diajukan_oleh_id'] ?? 0) === (int) $u['id']
                    || ($u['role'] === 'rw'
                        && normalisasi_rt_rw($b['rw_pengajuan'] ?? null) === normalisasi_rt_rw($u['rw'] ?? null)
                        && in_array($b['sumber_pengajuan'] ?? '', ['rt', 'rw'], true));
            }
        }

        // Cegah IDOR: hanya pemilik pengajuan, RT/RW berwenang, atau pegawai yang boleh membuka berkas
        if (!$b || !$boleh) {
            if ($b) catat_keamanan('Mencoba membuka berkas milik orang lain', ['berkas_id' => $b['id']]);
            abort(404, 'Berkas tidak ditemukan.');
        }

        $mime = in_array($b['mime'], array_keys(MIME_BERKAS), true) ? $b['mime'] : 'application/octet-stream';
        $nama = str_replace(['"', '\\', '/'], '', $b['nama_asli']) ?: 'berkas';
        $fallback = preg_replace('/[^\x20-\x7E]/', '_', $nama) ?: 'berkas';
        $jenis = $request->has('unduh') ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE;

        $headers = [
            'Content-Type'            => $mime,
            'Content-Disposition'     => HeaderUtils::makeDisposition($jenis, $nama, $fallback),
            'X-Content-Type-Options'  => 'nosniff',
            'Cache-Control'           => 'private, max-age=0, no-store',
        ];

        $cloud = app(SupabaseStorageService::class);
        if ($cloud->aktif()) {
            $isi = $cloud->bacaPrivat($b['file_path']);
            abort_if($isi === null, 404, 'Berkas tidak ditemukan.');
            return response($isi, 200, $headers);
        }

        // Cegah path traversal pada penyimpanan lokal.
        $folder = realpath(folder_berkas());
        $file = $folder ? realpath($folder.'/'.$b['file_path']) : false;
        abort_if(!$file || !str_starts_with($file, $folder.DIRECTORY_SEPARATOR) || !is_file($file), 404, 'Berkas tidak ditemukan.');

        return response()->file($file, $headers);
    }
}
