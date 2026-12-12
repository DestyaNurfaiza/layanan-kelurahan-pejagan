<?php

namespace App\Http\Controllers\RtRw;

use App\Http\Controllers\Controller;
use App\Models\Draft;
use App\Services\PengajuanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pengajuan surat oleh Ketua RT / Ketua RW atas nama warga:
 * - Tahap 1 (?): Pilih warga di wilayahnya
 * - Tahap 2 (?warga=ID): Pilih jenis surat aktif
 * - Tahap 3 & 4 (?warga=ID&layanan=ID atau ?edit=ID): Isi formulir, unggah berkas, kirim ke kelurahan
 */
class AjukanController extends Controller
{
    public function __construct(
        protected PengajuanService $pengajuanService
    ) {}

    private function wargaDalamWilayah(array $u, int $wargaId): ?array
    {
        $w = baris(DB::table('users')->where('id', $wargaId)->where('role', 'warga'));
        if (!$w) return null;

        $rwUser  = normalisasi_rt_rw($u['rw'] ?? null);
        $rtUser  = normalisasi_rt_rw($u['rt'] ?? null);
        $rwWarga = normalisasi_rt_rw($w['rw'] ?? null);
        $rtWarga = normalisasi_rt_rw($w['rt'] ?? null);

        if (!$rwUser || $rwWarga !== $rwUser) return null;
        if ($u['role'] === 'rt' && (!$rtUser || $rtWarga !== $rtUser)) return null;

        unset($w['password_hash'], $w['google_id']);
        return $w;
    }

    private function siapkan(Request $request, array $u): array
    {
        $edit = null;
        $warga = null;
        $layanan = null;

        if ((int) $request->input('edit', 0)) {
            $edit = $this->pengajuanService->cari((int) $request->input('edit'));
            if (!$edit || (int) ($edit['diajukan_oleh_id'] ?? 0) !== (int) $u['id']) {
                if ($edit) catat_keamanan('RT/RW mencoba memperbaiki pengajuan yang bukan tanggung jawabnya', ['pengajuan_id' => $edit['id']]);
                flash('error', 'Pengajuan tidak ditemukan.');
                return [null, null, null, redirect(url('rtrw/pengajuan'))];
            }
            if ($edit['status'] !== 'perbaikan') {
                flash('info', 'Pengajuan ini tidak sedang dalam tahap perbaikan.');
                return [null, null, null, redirect(url('rtrw/detail?id=' . $edit['id']))];
            }
            $warga = $this->wargaDalamWilayah($u, (int) $edit['user_id']);
            if (!$warga) {
                flash('error', 'Warga berada di luar wilayah Anda.');
                return [null, null, null, redirect(url('rtrw/pengajuan'))];
            }
            $layanan = cari_layanan((int) $edit['layanan_id'], false);
        } else {
            $wargaId = (int) $request->input('warga', 0);
            if ($wargaId) {
                $warga = $this->wargaDalamWilayah($u, $wargaId);
                if (!$warga) {
                    catat_keamanan('RT/RW mencoba mengajukan surat untuk warga di luar wilayahnya', ['warga_id' => $wargaId]);
                    flash('error', 'Data warga tidak ditemukan atau berada di luar wilayah Anda.');
                    return [null, null, null, redirect(url('rtrw/ajukan'))];
                }
            }
            $layananId = (int) $request->input('layanan', 0);
            if ($layananId) {
                $layanan = cari_layanan($layananId);
            }
        }

        if ($warga && $layanan && profil_kurang($warga, ['no_hp'])) {
            flash('info', 'Data identitas warga belum lengkap. Lengkapi terlebih dahulu sebelum mengajukan surat.');
            return [null, null, null, redirect(url('rtrw/warga/form?id=' . $warga['id'] . '&lanjut_ajukan=1'))];
        }

        return [$warga, $layanan, $edit, null];
    }

