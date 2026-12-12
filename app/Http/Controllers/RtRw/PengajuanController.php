<?php

namespace App\Http\Controllers\RtRw;

use App\Http\Controllers\Controller;
use App\Services\LaporanPengajuanService;
use App\Services\PengajuanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat & pemantauan pengajuan warga yang dibantu oleh Ketua RT / Ketua RW.
 */
class PengajuanController extends Controller
{
    public function __construct(
        protected PengajuanService $pengajuanService,
        protected LaporanPengajuanService $laporanService
    ) {}

    private function bolehAksesPengajuan(array $u, array $p): bool
    {
        if ((int) ($p['diajukan_oleh_id'] ?? 0) === (int) $u['id']) {
            return true;
        }
        $rwUser = normalisasi_rt_rw($u['rw'] ?? null);
        $rwPengajuan = normalisasi_rt_rw($p['rw_pengajuan'] ?? null);
        return $u['role'] === 'rw'
            && $rwUser !== null
            && $rwPengajuan === $rwUser
            && in_array($p['sumber_pengajuan'] ?? '', ['rt', 'rw'], true);
    }

    public function index(Request $request)
    {
        $u = pengguna();
        $parsed = $this->laporanService->parseFilter($request, $u, 'semua');
        if ($parsed['galat']) {
            flash('error', $parsed['galat']);
        }
        $filter  = $parsed['filter'];
        $rentang = $parsed['rentang'];

        $hal    = min(max(1, (int) $request->query('hal', 1)), 100000);
        $perHal = 20;

        $q = $this->laporanService->bangunQuery($u, $filter, $rentang);
        $total  = (clone $q)->count();
        $jmlHal = max(1, (int) ceil($total / $perHal));
        $hal    = min($hal, $jmlHal);

        $daftar = semua(
            (clone $q)->orderByDesc('p.id')
                ->limit($perHal)->offset(($hal - 1) * $perHal)
                ->select(
                    'p.id', 'p.kode', 'p.status', 'p.sumber_pengajuan', 'p.rt_pengajuan', 'p.rw_pengajuan',
                    'p.keperluan', 'p.diajukan_at', 'p.disetujui_at', 'p.updated_at', 'p.nomor_surat',
                    'u.nama as nama_warga', 'u.nik as nik_warga',
                    'l.nama as nama_layanan',
                    'penginput.nama as nama_penginput'
                )
        );

        $queryParams = array_filter([
            'periode'        => $filter['periode'] !== 'semua' ? $filter['periode'] : null,
            'dasar_tanggal'  => $filter['dasar_tanggal'] !== 'diajukan_at' ? $filter['dasar_tanggal'] : null,
            'dari_tanggal'   => $filter['dari_tanggal'] ?: null,
            'sampai_tanggal' => $filter['sampai_tanggal'] ?: null,
            'status'         => $filter['status'] !== 'semua' ? $filter['status'] : null,
            'layanan'        => $filter['layanan'] ?: null,
            'sumber'         => $filter['sumber'] ?: null,
            'rt'             => ($u['role'] === 'rw' && $filter['rt'] !== '') ? $filter['rt'] : null,
            'cari'           => $filter['cari'] ?: null,
        ], fn ($v) => $v !== null && $v !== '');

        $tautan = fn (array $ubah) => url('rtrw/pengajuan?' . http_build_query(array_merge($queryParams, $ubah)));
        $qs = $queryParams ? '?' . http_build_query($queryParams) : '';
        $exportUrl = url('rtrw/laporan/export' . $qs);
        $exportWordUrl = url('rtrw/laporan/export-word' . $qs);

        return view('rtrw.pengajuan', [
            'u'            => $u,
            'judul'        => 'Riwayat Pengajuan',
            'aktif'        => 'pengajuan',
            'segarkan'     => true,
            'filter'       => $filter,
            'rentang'      => $rentang,
            'status'       => $filter['status'],
            'cari'         => $filter['cari'],
            'daftar'       => $daftar,
            'total'        => $total,
            'hal'          => $hal,
            'jmlHal'       => $jmlHal,
            'tautan'       => $tautan,
            'exportUrl'    => $exportUrl,
            'exportWordUrl'=> $exportWordUrl,
            'semuaLayanan' => semua(DB::table('layanan')->orderBy('urutan')->orderBy('id')->select('id', 'nama', 'seksi')),
        ]);
    }

    public function detail(Request $request)
    {
        $u = pengguna();
        $p = $this->pengajuanService->cari((int) $request->query('id', 0));

        if (!$p || !$this->bolehAksesPengajuan($u, $p)) {
            if ($p) catat_keamanan('RT/RW mencoba membuka detail pengajuan di luar kewenangannya', ['pengajuan_id' => $p['id']]);
            flash('error', 'Pengajuan tidak ditemukan.');
            return redirect(url('rtrw/pengajuan'));
        }

        return view('rtrw.detail', [
            'u'         => $u,
            'p'         => $p,
            'judul'     => 'Detail ' . $p['kode'],
            'aktif'     => 'pengajuan',
            'segarkan'  => true,
            'berkas'    => $this->pengajuanService->berkas((int) $p['id']),
            'riwayat'   => $this->pengajuanService->riwayat((int) $p['id']),
            'defIsian'  => parse_isian($p['isian_layanan']),
            'bisaPerbaiki' => $p['status'] === 'perbaikan' && (int) ($p['diajukan_oleh_id'] ?? 0) === (int) $u['id'],
            'langkah'   => ['diajukan' => 'Diajukan', 'diperiksa' => 'Diperiksa', 'menunggu_ttd' => 'Ditandatangani', 'siap_diambil' => 'Siap diambil', 'selesai' => 'Selesai'],
            'posisi'    => ['diajukan' => 0, 'diperiksa' => 1, 'perbaikan' => 1, 'ditolak' => 1, 'menunggu_ttd' => 2, 'siap_diambil' => 3, 'selesai' => 4][$p['status']] ?? 0,
        ]);
    }
}
