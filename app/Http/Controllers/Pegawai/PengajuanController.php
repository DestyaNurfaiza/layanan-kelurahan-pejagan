<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Services\LaporanPengajuanService;
use App\Services\PengajuanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * DAFTAR PENGAJUAN (pegawai/pengajuan.php), PERIKSA (pegawai/periksa.php), CETAK (pegawai/cetak.php)
 * Alur: diajukan -> diperiksa -> (perbaikan | ditolak | menunggu_ttd) -> siap_diambil -> selesai
 */
class PengajuanController extends Controller
{
    public function __construct(
        protected PengajuanService $pengajuanService,
        protected LaporanPengajuanService $laporanService
    ) {}

    private const TAB = [
        'tindakan'     => ['Perlu diperiksa', ['diajukan', 'diperiksa']],
        'perbaikan'    => ['Perbaikan', ['perbaikan']],
        'menunggu_ttd' => ['Menunggu TTD', ['menunggu_ttd']],
        'siap_diambil' => ['Siap diambil', ['siap_diambil']],
        'selesai'      => ['Selesai', ['selesai']],
        'ditolak'      => ['Ditolak', ['ditolak']],
        'semua'        => ['Semua', []],
    ];

    public function index(Request $request)
    {
        $u      = pengguna();
        $tab    = self::TAB;
        $st     = $request->query('status', '');
        $status = is_string($st) && isset($tab[$st]) ? $st : 'tindakan';

        $parsed = $this->laporanService->parseFilter($request, $u, $status);
        if ($parsed['galat']) {
            flash('error', $parsed['galat']);
        }
        $filter  = $parsed['filter'];
        $rentang = $parsed['rentang'];

        $hal    = min(max(1, (int) $request->query('hal', 1)), 100000);
        $perHal = 20;

        $q = $this->laporanService->bangunQuery($u, $filter, $rentang, $tab[$status][1]);

        $total  = (clone $q)->count();
        $jmlHal = max(1, (int) ceil($total / $perHal));
        $hal    = min($hal, $jmlHal);

        // Urutan dari daftar putih (bukan dari input)
        $urut = in_array($status, ['tindakan', 'menunggu_ttd', 'siap_diambil'], true) ? ['p.diajukan_at', 'asc'] : ['p.updated_at', 'desc'];
        $daftar = semua((clone $q)->orderBy($urut[0], $urut[1])
            ->limit($perHal)->offset(($hal - 1) * $perHal)
            ->select(
                'p.id', 'p.kode', 'p.status', 'p.keperluan', 'p.diajukan_at', 'p.disetujui_at', 'p.updated_at', 'p.nomor_surat',
                'p.sumber_pengajuan', 'p.rt_pengajuan', 'p.rw_pengajuan',
                'u.nama', 'u.nik', 'l.nama as nama_layanan', 'penginput.nama as nama_penginput'
            ));

        // Jumlah per status mengikuti filter non-status yang sedang aktif
        $qStatus = $this->laporanService->bangunQuery($u, $filter, $rentang, []);
        $jumlahPerStatus = (clone $qStatus)->groupBy('p.status')->select('p.status', DB::raw('COUNT(*) as j'))->pluck('j', 'p.status')->all();

        $baseParams = array_filter([
            'status'         => $status,
            'periode'        => $filter['periode'] !== 'semua' ? $filter['periode'] : null,
            'dasar_tanggal'  => $filter['dasar_tanggal'] !== 'diajukan_at' ? $filter['dasar_tanggal'] : null,
            'dari_tanggal'   => $filter['dari_tanggal'] ?: null,
            'sampai_tanggal' => $filter['sampai_tanggal'] ?: null,
            'layanan'        => $filter['layanan'] ?: null,
            'sumber'         => $filter['sumber'] ?: null,
            'rw'             => $filter['rw'] ?: null,
            'rt'             => $filter['rt'] ?: null,
            'cari'           => $filter['cari'] ?: null,
        ], fn ($v) => $v !== null && $v !== '');

        $tautan = fn (array $ubah) => url('pegawai/pengajuan?' . http_build_query(array_merge($baseParams, $ubah)));
        $exportParams = $baseParams;
        if ($status === 'tindakan') {
            unset($exportParams['status']);
        }
        $exportQs = $exportParams ? '?' . http_build_query($exportParams) : '';
        $exportUrl = url('pegawai/laporan/export' . $exportQs);
        $exportWordUrl = url('pegawai/laporan/export-word' . $exportQs);

        return view('pegawai.pengajuan', [
            'u' => $u, 'judul' => 'Pengajuan surat', 'aktif' => 'pengajuan', 'segarkan' => true,
            'tab' => $tab, 'status' => $status, 'filter' => $filter, 'rentang' => $rentang,
            'layananId' => $filter['layanan'], 'sumber' => $filter['sumber'],
            'filterRw' => $filter['rw'], 'filterRt' => $filter['rt'],
            'cari' => $filter['cari'], 'hal' => $hal, 'jmlHal' => $jmlHal,
            'total' => $total, 'daftar' => $daftar, 'jumlahPerStatus' => $jumlahPerStatus,
            'tautan' => $tautan, 'exportUrl' => $exportUrl, 'exportWordUrl' => $exportWordUrl,
            'semuaLayanan' => semua(DB::table('layanan')->orderBy('urutan')->orderBy('id')->select('id', 'nama', 'seksi')),
        ]);
    }

