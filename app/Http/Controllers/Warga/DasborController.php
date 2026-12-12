<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

/** BERANDA WARGA (dasbor) — pengganti warga/index.php */
class DasborController extends Controller
{
    public function index()
    {
        $u = pengguna();
        $profil = profil_lengkap_user($u['id']);

        $hitung = DB::table('pengajuan')->where('user_id', $u['id'])->groupBy('status')
            ->select('status', DB::raw('COUNT(*) as jml'))->pluck('jml', 'status')->all();

        return view('warga.index', [
            'u' => $u, 'judul' => 'Beranda saya', 'aktif' => 'dasbor', 'segarkan' => true,
            'kurang' => profil_kurang($profil),
            'total'  => (int) array_sum($hitung),
            'proses' => (int) (($hitung['diajukan'] ?? 0) + ($hitung['diperiksa'] ?? 0) + ($hitung['menunggu_ttd'] ?? 0)),
            'perlu'  => (int) ($hitung['perbaikan'] ?? 0),
            'siap'   => (int) ($hitung['siap_diambil'] ?? 0),
            'terbaru' => semua(DB::table('pengajuan as p')->join('layanan as l', 'l.id', '=', 'p.layanan_id')
                ->where('p.user_id', $u['id'])->orderByDesc('p.id')->limit(5)
                ->select('p.id', 'p.kode', 'p.status', 'p.diajukan_at', 'l.nama as nama_layanan', 'l.ikon')),
            'notif' => semua(DB::table('notifikasi')->where('user_id', $u['id'])->orderByDesc('id')->limit(4)
                ->select('id', 'judul', 'pesan', 'dibaca_at', 'created_at')),
        ]);
    }
}
