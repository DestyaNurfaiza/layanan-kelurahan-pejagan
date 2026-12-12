<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanPengajuanService
{
    public const PERIODE = [
        'semua'      => 'Semua tanggal',
        'hari_ini'   => 'Hari ini',
        'kemarin'    => 'Kemarin',
        '7_hari'     => '7 hari terakhir',
        'minggu_ini' => 'Minggu ini',
        'bulan_ini'  => 'Bulan ini',
        'bulan_lalu' => 'Bulan lalu',
        'tahun_ini'  => 'Tahun ini',
        'tahun_lalu' => 'Tahun lalu',
        'kustom'     => 'Rentang tanggal khusus',
    ];

    public const DASAR_TANGGAL = [
        'diajukan_at'   => 'Tanggal pengajuan',
        'disetujui_at'  => 'Tanggal persetujuan',
        'tanggal_surat' => 'Tanggal surat',
        'selesai_at'    => 'Tanggal penyelesaian',
    ];

    /**
     * Ambil & validasi parameter filter dari Request.
     * Mengembalikan ['filter' => array, 'rentang' => array, 'galat' => string|null].
     */
    public function parseFilter(Request $request, array $u, string $defaultStatus = 'semua'): array
    {
        $periode = is_string($request->query('periode')) && isset(self::PERIODE[$request->query('periode')])
            ? $request->query('periode')
            : 'semua';

        $dasar = is_string($request->query('dasar_tanggal')) && isset(self::DASAR_TANGGAL[$request->query('dasar_tanggal')])
            ? $request->query('dasar_tanggal')
            : 'diajukan_at';

        $dari = is_string($request->query('dari_tanggal')) ? trim($request->query('dari_tanggal')) : '';
        $sampai = is_string($request->query('sampai_tanggal')) ? trim($request->query('sampai_tanggal')) : '';

        // Jika pengguna mengisi dari/sampai tanggal tanpa memilih periode=kustom, otomatis aktifkan kustom
        if ($periode === 'semua' && ($dari !== '' || $sampai !== '')) {
            $periode = 'kustom';
        }

        $status = is_string($request->query('status')) ? $request->query('status') : $defaultStatus;
        $layananId = max(0, (int) $request->query('layanan', 0));
        $sumber = in_array($request->query('sumber'), ['mandiri', 'rt', 'rw'], true) ? $request->query('sumber') : '';
        $cari = mb_substr(trim(is_string($request->query('cari')) ? $request->query('cari') : ''), 0, 100);

        // Wilayah: RT/RW dipaksa sesuai kewenangan di server
        if ($u['role'] === 'rt') {
            $rt = normalisasi_rt_rw($u['rt'] ?? null) ?? '';
            $rw = normalisasi_rt_rw($u['rw'] ?? null) ?? '';
        } elseif ($u['role'] === 'rw') {
            $rw = normalisasi_rt_rw($u['rw'] ?? null) ?? '';
            $rt = normalisasi_rt_rw(is_string($request->query('rt')) ? $request->query('rt') : '') ?? '';
        } else {
            $rt = normalisasi_rt_rw(is_string($request->query('rt')) ? $request->query('rt') : '') ?? '';
            $rw = normalisasi_rt_rw(is_string($request->query('rw')) ? $request->query('rw') : '') ?? '';
        }

        $galat = null;
        $rentang = $this->hitungRentang($periode, $dari, $sampai, $galat);

        return [
            'filter' => [
                'periode'        => $periode,
                'dasar_tanggal'  => $dasar,
                'dari_tanggal'   => $dari,
                'sampai_tanggal' => $sampai,
                'status'         => $status,
                'layanan'        => $layananId,
                'sumber'         => $sumber,
                'rt'             => $rt,
                'rw'             => $rw,
                'cari'           => $cari,
            ],
            'rentang' => $rentang,
            'galat'   => $galat,
        ];
    }

    public function hitungRentang(string $periode, string $dari, string $sampai, ?string &$galat = null): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->copy()->startOfDay();

        $start = null;
        $endDate = null; // inclusive Y-m-d

        switch ($periode) {
            case 'hari_ini':
                $start = $today->copy();
                $endDate = $today->copy();
                break;
            case 'kemarin':
                $start = $today->copy()->subDay();
                $endDate = $start->copy();
                break;
            case '7_hari':
                $start = $today->copy()->subDays(6);
                $endDate = $today->copy();
                break;
            case 'minggu_ini':
                $start = $today->copy()->startOfWeek(Carbon::MONDAY);
                $endDate = $today->copy();
                break;
            case 'bulan_ini':
                $start = $today->copy()->startOfMonth();
                $endDate = $today->copy()->endOfMonth()->startOfDay();
                break;
            case 'bulan_lalu':
                $start = $today->copy()->subMonthNoOverflow()->startOfMonth();
                $endDate = $start->copy()->endOfMonth()->startOfDay();
                break;
            case 'tahun_ini':
                $start = $today->copy()->startOfYear();
                $endDate = $today->copy()->endOfYear()->startOfDay();
                break;
            case 'tahun_lalu':
                $start = $today->copy()->subYear()->startOfYear();
                $endDate = $start->copy()->endOfYear()->startOfDay();
                break;
            case 'kustom':
                if ($dari === '' && $sampai === '') {
                    $galat = 'Pilih tanggal awal dan tanggal akhir untuk rentang khusus.';
                    break;
                }
                if ($dari !== '' && !$this->tanggalValid($dari)) {
                    $galat = 'Format tanggal awal tidak valid.';
                    break;
                }
                if ($sampai !== '' && !$this->tanggalValid($sampai)) {
                    $galat = 'Format tanggal akhir tidak valid.';
                    break;
                }
                $d1 = $dari !== '' ? $dari : $sampai;
                $d2 = $sampai !== '' ? $sampai : $dari;
                if ($d1 > $d2) {
                    $galat = 'Tanggal awal tidak boleh melebihi tanggal akhir.';
                    break;
                }
                $start = Carbon::createFromFormat('Y-m-d', $d1, 'Asia/Jakarta')->startOfDay();
                $endDate = Carbon::createFromFormat('Y-m-d', $d2, 'Asia/Jakarta')->startOfDay();
                break;
            default:
                return ['aktif' => false, 'start' => null, 'end_exclusive' => null, 'start_date' => null, 'end_date' => null, 'label' => 'Semua tanggal'];
        }

        if ($galat || !$start || !$endDate) {
            return ['aktif' => false, 'start' => null, 'end_exclusive' => null, 'start_date' => null, 'end_date' => null, 'label' => 'Semua tanggal'];
        }

        $endExclusive = $endDate->copy()->addDay()->startOfDay();
        $startStr = $start->format('Y-m-d');
        $endStr = $endDate->format('Y-m-d');
        $label = $startStr === $endStr
            ? tanggal_indo($startStr)
            : tanggal_indo($startStr) . ' s.d. ' . tanggal_indo($endStr);

        return [
            'aktif'         => true,
            'start'         => $start->format('Y-m-d H:i:s'),
            'end_exclusive' => $endExclusive->format('Y-m-d H:i:s'),
            'start_date'    => $startStr,
            'end_date'      => $endStr,
            'days'          => (int) $start->diffInDays($endDate) + 1,
            'label'         => $label,
        ];
    }

    private function tanggalValid(string $tgl): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) return false;
        [$y, $m, $d] = array_map('intval', explode('-', $tgl));
        return checkdate($m, $d, $y);
    }

    /**
     * Query dasar dengan authorization berdasarkan role & seluruh filter aktif.
     */
    public function bangunQuery(array $u, array $filter, array $rentang, ?array $statusListOverride = null): Builder
    {
        $q = DB::table('pengajuan as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->join('layanan as l', 'l.id', '=', 'p.layanan_id')
            ->leftJoin('users as penginput', 'penginput.id', '=', 'p.diajukan_oleh_id');

        // Pembatasan akses server-side berdasarkan role
        if ($u['role'] === 'warga') {
            $q->where('p.user_id', $u['id']);
        } elseif ($u['role'] === 'rt') {
            $rt = normalisasi_rt_rw($u['rt'] ?? null);
            $rw = normalisasi_rt_rw($u['rw'] ?? null);
            if ($rt && $rw) {
                $q->where('p.diajukan_oleh_id', $u['id'])
                  ->where('p.rt_pengajuan', $rt)
                  ->where('p.rw_pengajuan', $rw);
            } else {
                $q->whereRaw('1 = 0');
            }
        } elseif ($u['role'] === 'rw') {
            $rw = normalisasi_rt_rw($u['rw'] ?? null);
            if ($rw) {
                $q->where('p.rw_pengajuan', $rw)
                  ->where(function ($sub) use ($u) {
                      $sub->where('p.diajukan_oleh_id', $u['id'])
                          ->orWhereIn('p.sumber_pengajuan', ['rt', 'rw']);
                  });
                if (!empty($filter['rt'])) {
                    $q->where('p.rt_pengajuan', $filter['rt']);
                }
            } else {
                $q->whereRaw('1 = 0');
            }
        } else {
            // Pegawai & Admin
            if (!empty($filter['rw'])) $q->where('p.rw_pengajuan', $filter['rw']);
            if (!empty($filter['rt'])) $q->where('p.rt_pengajuan', $filter['rt']);
        }

        // Filter status
        if ($statusListOverride !== null) {
            if ($statusListOverride !== []) {
                $q->whereIn('p.status', $statusListOverride);
            }
        } elseif (!empty($filter['status']) && $filter['status'] !== 'semua' && isset(STATUS_PENGAJUAN[$filter['status']])) {
            $q->where('p.status', $filter['status']);
        }

        // Filter layanan & sumber
        if (!empty($filter['layanan'])) {
            $q->where('p.layanan_id', (int) $filter['layanan']);
        }
        if (!empty($filter['sumber'])) {
            $q->where('p.sumber_pengajuan', $filter['sumber']);
        }

        // Filter tanggal berdasarkan dasar tanggal
        if (!empty($rentang['aktif'])) {
            $col = 'p.' . ($filter['dasar_tanggal'] ?? 'diajukan_at');
            if ($filter['dasar_tanggal'] === 'tanggal_surat') {
                $q->whereNotNull($col)
                  ->where($col, '>=', $rentang['start_date'])
                  ->where($col, '<=', $rentang['end_date']);
            } else {
                $q->whereNotNull($col)
                  ->where($col, '>=', $rentang['start'])
                  ->where($col, '<', $rentang['end_exclusive']);
            }
        }

        // Filter pencarian teks
        if (!empty($filter['cari'])) {
            $pola = like_aman($filter['cari']);
            $q->where(fn ($w) => $w->where('p.kode', 'like', $pola)
                ->orWhere('u.nama', 'like', $pola)
                ->orWhere('u.nik', 'like', $pola)
                ->orWhere('p.keperluan', 'like', $pola));
        }

        return $q;
    }

    /**
     * Hitung seluruh statistik ringkasan berdasarkan query hasil filter aktif.
     */
    public function hitungStatistik(Builder $baseQuery): array
    {
        $total = (clone $baseQuery)->count();
        $pemohonUnik = (clone $baseQuery)->distinct('p.user_id')->count('p.user_id');

        $perStatus = (clone $baseQuery)
            ->groupBy('p.status')
            ->select('p.status', DB::raw('COUNT(*) as jml'))
            ->pluck('jml', 'status')
            ->all();

        $perSumber = (clone $baseQuery)
            ->groupBy('p.sumber_pengajuan')
            ->select('p.sumber_pengajuan', DB::raw('COUNT(*) as jml'))
            ->pluck('jml', 'sumber_pengajuan')
            ->all();

        return [
            'total'          => $total,
            'pemohon_unik'   => $pemohonUnik,
            'diajukan'       => (int) ($perStatus['diajukan'] ?? 0),
            'diperiksa'      => (int) ($perStatus['diperiksa'] ?? 0),
            'perbaikan'      => (int) ($perStatus['perbaikan'] ?? 0),
            'menunggu_ttd'   => (int) ($perStatus['menunggu_ttd'] ?? 0),
            'siap_diambil'   => (int) ($perStatus['siap_diambil'] ?? 0),
            'selesai'        => (int) ($perStatus['selesai'] ?? 0),
            'ditolak'        => (int) ($perStatus['ditolak'] ?? 0),
            'sumber_mandiri' => (int) ($perSumber['mandiri'] ?? 0),
            'sumber_rt'      => (int) ($perSumber['rt'] ?? 0),
            'sumber_rw'      => (int) ($perSumber['rw'] ?? 0),
        ];
    }

    /**
     * Ambil seluruh baris lengkap untuk export Excel menggunakan chunking.
     */
    public function ambilDataExport(Builder $baseQuery): array
    {
        $rows = [];
        $q = (clone $baseQuery)
            ->select(
                'p.id', 'p.kode', 'p.user_id', 'p.diajukan_oleh_id', 'p.sumber_pengajuan',
                'p.rt_pengajuan', 'p.rw_pengajuan', 'p.status', 'p.keperluan',
                'p.data_pemohon', 'p.catatan', 'p.nomor_surat', 'p.tanggal_surat',
                'p.diajukan_at', 'p.disetujui_at', 'p.ditandatangani_at',
                'p.siap_diambil_at', 'p.selesai_at', 'p.ditolak_at',
                'u.nama as nama_warga', 'u.nik as nik_warga', 'u.alamat as alamat_warga',
                'u.rt as rt_warga', 'u.rw as rw_warga',
                'l.id as layanan_id', 'l.nama as nama_layanan',
                'penginput.nama as nama_penginput'
            )
            ->orderBy('p.diajukan_at')
            ->orderBy('p.id');

        $q->chunk(200, function ($chunk) use (&$rows) {
            foreach ($chunk as $r) {
                $rows[] = (array) $r;
            }
        });

        return $rows;
    }

    public function ringkasanFilterTeks(array $filter, array $rentang): string
    {
        $bagian = [];
        $bagian[] = 'Dasar: ' . (self::DASAR_TANGGAL[$filter['dasar_tanggal'] ?? 'diajukan_at'] ?? 'Tanggal pengajuan');
        $bagian[] = 'Periode: ' . ($rentang['label'] ?? 'Semua tanggal');
        if (!empty($filter['status']) && $filter['status'] !== 'semua') {
            $bagian[] = 'Status: ' . label_status($filter['status']);
        }
        if (!empty($filter['sumber'])) {
            $bagian[] = 'Sumber: ' . label_sumber_pengajuan($filter['sumber']);
        }
        if (!empty($filter['rt'])) $bagian[] = 'RT ' . $filter['rt'];
        if (!empty($filter['rw'])) $bagian[] = 'RW ' . $filter['rw'];
        if (!empty($filter['layanan'])) {
            $namaLayanan = DB::table('layanan')->where('id', (int) $filter['layanan'])->value('nama');
            if ($namaLayanan) $bagian[] = 'Layanan: ' . $namaLayanan;
        }
        if (!empty($filter['cari'])) $bagian[] = 'Pencarian: "' . $filter['cari'] . '"';
        return implode(' | ', $bagian);
    }

    public function namaFileExcel(array $filter, array $rentang): string
    {
        $wilayah = '';
        if (!empty($filter['rt']) && !empty($filter['rw'])) {
            $wilayah = '_RT' . $filter['rt'] . '_RW' . $filter['rw'];
        } elseif (!empty($filter['rw'])) {
            $wilayah = '_RW' . $filter['rw'];
        }

        $bulanIndo = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $periodeBagian = 'Semua_Periode';
        if (!empty($rentang['aktif'])) {
            $s = $rentang['start_date'];
            $e = $rentang['end_date'];
            if ($s === $e) {
                $periodeBagian = 'Harian_' . $s;
            } elseif (in_array($filter['periode'], ['bulan_ini', 'bulan_lalu'], true)) {
                $dt = Carbon::createFromFormat('Y-m-d', $s, 'Asia/Jakarta');
                $periodeBagian = 'Bulanan_' . $bulanIndo[(int) $dt->format('n')] . '_' . $dt->format('Y');
            } elseif (in_array($filter['periode'], ['tahun_ini', 'tahun_lalu'], true)) {
                $periodeBagian = 'Tahunan_' . substr($s, 0, 4);
            } else {
                $periodeBagian = $s . '_sampai_' . $e;
            }
        }

        return 'Laporan_Pengajuan' . $wilayah . '_' . $periodeBagian . '.xlsx';
    }

    public function namaFileWord(array $filter, array $rentang): string
    {
        return preg_replace('/\.xlsx$/', '.docx', $this->namaFileExcel($filter, $rentang));
    }

    /**
     * Hitung rekapitulasi jenis surat, wilayah, waktu, dan rata-rata durasi dari kumpulan baris hasil filter.
     */
    public function hitungRekapitulasi(array $rows, array $rentang): array
    {
        $durasiMenit = [];
        $perLayanan = [];
        $perWilayah = [];
        $pakaiBulanan = empty($rentang['aktif']) || (($rentang['days'] ?? 365) > 45);
        $perWaktu = [];

        foreach ($rows as $r) {
            // Durasi selesai
            if (($r['status'] ?? '') === 'selesai' && !empty($r['diajukan_at']) && !empty($r['selesai_at'])) {
                $t1 = strtotime($r['diajukan_at']);
                $t2 = strtotime($r['selesai_at']);
                if ($t1 && $t2 && $t2 >= $t1) {
                    $durasiMenit[] = ($t2 - $t1) / 60;
                }
            }

            // Per layanan
            $nm = $r['nama_layanan'] ?? '-';
            if (!isset($perLayanan[$nm])) {
                $perLayanan[$nm] = ['total' => 0, 'selesai' => 0, 'proses' => 0, 'ditolak' => 0];
            }
            $perLayanan[$nm]['total']++;
            if (($r['status'] ?? '') === 'selesai') $perLayanan[$nm]['selesai']++;
            elseif (($r['status'] ?? '') === 'ditolak') $perLayanan[$nm]['ditolak']++;
            else $perLayanan[$nm]['proses']++;

            // Per wilayah (snapshot)
            $pemohon = json_decode((string) ($r['data_pemohon'] ?? ''), true) ?: [];
            $rw = normalisasi_rt_rw($r['rw_pengajuan'] ?? ($pemohon['rw'] ?? ($r['rw_warga'] ?? null))) ?? '-';
            $rt = normalisasi_rt_rw($r['rt_pengajuan'] ?? ($pemohon['rt'] ?? ($r['rt_warga'] ?? null))) ?? '-';
            $wKey = $rw . '|' . $rt;
            if (!isset($perWilayah[$wKey])) {
                $perWilayah[$wKey] = [
                    'rw' => $rw, 'rt' => $rt, 'users' => [], 'total' => 0,
                    'selesai' => 0, 'proses' => 0, 'ditolak' => 0,
                ];
            }
            $perWilayah[$wKey]['users'][(int) $r['user_id']] = true;
            $perWilayah[$wKey]['total']++;
            if (($r['status'] ?? '') === 'selesai') $perWilayah[$wKey]['selesai']++;
            elseif (($r['status'] ?? '') === 'ditolak') $perWilayah[$wKey]['ditolak']++;
            else $perWilayah[$wKey]['proses']++;

            // Per waktu
            $tgl = substr((string) ($r['diajukan_at'] ?? ''), 0, $pakaiBulanan ? 7 : 10);
            if ($tgl !== '') {
                if (!isset($perWaktu[$tgl])) {
                    $perWaktu[$tgl] = ['total' => 0, 'selesai' => 0, 'ditolak' => 0];
                }
                $perWaktu[$tgl]['total']++;
                if (($r['status'] ?? '') === 'selesai') $perWaktu[$tgl]['selesai']++;
                elseif (($r['status'] ?? '') === 'ditolak') $perWaktu[$tgl]['ditolak']++;
            }
        }

        ksort($perWilayah);
        ksort($perWaktu);

        $rataDurasi = '-';
        if ($durasiMenit !== []) {
            $avg = (int) round(array_sum($durasiMenit) / count($durasiMenit));
            $rataDurasi = $avg < 60
                ? max(1, $avg) . ' menit'
                : ((int) floor($avg / 60) < 24
                    ? (int) floor($avg / 60) . ' jam ' . ($avg % 60) . ' menit'
                    : (int) floor($avg / 1440) . ' hari ' . (int) floor(($avg % 1440) / 60) . ' jam');
        }

        return [
            'rata_durasi'   => $rataDurasi,
            'per_layanan'   => $perLayanan,
            'per_wilayah'   => $perWilayah,
            'per_waktu'     => $perWaktu,
            'pakai_bulanan' => $pakaiBulanan,
        ];
    }
}