    public function periksa(Request $request)
    {
        $u  = pengguna();
        $id = (int) $request->query('id', 0);
        $p  = $this->pengajuanService->cari($id);
        if (!$p) {
            flash('error', 'Pengajuan tidak ditemukan.');
            return redirect(url('pegawai/pengajuan'));
        }

        // Saat pertama dibuka pegawai, status otomatis menjadi "diperiksa"
        if ($p['status'] === 'diajukan') {
            $this->pengajuanService->ubahStatus($id, 'diperiksa', null, (int) $u['id'], ['petugas_id' => $u['id']]);
            $p = $this->pengajuanService->cari($id);
        }

        return view('pegawai.periksa', [
            'u' => $u, 'p' => $p, 'id' => $id, 'judul' => 'Periksa ' . $p['kode'], 'aktif' => 'pengajuan',
            'berkas'    => $this->pengajuanService->berkas($id),
            'riwayat'   => $this->pengajuanService->riwayat($id),
            'defIsian'  => parse_isian($p['isian_layanan']),
            'bisaCetak' => in_array($p['status'], ['menunggu_ttd', 'siap_diambil', 'selesai'], true),
        ]);
    }

    public function aksi(Request $request)
    {
        $u  = pengguna();
        $id = (int) $request->input('id', 0);
        $p  = $this->pengajuanService->cari($id);
        if (!$p) {
            flash('error', 'Pengajuan tidak ditemukan.');
            return redirect(url('pegawai/pengajuan'));
        }

        $aksi    = is_string($request->input('aksi')) ? $request->input('aksi') : '';
        $catatan = mb_substr(trim(is_string($request->input('catatan')) ? $request->input('catatan') : ''), 0, 2000);
        $boleh = [
            'setujui'   => ['diperiksa'],
            'perbaikan' => ['diperiksa'],
            'tolak'     => ['diperiksa'],
            'ttd'       => ['menunggu_ttd'],
            'diambil'   => ['siap_diambil'],
        ];
        $kembali = redirect(url('pegawai/periksa?id=' . $id));
        if (!isset($boleh[$aksi]) || !in_array($p['status'], $boleh[$aksi], true)) {
            flash('error', 'Aksi tidak bisa dilakukan pada status "' . label_status($p['status']) . '".');
            return $kembali;
        }
        if (in_array($aksi, ['perbaikan', 'tolak'], true) && mb_strlen($catatan) < 5) {
            flash('error', 'Tulis catatan/alasan yang jelas untuk warga.');
            return $kembali;
        }

        switch ($aksi) {
            case 'setujui':
                $validator = \Illuminate\Support\Facades\Validator::make($request->only('nomor_surat'), [
                    'nomor_surat' => ['required', 'string', 'max:60', 'regex:/^[^\p{C}<>]+$/u'],
                ], ['nomor_surat.required' => 'Nomor surat wajib diisi sesuai penomoran seksi.',
                    'nomor_surat.max' => 'Nomor surat maksimal 60 karakter.',
                    'nomor_surat.string' => 'Nomor surat harus berupa teks.',
                    'nomor_surat.regex' => 'Nomor surat mengandung karakter yang tidak valid.']);
                if ($validator->fails()) {
                    flash('error', $validator->errors()->first());
                    return $kembali->withInput();
                }
                $nomor = $this->pengajuanService->setujuiDenganNomorSurat($p, (int) $u['id'], $validator->validated()['nomor_surat']);
                flash('success', 'Pengajuan disetujui dengan nomor ' . $nomor . '. Silakan cetak surat lalu mintakan tanda tangan Lurah.');
                break;
            case 'perbaikan':
                $this->pengajuanService->ubahStatus($id, 'perbaikan', $catatan, (int) $u['id']);
                flash('success', 'Permintaan perbaikan dikirim ke warga.');
                break;
            case 'tolak':
                $this->pengajuanService->ubahStatus($id, 'ditolak', $catatan, (int) $u['id']);
                flash('success', 'Pengajuan ditolak.');
                break;
            case 'ttd':
                $this->pengajuanService->ubahStatus($id, 'siap_diambil', 'Surat sudah ditandatangani dan distempel.', (int) $u['id']);
                flash('success', 'Status diubah menjadi "Siap diambil". Warga akan melihatnya di akun mereka.');
                break;
            case 'diambil':
                $this->pengajuanService->ubahStatus($id, 'selesai', 'Surat sudah diambil oleh pemohon.', (int) $u['id']);
                flash('success', 'Pengajuan selesai.');
                break;
        }
        return $kembali;
    }

    /** CETAK SURAT (ukuran A4) */
    public function cetak(Request $request)
    {
        $id = (int) $request->query('id', 0);
        $p  = $this->pengajuanService->cari($id);
        if (!$p || !$p['nomor_surat']) {
            flash('error', 'Surat belum bisa dicetak. Setujui pengajuan terlebih dahulu.');
            return redirect(url('pegawai/periksa?id=' . $id));
        }
        return view('pegawai.cetak', [
            'p' => $p,
            'lurah'      => pejabat_lurah(),
            'namaPendek' => nama_pendek(),
            'adaLogo'    => is_file(public_path('assets/img/logo-kop.png')),
            'judulSurat' => mb_strtoupper($p['nama_layanan']),
        ]);
    }
}
