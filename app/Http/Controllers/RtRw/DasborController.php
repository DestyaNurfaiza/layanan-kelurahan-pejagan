<?php

namespace App\Http\Controllers\RtRw;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DasborController extends Controller
{
    public function index()
    {
        $u = pengguna();
        $rw = normalisasi_rt_rw($u['rw'] ?? null);
        $rt = normalisasi_rt_rw($u['rt'] ?? null);

        $wargaQuery = DB::table('users')->where('role', 'warga');
        if ($rw) {
            $wargaQuery->where('rw', $rw);
            if ($u['role'] === 'rt' && $rt) {
                $wargaQuery->where('rt', $rt);
            }
        } else {
            $wargaQuery->whereRaw('1 = 0');
        }
        $totalWarga = $wargaQuery->count();

        $pengajuanQuery = DB::table('pengajuan as p');
        if ($u['role'] === 'rw' && $rw) {
            $pengajuanQuery->where(function ($q) use ($u, $rw) {
                $q->where('p.diajukan_oleh_id', $u['id'])
                  ->orWhere(function ($sub) use ($rw) {
                      $sub->where('p.rw_pengajuan', $rw)
                          ->whereIn('p.sumber_pengajuan', ['rt', 'rw']);
                  });
            });
        } else {
            $pengajuanQuery->where('p.diajukan_oleh_id', $u['id']);
        }

        $hitung = (clone $pengajuanQuery)
            ->groupBy('p.status')
            ->select('p.status', DB::raw('COUNT(*) as jml'))
            ->pluck('jml', 'status')
            ->all();

        $totalPengajuan = array_sum($hitung);

        $terbaru = semua(
            (clone $pengajuanQuery)
                ->join('layanan as l', 'l.id', '=', 'p.layanan_id')
                ->join('users as w', 'w.id', '=', 'p.user_id')
                ->orderByDesc('p.diajukan_at')
                ->limit(8)
                ->select(
                    'p.id', 'p.kode', 'p.status', 'p.sumber_pengajuan', 'p.diajukan_at',
                    'w.nama as nama_warga', 'w.nik as nik_warga', 'l.nama as nama_layanan'
                )
        );

        return view('rtrw.index', [
            'u'              => $u,
            'judul'          => 'Dasbor ' . label_role($u['role']),
            'aktif'          => 'dasbor',
            'segarkan'       => true,
            'totalWarga'     => $totalWarga,
            'totalPengajuan' => $totalPengajuan,
            'menunggu'       => (int) ($hitung['diajukan'] ?? 0),
            'proses'         => (int) (($hitung['diperiksa'] ?? 0) + ($hitung['menunggu_ttd'] ?? 0)),
            'perbaikan'      => (int) ($hitung['perbaikan'] ?? 0),
            'siapDiambil'    => (int) ($hitung['siap_diambil'] ?? 0),
            'selesai'        => (int) ($hitung['selesai'] ?? 0),
            'ditolak'        => (int) ($hitung['ditolak'] ?? 0),
            'terbaru'        => $terbaru,
        ]);
    }
}
