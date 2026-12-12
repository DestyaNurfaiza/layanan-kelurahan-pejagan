<?php

namespace App\Http\Controllers\Pegawai;

use App\Exports\LaporanPengajuanExport;
use App\Exports\LaporanPengajuanWordExport;
use App\Http\Controllers\Controller;
use App\Services\LaporanPengajuanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LaporanController extends Controller
{
    public function __construct(
        protected LaporanPengajuanService $laporanService
    ) {}

    public function index(Request $request)
    {
        $u = pengguna();
        $parsed = $this->laporanService->parseFilter($request, $u, 'semua');
        if ($parsed['galat']) {
            flash('error', $parsed['galat']);
        }

        $filter = $parsed['filter'];
        $rentang = $parsed['rentang'];

        $baseQuery = $this->laporanService->bangunQuery($u, $filter, $rentang);
        $stats = $this->laporanService->hitungStatistik($baseQuery);

        $perHal = 20;
        $hal = min(max(1, (int) $request->query('hal', 1)), 100000);
        $total = $stats['total'];
        $jmlHal = max(1, (int) ceil($total / $perHal));
        $hal = min($hal, $jmlHal);

        $daftar = semua(
            (clone $baseQuery)
                ->orderByDesc('p.diajukan_at')
                ->limit($perHal)
                ->offset(($hal - 1) * $perHal)
                ->select(
                    'p.id', 'p.kode', 'p.status', 'p.keperluan', 'p.diajukan_at', 'p.disetujui_at',
                    'p.tanggal_surat', 'p.selesai_at', 'p.nomor_surat', 'p.sumber_pengajuan',
                    'p.rt_pengajuan', 'p.rw_pengajuan', 'u.nama', 'u.nik',
                    'l.nama as nama_layanan', 'penginput.nama as nama_penginput'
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
            'rt'             => $filter['rt'] ?: null,
            'rw'             => $filter['rw'] ?: null,
            'cari'           => $filter['cari'] ?: null,
        ], fn ($v) => $v !== null && $v !== '');

        $tautan = fn (array $ubah) => url('pegawai/laporan?' . http_build_query(array_merge($queryParams, $ubah)));
        $qs = $queryParams ? '?' . http_build_query($queryParams) : '';
        $exportUrl = url('pegawai/laporan/export' . $qs);
        $exportWordUrl = url('pegawai/laporan/export-word' . $qs);

        return view('pegawai.laporan', [
            'u'            => $u,
            'judul'        => 'Laporan Pengajuan Surat',
            'aktif'        => 'laporan',
            'filter'       => $filter,
            'rentang'      => $rentang,
            'stats'        => $stats,
            'daftar'       => $daftar,
            'hal'          => $hal,
            'jmlHal'       => $jmlHal,
            'total'        => $total,
            'tautan'       => $tautan,
            'exportUrl'    => $exportUrl,
            'exportWordUrl'=> $exportWordUrl,
            'semuaLayanan' => semua(DB::table('layanan')->orderBy('urutan')->orderBy('id')->select('id', 'nama', 'seksi')),
        ]);
    }

    public function export(Request $request)
    {
        $u = pengguna();
        $parsed = $this->laporanService->parseFilter($request, $u, 'semua');
        if ($parsed['galat']) {
            flash('error', $parsed['galat']);
            return redirect(url('pegawai/laporan'));
        }

        $filter = $parsed['filter'];
        $rentang = $parsed['rentang'];

        $baseQuery = $this->laporanService->bangunQuery($u, $filter, $rentang);
        $stats = $this->laporanService->hitungStatistik($baseQuery);

        if ($stats['total'] === 0) {
            flash('error', 'Tidak ada data pengajuan untuk diekspor sesuai filter yang dipilih.');
            return redirect(url('pegawai/laporan'));
        }

        $rows = $this->laporanService->ambilDataExport($baseQuery);
        $meta = [
            'periode_label' => $rentang['label'],
            'dasar_label'   => LaporanPengajuanService::DASAR_TANGGAL[$filter['dasar_tanggal']] ?? 'Tanggal pengajuan',
            'filter_teks'   => $this->laporanService->ringkasanFilterTeks($filter, $rentang),
            'dibuat_pada'   => tanggal_indo(date('Y-m-d H:i:s'), true),
            'petugas'       => $u['nama'] . ' (' . label_role($u['role']) . ')',
        ];

        $nikLengkap = $request->query('nik_lengkap') === '1' && is_pegawai($u);
        $filename = $this->laporanService->namaFileExcel($filter, $rentang);

        Log::info('Export laporan pengajuan Excel', [
            'user_id' => $u['id'],
            'role'    => $u['role'],
            'jumlah'  => $stats['total'],
            'filter'  => $filter,
        ]);

        $exporter = new LaporanPengajuanExport($rows, $stats, $rentang, $meta, $nikLengkap);

        return response()->streamDownload(function () use ($exporter) {
            $exporter->writeToOutput();
        }, $filename, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control'       => 'private, max-age=0, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportWord(Request $request)
    {
        $u = pengguna();
        $parsed = $this->laporanService->parseFilter($request, $u, 'semua');
        if ($parsed['galat']) {
            flash('error', $parsed['galat']);
            return redirect(url('pegawai/laporan'));
        }

        $filter = $parsed['filter'];
        $rentang = $parsed['rentang'];

        $baseQuery = $this->laporanService->bangunQuery($u, $filter, $rentang);
        $stats = $this->laporanService->hitungStatistik($baseQuery);

        if ($stats['total'] === 0) {
            flash('error', 'Tidak ada data pengajuan untuk diekspor sesuai filter yang dipilih.');
            return redirect(url('pegawai/laporan'));
        }

        $rows = $this->laporanService->ambilDataExport($baseQuery);
        $rekap = $this->laporanService->hitungRekapitulasi($rows, $rentang);

        $wilayahParts = [];
        if (!empty($filter['rt'])) $wilayahParts[] = 'RT ' . $filter['rt'];
        if (!empty($filter['rw'])) $wilayahParts[] = 'RW ' . $filter['rw'];

        $meta = [
            'periode_label' => $rentang['label'],
            'dasar_label'   => LaporanPengajuanService::DASAR_TANGGAL[$filter['dasar_tanggal']] ?? 'Tanggal pengajuan',
            'layanan_label' => !empty($filter['layanan']) ? (DB::table('layanan')->where('id', (int) $filter['layanan'])->value('nama') ?: 'Semua layanan') : 'Semua layanan',
            'status_label'  => (!empty($filter['status']) && $filter['status'] !== 'semua') ? label_status($filter['status']) : 'Semua status',
            'sumber_label'  => !empty($filter['sumber']) ? label_sumber_pengajuan($filter['sumber']) : 'Semua sumber',
            'wilayah_label' => $wilayahParts ? implode(' / ', $wilayahParts) : 'Semua wilayah',
            'dibuat_pada'   => tanggal_indo(date('Y-m-d H:i:s'), true),
            'petugas'       => $u['nama'] . ' (' . label_role($u['role']) . ')',
        ];

        $filename = $this->laporanService->namaFileWord($filter, $rentang);

        Log::info('Export laporan pengajuan Word', [
            'user_id' => $u['id'],
            'role'    => $u['role'],
            'jumlah'  => $stats['total'],
            'filter'  => $filter,
        ]);

        $exporter = new LaporanPengajuanWordExport($rows, $stats, $rekap, $rentang, $meta);
        $tmpFile = $exporter->saveToTempFile();

        return response()->download($tmpFile, $filename, [
            'Content-Type'           => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Cache-Control'          => 'private, max-age=0, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
    }
}
