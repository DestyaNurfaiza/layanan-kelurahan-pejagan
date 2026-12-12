<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\Draft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Pengelolaan draft formulir & berkas sementara (dipakai oleh Warga maupun RT/RW).
 */
class DraftController extends Controller
{
    private function siapkanDraft(array $u, int $pemohonId, int $layananId, ?int $pengajuanId): Draft
    {
        // firstOrCreate menangani dua permintaan awal yang memakai scope sama.
        return Draft::firstOrCreate(
            ['scope_key' => Draft::makeScopeKey($u['id'], $pemohonId, $layananId, $pengajuanId)],
            ['user_id' => $u['id'], 'pemohon_id' => $pemohonId, 'layanan_id' => $layananId,
                'pengajuan_id' => $pengajuanId, 'data' => [], 'files' => []]
        );
    }

    /** Cek apakah pengguna boleh membuat/mengakses draft untuk pemohonId tersebut. */
    private function autorisasiPemohon(array $u, int $pemohonId, ?int $pengajuanId): ?string
    {
        if (!in_array($u['role'], ['warga', 'rt', 'rw'], true)) {
            return 'Akses ditolak.';
        }
        if (is_rtrw($u)) {
            $warga = DB::table('users')->where('id', $pemohonId)->where('role', 'warga')->first();
            if (!$warga) return 'Data warga tidak ditemukan.';
            $rwUser = normalisasi_rt_rw($u['rw'] ?? null);
            $rtUser = normalisasi_rt_rw($u['rt'] ?? null);
            $rwWarga = normalisasi_rt_rw($warga->rw ?? null);
            $rtWarga = normalisasi_rt_rw($warga->rt ?? null);
            if ($u['role'] === 'rt' && ($rwWarga !== $rwUser || $rtWarga !== $rtUser)) {
                catat_keamanan('Ketua RT mencoba mengakses draft warga di luar wilayahnya', ['pemohon_id' => $pemohonId]);
                return 'Warga berada di luar wilayah RT Anda.';
            }
            if ($u['role'] === 'rw' && $rwWarga !== $rwUser) {
                catat_keamanan('Ketua RW mencoba mengakses draft warga di luar wilayahnya', ['pemohon_id' => $pemohonId]);
                return 'Warga berada di luar wilayah RW Anda.';
            }
            if ($pengajuanId) {
                $p = cari_pengajuan($pengajuanId);
                if (!$p || (int) $p['user_id'] !== $pemohonId || (int) ($p['diajukan_oleh_id'] ?? 0) !== (int) $u['id']) {
                    return 'Pengajuan perbaikan tidak valid.';
                }
            }
            return null;
        }

        if ($pemohonId !== (int) $u['id']) {
            catat_keamanan('Warga mencoba mengakses draft milik orang lain', ['pemohon_id' => $pemohonId]);
            return 'Akses ditolak.';
        }
        if ($pengajuanId) {
            $p = cari_pengajuan($pengajuanId);
            if (!$p || (int) $p['user_id'] !== (int) $u['id']) {
                return 'Pengajuan tidak ditemukan.';
            }
        }
        return null;
    }

    /** Bersihkan draft kedaluwarsa secara berkala (tanpa menyentuh berkas pengajuan resmi). */
    public static function bersihkanKedaluwarsa(): void
    {
        $expired = Draft::whereNotNull('expires_at')->where('expires_at', '<', now())->limit(20)->get();
        foreach ($expired as $d) {
            foreach ($d->files ?? [] as $meta) {
                if (!empty($meta['path'])) {
                    $dipakai = DB::table('pengajuan_berkas')->where('file_path', $meta['path'])->exists();
                    if (!$dipakai) {
                        hapus_berkas_persyaratan($meta['path']);
                    }
                }
            }
            $d->delete();
        }
    }

    public function store(Request $request)
    {
        $u = pengguna();
        $layananId = (int) $request->input('layanan_id');
        $pengajuanId = $request->filled('pengajuan_id') ? (int) $request->input('pengajuan_id') : null;
        if ($pengajuanId) $layananId = (int) DB::table('pengajuan')->where('id', $pengajuanId)->value('layanan_id');
        $pemohonId = is_rtrw($u) ? (int) $request->input('pemohon_id', 0) : (int) $u['id'];

        if (!$layananId || !$pemohonId || !cari_layanan($layananId, !$pengajuanId)) {
            return response()->json(['success' => false, 'error' => 'Layanan atau pemohon tidak valid.'], 422);
        }
        if ($err = $this->autorisasiPemohon($u, $pemohonId, $pengajuanId)) {
            return response()->json(['success' => false, 'error' => $err], 403);
        }

        $data = [
            'keperluan' => is_string($request->input('keperluan')) ? mb_substr($request->input('keperluan'), 0, 255) : '',
            'isian'     => is_array($request->input('isian')) ? $request->input('isian') : [],
        ];

        $scopeKey = Draft::makeScopeKey($u['id'], $pemohonId, $layananId, $pengajuanId);
        $this->siapkanDraft($u, $pemohonId, $layananId, $pengajuanId);

        $draft = DB::transaction(function () use ($u, $pemohonId, $layananId, $pengajuanId, $scopeKey, $data) {
            $d = Draft::where('scope_key', $scopeKey)->lockForUpdate()->firstOrFail();
            // Hanya perbarui teks/isian, JANGAN menimpa metadata berkas dari frontend
            $d->data = $data;
            $d->expires_at = now()->addDays((int) config('kelurahan.draft_retensi_hari', 30));
            $d->save();
            return $d;
        });

        return response()->json(['success' => true, 'draft_id' => $draft->id]);
    }

