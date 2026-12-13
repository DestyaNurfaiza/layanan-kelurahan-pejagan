<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NotifikasiService
{
    public function kirim(int $userId, string $judul, string $pesan, ?string $tautan = null, string $jenis = 'info'): void
    {
        DB::table('notifikasi')->insert([
            'user_id'    => $userId,
            'judul'      => mb_substr($judul, 0, 120),
            'pesan'      => mb_substr($pesan, 0, 300),
            'tautan'     => $tautan,
            'jenis'      => $jenis,
            'created_at' => sekarang(),
        ]);
    }

    public function kirimKePegawai(string $judul, string $pesan, ?string $tautan, string $jenis = 'info', ?int $kecuali = null): void
    {
        foreach (DB::table('users')->whereIn('role', ['pegawai', 'admin'])->where('is_active', 1)->pluck('id') as $id) {
            if ((int) $id !== (int) $kecuali) {
                $this->kirim((int) $id, $judul, $pesan, $tautan, $jenis);
            }
        }
    }

    public function notifikasiStatus(int $pengajuanId, string $status, ?string $catatan, ?int $olehId): void
    {
        $p = cari_pengajuan($pengajuanId);
        if (!$p) return;
        $layanan   = $p['nama_layanan'];
        $nama      = $p['pemohon']['nama'] ?? 'Warga';
        $keWarga   = 'warga/detail?id=' . $pengajuanId;
        $keRtRw    = 'rtrw/detail?id=' . $pengajuanId;
        $kePegawai = 'pegawai/periksa?id=' . $pengajuanId;
        $sumber    = $p['sumber_pengajuan'] ?? 'mandiri';
        $diajukanOlehId = (int) ($p['diajukan_oleh_id'] ?? $p['user_id']);
        $dibantuRtRw = in_array($sumber, ['rt', 'rw'], true) && $diajukanOlehId !== (int) $p['user_id'];

        // Perubahan oleh warga sendiri atau oleh RT/RW -> kabari pegawai
        if ((int) $olehId === (int) $p['user_id'] || (int) $olehId === $diajukanOlehId) {
            if ($status === 'diajukan') {
                $perbaikan = DB::table('pengajuan_log')->where('pengajuan_id', $pengajuanId)->where('status', 'perbaikan')->exists();
                $infoSumber = $dibantuRtRw ? ' (melalui ' . label_role($sumber) . ')' : '';
                $this->kirimKePegawai(
                    $perbaikan ? 'Perbaikan masuk' : 'Pengajuan baru',
                    $nama . ($perbaikan ? ' mengirim perbaikan ' : ' mengajukan ') . $layanan . ' (' . $p['kode'] . ')' . $infoSumber . '.',
                    $kePegawai,
                    $perbaikan ? 'peringatan' : 'info'
                );
                if ($dibantuRtRw && !empty($p['email_warga'])) {
                    $this->kirim((int) $p['user_id'], 'Pengajuan dikirim oleh ' . label_role($sumber), $layanan . ' (' . $p['kode'] . ') telah diajukan ke kelurahan.', $keWarga, 'info');
                }
            }
            return;
        }

        // Perubahan oleh petugas -> kabari RT/RW (jika dibantu) dan warga (jika memiliki akun)
        $isi = [
            'diperiksa'    => ['Sedang diperiksa', $layanan . ' (' . $nama . ') sedang diperiksa petugas.', 'info'],
            'perbaikan'    => ['Perlu perbaikan', $layanan . ' (' . $nama . '): ' . ($catatan ?: 'ada data yang perlu diperbaiki.'), 'peringatan'],
            'ditolak'      => ['Pengajuan ditolak', $layanan . ' (' . $nama . '): ' . ($catatan ?: '-'), 'bahaya'],
            'menunggu_ttd' => ['Pengajuan disetujui', $layanan . ' (' . $nama . ') disetujui dengan nomor ' . ($p['nomor_surat'] ?? '-') . '. Menunggu tanda tangan Lurah.', 'sukses'],
            'siap_diambil' => ['Surat siap diambil', $layanan . ' (' . $nama . ') sudah bisa diambil di kantor kelurahan. Bawa KTP asli.', 'sukses'],
            'selesai'      => ['Selesai', $layanan . ' (' . $nama . ') sudah diambil. Terima kasih telah menggunakan layanan kami.', 'sukses'],
        ][$status] ?? null;

        if ($isi) {
            if ($status === 'siap_diambil' && ($pengingat = pengingat_materai($p['syarat_layanan'] ?? ''))) {
                $isi[1] = $pengingat . ' ' . $isi[1];
            }
            if ($dibantuRtRw) {
                $this->kirim($diajukanOlehId, $isi[0], $isi[1], $keRtRw, $isi[2]);
            }
            $this->kirim((int) $p['user_id'], $isi[0], $isi[1], $keWarga, $isi[2]);
        }
    }

    public function jumlahBaru(int $userId): int
    {
        return DB::table('notifikasi')->where('user_id', $userId)->whereNull('dibaca_at')->count();
    }

    public function idTerakhir(int $userId): int
    {
        return (int) (DB::table('notifikasi')->where('user_id', $userId)->max('id') ?? 0);
    }
}
