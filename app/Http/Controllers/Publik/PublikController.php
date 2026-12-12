<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Services\StrukturOrganisasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Halaman publik: beranda (index.php), layanan, struktur, dan berita (berita.php). */
class PublikController extends Controller
{
    public function __construct(
        protected StrukturOrganisasiService $strukturService
    ) {}
    private const MENU = [
        'beranda'  => 'Beranda',
        'layanan'  => 'Layanan',
        'alur'     => 'Alur',
        'struktur' => 'Struktur',
        'berita'   => 'Berita',
        'kontak'   => 'Kontak',
    ];

    public function beranda()
    {
        $u = pengguna();
        $adaFoto = is_file(public_path('assets/img/kantor-kelurahan.jpg'));

        // Struktur organisasi dari database (dikelola admin)
        $org = $this->strukturService->dataPublik();
        $struktur = $org['struktur'];

        return view('publik.beranda', [
            'u'                => $u,
            'layanan'          => $semuaLayanan = array_merge(...array_values(layanan_per_seksi(layanan_aktif()))),
            'jumlahLayanan'    => count($semuaLayanan),
            'layananUnggulan'  => $this->unggulan($semuaLayanan),
            'gambarHero'       => $adaFoto ? 'assets/img/kantor-kelurahan.jpg' : 'assets/img/ilustrasi-kelurahan.svg',
            'namaPendek'       => nama_pendek(),
            'judul'            => 'Beranda',
            'cssTambahan'      => 'assets/css/beranda.css',
            'tujuanAjukan'     => url($u && is_pegawai($u) ? halaman_awal($u) : 'warga/ajukan'),
            'struktur'         => $struktur,
            'statistikPegawai' => $org['statistik'],
            'tepi'             => count($struktur['seksi']) > 1 ? 50 / min(4, count($struktur['seksi'])) : 0,
            'berita'          => semua(DB::table('berita')->where('terbit', 1)->orderByDesc('tanggal')->orderByDesc('id')->limit(3)),
            'syaratUmum'      => kel('syarat_umum'),
            'alur'            => [
                ['Daftar & lengkapi profil', 'Buat akun dengan email atau Google, isi data diri sekali saja.'],
                ['Ajukan surat', 'Pilih layanan, isi data, dan unggah berkas persyaratan.'],
                ['Diperiksa pegawai', 'Berkas dicek. Kalau ada yang kurang, kamu diberi catatan perbaikan.'],
                ['Ditandatangani Lurah', 'Surat dicetak, ditandatangani, dan distempel.'],
                ['Ambil di kelurahan', 'Datang membawa KTP asli saat status "Siap diambil".'],
            ],
            'menu'            => self::MENU,
            'awalanMenu'      => '',
        ]);
    }

    private function unggulan(array $semua): array
    {
        $jumlah = max(1, (int) kel('jumlah_layanan_beranda', 6));
        $perSlug = array_column($semua, null, 'slug');
        $pilih = [];
        foreach ((array) kel('layanan_beranda', []) as $slug) {
            if (isset($perSlug[$slug])) $pilih[$slug] = $perSlug[$slug];
        }
        foreach ($semua as $l) {
            if (count($pilih) >= $jumlah) break;
            $pilih[$l['slug']] ??= $l;
        }
        return array_slice(array_values($pilih), 0, $jumlah);
    }

    public function layanan()
    {
        return view('publik.layanan', [
            'u'           => pengguna(),
            'menu'        => self::MENU,
            'awalanMenu'  => url('/') . '/',
            'cssTambahan' => 'assets/css/beranda.css',
            'judul'       => 'Semua surat online',
            'layanan'     => array_merge(...array_values(layanan_per_seksi(layanan_aktif()))),
            'syaratUmum'  => kel('syarat_umum'),
        ]);
    }

    public function struktur()
    {
        $org = $this->strukturService->dataPublik();
        $struktur = $org['struktur'];

        return view('publik.struktur', [
            'u'                => pengguna(),
            'menu'             => self::MENU,
            'awalanMenu'       => url('/') . '/',
            'cssTambahan'      => 'assets/css/beranda.css',
            'judul'            => 'Struktur Organisasi & Perangkat Kelurahan',
            'struktur'         => $struktur,
            'perUnit'          => $org['perUnit'],
            'statistikPegawai' => $org['statistik'],
            'tepi'             => count($struktur['seksi']) > 1 ? 50 / min(4, count($struktur['seksi'])) : 0,
        ]);
    }

    public function berita(Request $request)
    {
        $data = [
            'u'           => pengguna(),
            'menu'        => self::MENU,
            'awalanMenu'  => url('/') . '/',
            'cssTambahan' => 'assets/css/beranda.css',
            'idBerita'    => (int) $request->query('id', 0),
            'satu'        => null,
            'lain'        => [],
            'daftar'      => [],
            'kategori'    => '',
            'hal'         => 1,
            'jmlHal'      => 1,
        ];
        $status = 200;

        if ($data['idBerita']) {
            $data['satu'] = baris(DB::table('berita')->where('id', $data['idBerita'])->where('terbit', 1));
            if (!$data['satu']) $status = 404;
            $data['lain'] = semua(
                DB::table('berita')
                    ->where('terbit', 1)
                    ->where('id', '<>', $data['idBerita'])
                    ->orderByDesc('tanggal')
                    ->orderByDesc('id')
                    ->limit(4)
                    ->select('id', 'judul', 'tanggal', 'kategori')
            );
        } else {
            $kat = $request->query('kategori', '');
            $data['kategori'] = is_string($kat) && in_array($kat, array_keys(WARNA_KATEGORI), true) ? $kat : '';
            $perHal = 9;
            $q = DB::table('berita')->where('terbit', 1);
            if ($data['kategori']) $q->where('kategori', $data['kategori']);

            $total = (clone $q)->count();
            $data['jmlHal'] = max(1, (int) ceil($total / $perHal));
            $data['hal'] = min(max(1, (int) $request->query('hal', 1)), $data['jmlHal']);

            $data['daftar'] = semua(
                $q->orderByDesc('tanggal')
                    ->orderByDesc('id')
                    ->limit($perHal)
                    ->offset(($data['hal'] - 1) * $perHal)
            );
        }

        return response()->view('publik.berita', $data, $status);
    }
}
