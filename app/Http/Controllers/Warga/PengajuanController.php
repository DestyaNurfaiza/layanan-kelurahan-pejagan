<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Services\LaporanPengajuanService;
use App\Services\PengajuanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** DAFTAR PENGAJUAN SAYA (warga/pengajuan.php) dan DETAIL PENGAJUAN (warga/detail.php) */
class PengajuanController extends Controller
{
    public function __construct(
        protected PengajuanService $pengajuanService,
        protected LaporanPengajuanService $laporanService
    ) {}

    public function index(Request $request)
    {
        $u = pengguna();
        $parsed = $this->laporanService->parseFilter($request, $u, 'semua');
        if ($parsed['galat']) {
            flash('error', $parsed['galat']);
        }
        $filter  = $parsed['filter'];
        $rentang = $parsed['rentang'];

        $q = $this->laporanService->bangunQuery($u, $filter, $rentang);
        $total = (clone $q)->count();

        $daftar = semua(
            (clone $q)->orderByDesc('p.id')
                ->limit(100)
                ->select('p.id', 'p.kode', 'p.status', 'p.keperluan', 'p.diajukan_at', 'p.disetujui_at', 'p.updated_at', 'l.nama as nama_layanan')
        );

        return view('warga.pengajuan', [
            'u'            => $u,
            'judul'        => 'Pengajuan saya',
            'aktif'        => 'pengajuan',
            'segarkan'     => true,
            'filter'       => $filter,
            'rentang'      => $rentang,
            'total'        => $total,
            'daftar'       => $daftar,
            'semuaLayanan' => semua(DB::table('layanan')->orderBy('urutan')->orderBy('id')->select('id', 'nama', 'seksi')),
        ]);
    }

    public function detail(Request $request)
    {
        $u = pengguna();
        $p = $this->pengajuanService->cari((int) $request->query('id', 0));
        // Cegah IDOR: hanya pemilik pengajuan
        if (!$p || (int) $p['user_id'] !== (int) $u['id']) {
            if ($p) catat_keamanan('Warga mencoba membuka pengajuan milik orang lain', ['pengajuan_id' => $p['id']]);
            flash('error', 'Pengajuan tidak ditemukan.');
            return redirect(url('warga/pengajuan'));
        }

        return view('warga.detail', [
            'u' => $u, 'p' => $p, 'judul' => 'Pengajuan ' . $p['kode'], 'aktif' => 'pengajuan', 'segarkan' => true,
            'berkas'   => $this->pengajuanService->berkas($p['id']),
            'riwayat'  => $this->pengajuanService->riwayat($p['id']),
            'defIsian' => parse_isian($p['isian_layanan']),
            // Langkah progres
            'langkah'  => ['diajukan' => 'Diajukan', 'diperiksa' => 'Diperiksa', 'menunggu_ttd' => 'Ditandatangani', 'siap_diambil' => 'Siap diambil', 'selesai' => 'Selesai'],
            'posisi'   => ['diajukan' => 0, 'diperiksa' => 1, 'perbaikan' => 1, 'ditolak' => 1, 'menunggu_ttd' => 2, 'siap_diambil' => 3, 'selesai' => 4][$p['status']] ?? 0,
        ]);
    }
}
