<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

/** DASBOR PEGAWAI (pegawai/index.php) */
class DasborController extends Controller
{
    public function index()
    {
        $hitung = DB::table('pengajuan')->groupBy('status')->select('status', DB::raw('COUNT(*) as jml'))->pluck('jml', 'status')->all();

        return view('pegawai.index', [
            'u' => pengguna(), 'judul' => 'Dasbor', 'aktif' => 'dasbor', 'segarkan' => true,
            'perluPeriksa' => (int) (($hitung['diajukan'] ?? 0) + ($hitung['diperiksa'] ?? 0)),
            'menungguTtd'  => (int) ($hitung['menunggu_ttd'] ?? 0),
            'siapDiambil'  => (int) ($hitung['siap_diambil'] ?? 0),
            'selesaiBulan' => DB::table('pengajuan')->where('status', 'selesai')->where('selesai_at', '>=', date('Y-m-01 00:00:00'))->count(),
            'terbaru' => semua(DB::table('pengajuan as p')->join('layanan as l', 'l.id', '=', 'p.layanan_id')
                ->orderByDesc('p.diajukan_at')->limit(6)
                ->select('p.id', 'p.kode', 'p.status', 'p.diajukan_at', 'p.data_pemohon', 'l.nama as nama_layanan')),
            'agenda' => semua(DB::table('pengajuan as p')->join('layanan as l', 'l.id', '=', 'p.layanan_id')
                ->whereIn('p.status', ['menunggu_ttd', 'siap_diambil'])->orderBy('p.updated_at')->limit(5)
                ->select('p.id', 'p.status', 'p.data_pemohon', 'l.nama as nama_layanan')),
        ]);
    }
}