    public function form(Request $request)
    {
        $u = pengguna();
        [$warga, $layanan, $edit, $alih] = $this->siapkan($request, $u);
        if ($alih) return $alih;

        $data = [
            'u'       => $u,
            'judul'   => $layanan ? ($edit ? 'Perbaiki: ' : 'Ajukan: ') . $layanan['nama'] : 'Ajukan Surat Atas Nama Warga',
            'aktif'   => 'ajukan',
            'warga'   => $warga,
            'layanan' => $layanan,
            'edit'    => $edit,
        ];

        if (!$warga) {
            // Tahap 1: Cari & pilih warga di wilayahnya
            $rw = normalisasi_rt_rw($u['rw'] ?? null);
            $rt = normalisasi_rt_rw($u['rt'] ?? null);
            $cari = mb_substr(trim(is_string($request->query('cari')) ? $request->query('cari') : ''), 0, 100);

            $q = DB::table('users')->where('role', 'warga');
            if ($rw) {
                $q->where('rw', $rw);
                if ($u['role'] === 'rt' && $rt) $q->where('rt', $rt);
            } else {
                $q->whereRaw('1 = 0');
            }
            if ($cari !== '') {
                $pola = like_aman($cari);
                $q->where(fn ($w) => $w->where('nama', 'like', $pola)->orWhere('nik', 'like', $pola));
            }
            $daftarWarga = semua($q->orderBy('rt')->orderBy('nama')->limit(50));
            foreach ($daftarWarga as &$dw) unset($dw['password_hash'], $dw['google_id']);

            $data += ['daftarWarga' => $daftarWarga, 'cari' => $cari];
        } elseif (!$layanan) {
            // Tahap 2: Pilih jenis surat
            $data['daftarLayanan'] = layanan_aktif();
        } else {
            // Tahap 3: Formulir + draft
            $scopeKey = Draft::makeScopeKey($u['id'], (int) $warga['id'], (int) $layanan['id'], $edit ? (int) $edit['id'] : null);
            $draft = Draft::where('scope_key', $scopeKey)->where('user_id', $u['id'])->first();

            $berkasLama = [];
            if ($edit) {
                foreach ($this->pengajuanService->berkas((int) $edit['id']) as $b) {
                    $berkasLama[$b['syarat']] = $b;
                }
            }
            $oldIsian = old('isian');
            $draftData = is_array($draft?->data) ? $draft->data : [];
            $draftFiles = is_array($draft?->files) ? $draft->files : [];

            $data += [
                'defIsian'   => parse_isian($layanan['isian']),
                'defSyarat'  => parse_syarat($layanan['syarat']),
                'nilaiIsian' => is_array($oldIsian) ? $oldIsian : ($draftData['isian'] ?? ($edit['isian'] ?? [])),
                'keperluan'  => old('keperluan', $draftData['keperluan'] ?? ($edit['keperluan'] ?? '')),
                'berkasLama' => $berkasLama,
                'draftFiles' => $draftFiles,
                'pemohon'    => snapshot_pemohon($warga),
                'draft'      => $draft,
            ];
        }

        return view('rtrw.ajukan', $data);
    }

    public function simpan(Request $request)
    {
        $u = pengguna();
        [$warga, $layanan, $edit, $alih] = $this->siapkan($request, $u);
        if ($alih) return $alih;
        if (!$warga || !$layanan) return redirect(url('rtrw/ajukan'));

        $scopeKey = Draft::makeScopeKey($u['id'], (int) $warga['id'], (int) $layanan['id'], $edit ? (int) $edit['id'] : null);
        $draft = Draft::where('scope_key', $scopeKey)->where('user_id', $u['id'])->first();

        $hasil = $this->pengajuanService->prosesPengajuan(
            $request,
            $warga,
            $layanan,
            $edit,
            $u,
            $u['role'] === 'rw' ? 'rw' : 'rt',
            $draft,
            'Centang pernyataan bahwa warga telah memberikan izin dan data yang diisi benar.'
        );

        $kembali = $edit
            ? 'rtrw/ajukan?edit=' . $edit['id']
            : 'rtrw/ajukan?warga=' . $warga['id'] . '&layanan=' . $layanan['id'];

        if (!$hasil['ok']) {
            flash('error', $hasil['galat']);
            return redirect(url($kembali))->withInput($hasil['lamaInput']);
        }

        flash('success', $edit ? 'Perbaikan pengajuan warga berhasil dikirim.' : 'Pengajuan atas nama ' . $warga['nama'] . ' berhasil dikirim ke kelurahan.');
        return redirect(url('rtrw/detail?id=' . $hasil['id']));
    }
}
