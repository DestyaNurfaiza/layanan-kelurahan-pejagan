<?php

namespace App\Services;

use App\Models\Draft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class PengajuanService
{
    public function cari(int $id): ?array
    {
        $p = baris(
            DB::table('pengajuan as p')
                ->join('layanan as l', 'l.id', '=', 'p.layanan_id')
                ->join('users as u', 'u.id', '=', 'p.user_id')
                ->leftJoin('users as pt', 'pt.id', '=', 'p.petugas_id')
                ->leftJoin('users as penginput', 'penginput.id', '=', 'p.diajukan_oleh_id')
                ->where('p.id', $id)
                ->select(
                    'p.*', 'l.nama as nama_layanan', 'l.slug', 'l.kode_surat', 'l.isian as isian_layanan',
                    'l.seksi', 'l.jenis', 'l.mengetahui', 'l.syarat as syarat_layanan', 'l.template',
                    'u.email as email_warga', 'u.nama as nama_akun', 'pt.nama as nama_petugas',
                    'penginput.nama as nama_penginput', 'penginput.role as role_penginput'
                )
        );
        if (!$p) return null;
        $p['pemohon'] = json_decode($p['data_pemohon'], true) ?: [];
        $p['isian']   = json_decode($p['data_isian'], true) ?: [];
        return $p;
    }

    public function berkas(int $pengajuanId): array
    {
        return semua(DB::table('pengajuan_berkas')->where('pengajuan_id', $pengajuanId)->orderBy('id'));
    }

    public function riwayat(int $pengajuanId): array
    {
        return semua(
            DB::table('pengajuan_log as l')->leftJoin('users as u', 'u.id', '=', 'l.oleh_id')
                ->where('l.pengajuan_id', $pengajuanId)->orderBy('l.id')
                ->select('l.*', 'u.nama as nama_oleh', 'u.role as role_oleh')
        );
    }

    public function buatKodeBaru(): string
    {
        return 'PJ' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
    }

    public function ubahStatus(int $pengajuanId, string $status, ?string $catatan, ?int $olehId, array $tambahan = []): void
    {
        $kini = sekarang();
        $ubah = ['status' => $status, 'updated_at' => $kini];

        if (in_array($status, ['perbaikan', 'ditolak'], true)) {
            $ubah['catatan'] = $catatan;
        }
        if ($status === 'menunggu_ttd') {
            $ubah['disetujui_at'] = $kini;
        }
        if ($status === 'siap_diambil') {
            $ubah['ditandatangani_at'] = $kini;
            $ubah['siap_diambil_at'] = $kini;
        }
        if ($status === 'ditolak') {
            $ubah['ditolak_at'] = $kini;
        }
        if ($status === 'selesai') {
            $ubah['selesai_at'] = $kini;
        }

        foreach ($tambahan as $k => $v) {
            if (in_array($k, ['nomor_surat', 'tanggal_surat', 'petugas_id'], true)) {
                $ubah[$k] = $v;
            }
        }

        DB::transaction(function () use ($pengajuanId, $status, $catatan, $olehId, $kini, $ubah) {
            DB::table('pengajuan')->where('id', $pengajuanId)->update($ubah);
            DB::table('pengajuan_log')->insert([
                'pengajuan_id' => $pengajuanId,
                'status'       => $status,
                'catatan'      => $catatan,
                'oleh_id'      => $olehId,
                'created_at'   => $kini,
            ]);
        });

        notifikasi_status($pengajuanId, $status, $catatan, $olehId);

        if (in_array($status, ['perbaikan', 'ditolak', 'siap_diambil'], true)) {
            kabari_warga($pengajuanId);
        }
    }

    public function setujuiDenganNomorSurat(array $p, int $olehId): string
    {
        return Cache::lock('nomor-surat', 15)->block(10, function () use ($p, $olehId) {
            $tahun = date('Y');
            $urut = DB::table('pengajuan')->whereNotNull('nomor_surat')
                ->whereBetween('tanggal_surat', ["$tahun-01-01", "$tahun-12-31"])->count() + 1;
            $nomor = strtr((string) kel('format_nomor_surat'), [
                '{kode}'  => $p['kode_surat'],
                '{urut}'  => str_pad((string) $urut, 4, '0', STR_PAD_LEFT),
                '{no}'    => (string) $urut,
                '{bulan}' => bulan_romawi((int) date('n')),
                '{tahun}' => $tahun,
            ]);
            $this->ubahStatus((int) $p['id'], 'menunggu_ttd', 'Berkas lengkap. Nomor surat: ' . $nomor, $olehId,
                ['nomor_surat' => $nomor, 'tanggal_surat' => date('Y-m-d'), 'petugas_id' => $olehId]);
            return $nomor;
        });
    }

    public function tabelAhliWaris(array $baris, bool $kolomTtd = false): string
    {
        if (!$baris) return '<p>-</p>';
        $html = '<table class="tabel-waris"><thead><tr><th>No</th><th>Nama</th><th>Hubungan dengan pewaris</th><th>Tempat, tanggal lahir</th>'
              . ($kolomTtd ? '<th style="width:110px">Tanda tangan</th>' : '') . '</tr></thead><tbody>';
        foreach (array_values($baris) as $i => $r) {
            $ttl = trim(($r['tempat_lahir'] ?? '') . (($r['tanggal_lahir'] ?? '') !== '' ? ', ' . tanggal_indo($r['tanggal_lahir']) : ''), ', ');
            $html .= '<tr><td>' . ($i + 1) . '</td><td>' . e($r['nama'] ?? '') . '</td><td>' . e($r['hubungan'] ?? '') . '</td><td>' . e($ttl ?: '-') . '</td>'
                   . ($kolomTtd ? '<td style="height:34px">' . ($i + 1) . '.</td>' : '') . '</tr>';
        }
        return $html . '</tbody></table>';
    }

    public function isiSurat(array $p): string
    {
        $isianDef = parse_isian($p['isian_layanan']);
        $ganti = ['{keperluan}' => e($p['keperluan']), '{nama_kelurahan}' => e(kel('nama')), '{wilayah}' => e(wilayah_lengkap())];
        foreach ($p['pemohon'] as $k => $v) {
            if (!is_array($v)) $ganti['{' . $k . '}'] = e((string) $v);
        }
        $tabelWaris = '';
        foreach ($isianDef as $d) {
            if ($d['tipe'] === 'ahli_waris') {
                $tabelWaris = $this->tabelAhliWaris(is_array($p['isian'][$d['kode']] ?? null) ? $p['isian'][$d['kode']] : [], ($p['jenis'] ?? '') === 'pernyataan');
            } else {
                $ganti['{' . $d['kode'] . '}'] = '<b>' . e(nilai_isian($d, $p['isian'])) . '</b>';
            }
        }
        $html = '';
        foreach (preg_split('/\R/', $p['template']) as $baris) {
            $baris = trim($baris);
            if ($baris === '') continue;
            if ($baris === '{tabel_ahli_waris}') { $html .= $tabelWaris; continue; }
            $html .= '<p class="paragraf">' . strtr(e($baris), $ganti) . '</p>';
        }
        return $html;
    }

    /**
     * Proses finalisasi pengajuan (dipakai bersama oleh Warga dan RT/RW).
     * Mengembalikan ['ok' => bool, 'id' => int|null, 'galat' => string|null, 'lamaInput' => array].
     */
    public function prosesPengajuan(
        Request $request,
        array $pemohonUser,
        array $layanan,
        ?array $edit,
        array $aktor,
        string $sumberPengajuan,
        ?Draft $draft = null,
        string $pesanSetuju = 'Centang pernyataan bahwa data yang kamu isi benar.'
    ): array {
        $defIsian  = parse_isian($layanan['isian']);
        $defSyarat = parse_syarat($layanan['syarat']);
        $keperluan = mb_substr(trim(preg_replace('/\s+/', ' ', is_string($request->input('keperluan')) ? $request->input('keperluan') : '')), 0, 255);
        $masuk     = is_array($request->input('isian')) ? $request->input('isian') : [];
        [$isian, $galat] = validasi_isian($defIsian, $masuk);
        $lamaInput = ['keperluan' => $keperluan, 'isian' => $masuk];

        if (!$galat && mb_strlen($keperluan) < 3) {
            $galat = 'Tulis keperluan surat (contoh: pengajuan KUR di Bank BRI).';
        }
        if (!$galat && !$request->filled('setuju')) {
            $galat = $pesanSetuju;
        }

        // Berkas yang sudah ada (mode perbaikan), dikelompokkan per syarat
        $berkasLama = [];
        if ($edit) {
            foreach ($this->berkas((int) $edit['id']) as $b) {
                $berkasLama[$b['syarat']] = $b;
            }
        }

        $draftFiles = is_array($draft?->files) ? $draft->files : [];
        $fileBaru = [];
        $fileDariDraft = [];

        if (!$galat) {
            try {
                foreach ($defSyarat as $i => $s) {
                    if (!$s['unggah']) continue;
                    $f = $request->file('berkas.' . $i);
                    if (is_array($f)) $f = null;

                    if ($f) {
                        $fileBaru[$s['label']] = simpan_berkas_persyaratan($f);
                    } elseif (isset($draftFiles[$s['label']]['path']) && $this->berkasDraftValid($draftFiles[$s['label']])) {
                        $fileDariDraft[$s['label']] = $draftFiles[$s['label']];
                    } elseif ($s['wajib'] && !isset($berkasLama[$s['label']])) {
                        throw new RuntimeException('Unggah berkas: ' . $s['label'] . '.');
                    }
                }
            } catch (RuntimeException $ex) {
                $galat = $ex->getMessage();
            }
        }

        if ($galat) {
            foreach ($fileBaru as $fb) {
                hapus_berkas_persyaratan($fb['path']);
            }
            return ['ok' => false, 'id' => null, 'galat' => $galat, 'lamaInput' => $lamaInput];
        }

        $semuaFileMasuk = $fileDariDraft + $fileBaru;
        $kini = sekarang();
        $hapusFile = [];
        $rtSnapshot = normalisasi_rt_rw($pemohonUser['rt'] ?? null);
        $rwSnapshot = normalisasi_rt_rw($pemohonUser['rw'] ?? null);

        try {
            $id = DB::transaction(function () use (
                $edit, $pemohonUser, $layanan, $keperluan, $isian, $semuaFileMasuk,
                $berkasLama, $kini, &$hapusFile, $aktor, $sumberPengajuan, $rtSnapshot, $rwSnapshot, $draft
            ) {
                $pemohon = json_encode(snapshot_pemohon($pemohonUser), JSON_UNESCAPED_UNICODE);
                $dataIsian = json_encode($isian, JSON_UNESCAPED_UNICODE);

                if ($edit) {
                    $id = (int) $edit['id'];
                    DB::table('pengajuan')->where('id', $id)->update([
                        'keperluan'    => $keperluan,
                        'data_pemohon' => $pemohon,
                        'data_isian'   => $dataIsian,
                        'rt_pengajuan' => $rtSnapshot,
                        'rw_pengajuan' => $rwSnapshot,
                        'updated_at'   => $kini,
                    ]);
                } else {
                    $id = (int) DB::table('pengajuan')->insertGetId([
                        'kode'             => $this->buatKodeBaru(),
                        'user_id'          => (int) $pemohonUser['id'],
                        'diajukan_oleh_id' => (int) $aktor['id'],
                        'sumber_pengajuan' => $sumberPengajuan,
                        'rt_pengajuan'     => $rtSnapshot,
                        'rw_pengajuan'     => $rwSnapshot,
                        'layanan_id'       => (int) $layanan['id'],
                        'status'           => 'diajukan',
                        'keperluan'        => $keperluan,
                        'data_pemohon'     => $pemohon,
                        'data_isian'       => $dataIsian,
                        'diajukan_at'      => $kini,
                        'updated_at'       => $kini,
                    ]);
                }

                foreach ($semuaFileMasuk as $syarat => $fb) {
                    if (isset($berkasLama[$syarat])) {
                        DB::table('pengajuan_berkas')->where('id', $berkasLama[$syarat]['id'])->delete();
                        $hapusFile[] = $berkasLama[$syarat]['file_path'];
                    }
                    DB::table('pengajuan_berkas')->insert([
                        'pengajuan_id' => $id,
                        'syarat'       => $syarat,
                        'file_path'    => $fb['path'],
                        'nama_asli'    => $fb['nama_asli'],
                        'mime'         => $fb['mime'],
                        'ukuran'       => $fb['ukuran'],
                        'created_at'   => $kini,
                    ]);
                }

                if ($draft) {
                    // Hapus file draft yang tergantikan oleh upload baru
                    foreach ($draft->files ?? [] as $syaratDraft => $metaDraft) {
                        if (isset($fileBaru[$syaratDraft]) && !empty($metaDraft['path'])) {
                            $hapusFile[] = $metaDraft['path'];
                        }
                    }
                    $draft->delete();
                }

                return $id;
            });
        } catch (Throwable $ex) {
            foreach ($fileBaru as $fb) {
                hapus_berkas_persyaratan($fb['path']);
            }
            throw $ex;
        }

        foreach ($hapusFile as $path) {
            hapus_berkas_persyaratan($path);
        }

        $catatanLog = $edit
            ? ($sumberPengajuan === 'mandiri' ? 'Pengajuan diperbaiki dan dikirim ulang oleh pemohon.' : 'Pengajuan diperbaiki dan dikirim ulang oleh ' . label_role($aktor['role']) . '.')
            : ($sumberPengajuan === 'mandiri' ? null : 'Diajukan melalui ' . label_role($aktor['role']) . ' (' . $aktor['nama'] . ').');

        $this->ubahStatus($id, 'diajukan', $catatanLog, (int) $aktor['id']);

        return ['ok' => true, 'id' => $id, 'galat' => null, 'lamaInput' => $lamaInput];
    }

    /** Metadata berasal dari draft milik pemohon; periksa penyimpanan yang aktif. */
    public function berkasDraftValid(array $meta): bool
    {
        $path = $meta['path'] ?? '';
        if (!is_string($path) || $path === '' || str_contains($path, '..')) {
            return false;
        }
        $cloud = app(SupabaseStorageService::class);
        if ($cloud->aktif()) return $cloud->infoPrivat($path) !== null;
        $folder = realpath(folder_berkas());
        $file = $folder ? realpath($folder . '/' . $path) : false;
        return $file && str_starts_with($file, $folder . DIRECTORY_SEPARATOR) && is_file($file);
    }
}
