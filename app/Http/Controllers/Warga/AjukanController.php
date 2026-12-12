<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\Draft;
use App\Services\PengajuanService;
use Illuminate\Http\Request;

/**
 * AJUKAN SURAT (warga/ajukan)
 * - Tanpa parameter        : pilih jenis surat
 * - ?layanan=ID            : isi formulir & unggah berkas
 * - ?edit=ID_PENGAJUAN     : perbaiki pengajuan yang diminta perbaikan oleh petugas
 */
class AjukanController extends Controller
{
    public function __construct(
        protected PengajuanService $pengajuanService
    ) {}

    /** Menentukan layanan & pengajuan yang diperbaiki. Mengembalikan [layanan, edit, redirect|null]. */
    private function siapkan(Request $request, array $u): array
    {
        $edit = null;
        if ((int) $request->input('edit', 0)) {
            $edit = cari_pengajuan((int) $request->input('edit'));
            // Cegah IDOR: hanya pemilik pengajuan yang boleh memperbaiki
            if (!$edit || (int) $edit['user_id'] !== (int) $u['id']) {
                if ($edit) catat_keamanan('Warga mencoba memperbaiki pengajuan milik orang lain', ['pengajuan_id' => $edit['id']]);
                flash('error', 'Pengajuan tidak ditemukan.');
                return [null, null, redirect(url('warga/pengajuan'))];
            }
            if ($edit['status'] !== 'perbaikan') {
                flash('info', 'Pengajuan ini tidak sedang dalam tahap perbaikan.');
                return [null, null, redirect(url('warga/detail?id=' . $edit['id']))];
            }
            $layanan = cari_layanan((int) $edit['layanan_id'], false);
        } else {
            $layanan = (int) $request->input('layanan', 0) ? cari_layanan((int) $request->input('layanan')) : null;
        }

        // Profil wajib lengkap
        if ($layanan && profil_kurang(profil_lengkap_user($u['id']))) {
            flash('info', 'Lengkapi profil kamu dulu. Data ini otomatis dipakai di surat.');
            return [null, null, redirect(url('warga/profil?lanjut=' . $layanan['id']))];
        }
        return [$layanan, $edit, null];
    }

    public function form(Request $request)
    {
        $u = pengguna();
        [$layanan, $edit, $alih] = $this->siapkan($request, $u);
        if ($alih) return $alih;

        $draft = null;
        if ($layanan) {
            $scopeKey = Draft::makeScopeKey($u['id'], $u['id'], (int) $layanan['id'], $edit ? (int) $edit['id'] : null);
            $draft = Draft::where('scope_key', $scopeKey)
                ->where('user_id', $u['id'])
                ->first();
        }

        $data = ['u' => $u, 'judul' => $layanan ? $layanan['nama'] : 'Ajukan surat', 'aktif' => 'ajukan', 'layanan' => $layanan, 'edit' => $edit];

        if (!$layanan) {
            $data['daftarLayanan'] = layanan_aktif();
        } else {
            $berkasLama = [];
            if ($edit) foreach (berkas_pengajuan($edit['id']) as $b) $berkasLama[$b['syarat']] = $b;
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
                'pemohon'    => snapshot_pemohon(profil_lengkap_user($u['id'])),
                'draft'      => $draft,
            ];
        }
        return view('warga.ajukan', $data);
    }

    public function simpan(Request $request)
    {
        $u = pengguna();
        [$layanan, $edit, $alih] = $this->siapkan($request, $u);
        if ($alih) return $alih;
        if (!$layanan) return redirect(url('warga/ajukan'));

        $profil   = profil_lengkap_user($u['id']);
        $scopeKey = Draft::makeScopeKey($u['id'], $u['id'], (int) $layanan['id'], $edit ? (int) $edit['id'] : null);
        $draft    = Draft::where('scope_key', $scopeKey)->where('user_id', $u['id'])->first();

        $hasil = $this->pengajuanService->prosesPengajuan(
            $request,
            $profil,
            $layanan,
            $edit,
            $u,
            'mandiri',
            $draft
        );

        $kembali = $edit ? 'warga/ajukan?edit=' . $edit['id'] : 'warga/ajukan?layanan=' . $layanan['id'];

        if (!$hasil['ok']) {
            flash('error', $hasil['galat']);
            return redirect(url($kembali))->withInput($hasil['lamaInput']);
        }

        flash('success', $edit ? 'Perbaikan terkirim. Petugas akan memeriksa ulang pengajuanmu.' : 'Pengajuan terkirim! Simpan kode pengajuanmu untuk memantau status.');
        return redirect(url('warga/detail?id=' . $hasil['id']));
    }
}