    public function uploadFile(Request $request, string $syarat)
    {
        $u = pengguna();
        $layananId = (int) $request->input('layanan_id');
        $pengajuanId = $request->filled('pengajuan_id') ? (int) $request->input('pengajuan_id') : null;
        if ($pengajuanId) $layananId = (int) DB::table('pengajuan')->where('id', $pengajuanId)->value('layanan_id');
        $pemohonId = is_rtrw($u) ? (int) $request->input('pemohon_id', 0) : (int) $u['id'];
        $syaratLabel = urldecode($syarat);

        $layanan = $layananId ? cari_layanan($layananId, !$pengajuanId) : null;
        if (!$layanan || !$pemohonId) {
            return response()->json(['success' => false, 'error' => 'Layanan atau pemohon tidak valid.'], 422);
        }
        if ($err = $this->autorisasiPemohon($u, $pemohonId, $pengajuanId)) {
            return response()->json(['success' => false, 'error' => $err], 403);
        }

        // Pastikan syarat memang ada pada layanan tersebut
        $validSyarat = collect(parse_syarat($layanan['syarat']))->first(fn ($s) => $s['unggah'] && $s['label'] === $syaratLabel);
        if (!$validSyarat) {
            return response()->json(['success' => false, 'error' => 'Jenis berkas persyaratan tidak valid.'], 422);
        }

        if (!$request->hasFile('file')) {
            return response()->json(['success' => false, 'error' => 'File tidak ditemukan.'], 400);
        }

        try {
            $meta = simpan_berkas_persyaratan($request->file('file'));
        } catch (RuntimeException $ex) {
            return response()->json(['success' => false, 'error' => $ex->getMessage()], 422);
        }

        $scopeKey = Draft::makeScopeKey($u['id'], $pemohonId, $layananId, $pengajuanId);
        $this->siapkanDraft($u, $pemohonId, $layananId, $pengajuanId);
        $oldPath = null;

        $draft = DB::transaction(function () use ($u, $pemohonId, $layananId, $pengajuanId, $scopeKey, $syaratLabel, $meta, &$oldPath) {
            $d = Draft::where('scope_key', $scopeKey)->lockForUpdate()->firstOrFail();
            $files = is_array($d->files) ? $d->files : [];
            if (!empty($files[$syaratLabel]['path'])) {
                $oldPath = $files[$syaratLabel]['path'];
            }
            $files[$syaratLabel] = $meta;
            $d->files = $files;
            $d->expires_at = now()->addDays((int) config('kelurahan.draft_retensi_hari', 30));
            $d->save();
            return $d;
        });

        if ($oldPath) {
            hapus_berkas_persyaratan($oldPath);
        }

        return response()->json([
            'success'  => true,
            'draft_id' => $draft->id,
            'meta'     => [
                'nama_asli' => $meta['nama_asli'],
                'ukuran'    => $meta['ukuran'],
                'syarat'    => $syaratLabel,
            ],
        ]);
    }

    public function deleteFile(Request $request)
    {
        $u = pengguna();
        $draftId = (int) $request->input('draft_id', 0);
        $syarat = (string) $request->input('syarat', '');

        if (!$draftId || $syarat === '') {
            return response()->json(['success' => false, 'error' => 'Parameter tidak lengkap.'], 400);
        }

        $oldPath = null;
        $draft = DB::transaction(function () use ($u, $draftId, $syarat, &$oldPath) {
            $d = Draft::where('id', $draftId)->where('user_id', $u['id'])->lockForUpdate()->first();
            if (!$d) return null;
            $files = is_array($d->files) ? $d->files : [];
            if (!empty($files[$syarat]['path'])) {
                $oldPath = $files[$syarat]['path'];
                unset($files[$syarat]);
                $d->files = $files;
                $d->save();
            }
            return $d;
        });

        if (!$draft) {
            return response()->json(['success' => false, 'error' => 'Draft tidak ditemukan.'], 404);
        }

        if ($oldPath) {
            $dipakai = DB::table('pengajuan_berkas')->where('file_path', $oldPath)->exists();
            if (!$dipakai) {
                hapus_berkas_persyaratan($oldPath);
            }
        }

        return response()->json(['success' => true]);
    }

    public function previewFile(Request $request)
    {
        $u = pengguna();
        $draftId = (int) $request->query('draft_id', 0);
        $syarat = (string) $request->query('syarat', '');

        $draft = Draft::where('id', $draftId)->where('user_id', $u['id'])->first();
        $meta = $draft && is_array($draft->files) ? ($draft->files[$syarat] ?? null) : null;
        if (!$meta || empty($meta['path'])) {
            abort(404, 'Berkas draft tidak ditemukan.');
        }

        $mime = in_array($meta['mime'] ?? '', array_keys(MIME_BERKAS), true) ? $meta['mime'] : 'application/octet-stream';
        $nama = str_replace(['"', '\\', '/'], '', $meta['nama_asli'] ?? 'berkas') ?: 'berkas';
        $fallback = preg_replace('/[^\x20-\x7E]/', '_', $nama) ?: 'berkas';

        $headers = [
            'Content-Type'           => $mime,
            'Content-Disposition'    => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, $nama, $fallback),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=0, no-store',
        ];
        $cloud = app(\App\Services\SupabaseStorageService::class);
        if ($cloud->aktif()) {
            $body = $cloud->bacaPrivat($meta['path']);
            abort_if($body === null, 404, 'Berkas draft tidak ditemukan.');
            return response($body, 200, $headers);
        }
        $folder = realpath(folder_berkas());
        $file = $folder ? realpath($folder . '/' . $meta['path']) : false;
        abort_unless($file && str_starts_with($file, $folder . DIRECTORY_SEPARATOR) && is_file($file), 404, 'Berkas draft tidak ditemukan.');
        return response()->file($file, $headers);
    }
}
