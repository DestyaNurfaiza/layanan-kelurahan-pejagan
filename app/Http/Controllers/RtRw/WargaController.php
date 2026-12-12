<?php

namespace App\Http\Controllers\RtRw;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pendataan warga oleh Ketua RT / Ketua RW sesuai cakupan wilayah.
 */
class WargaController extends Controller
{
    private function wargaDalamWilayah(array $u, int $id): ?array
    {
        $w = baris(DB::table('users')->where('id', $id)->where('role', 'warga'));
        if (!$w) return null;

        $rwUser = normalisasi_rt_rw($u['rw'] ?? null);
        $rtUser = normalisasi_rt_rw($u['rt'] ?? null);
        $rwWarga = normalisasi_rt_rw($w['rw'] ?? null);
        $rtWarga = normalisasi_rt_rw($w['rt'] ?? null);

        if (!$rwUser || $rwWarga !== $rwUser) return null;
        if ($u['role'] === 'rt' && (!$rtUser || $rtWarga !== $rtUser)) return null;

        unset($w['password_hash'], $w['google_id']);
        return $w;
    }

    public function index(Request $request)
    {
        $u = pengguna();
        $rw = normalisasi_rt_rw($u['rw'] ?? null);
        $rt = normalisasi_rt_rw($u['rt'] ?? null);
        $cari = mb_substr(trim(is_string($request->query('cari')) ? $request->query('cari') : ''), 0, 100);
        $filterRt = $u['role'] === 'rw' ? normalisasi_rt_rw(is_string($request->query('rt')) ? $request->query('rt') : '') : null;

        $q = DB::table('users as u')
            ->select('u.*', DB::raw('(SELECT COUNT(*) FROM pengajuan p WHERE p.user_id = u.id) AS jml_pengajuan'))
            ->where('u.role', 'warga');

        if ($rw) {
            $q->where('u.rw', $rw);
            if ($u['role'] === 'rt' && $rt) {
                $q->where('u.rt', $rt);
            } elseif ($filterRt) {
                $q->where('u.rt', $filterRt);
            }
        } else {
            $q->whereRaw('1 = 0');
        }

        if ($cari !== '') {
            $pola = like_aman($cari);
            $q->where(fn ($w) => $w->where('u.nama', 'like', $pola)->orWhere('u.nik', 'like', $pola));
        }

        $daftar = semua($q->orderBy('u.rt')->orderBy('u.nama')->limit(200));
        foreach ($daftar as &$row) {
            unset($row['password_hash'], $row['google_id']);
        }

        // Daftar RT yang ada di RW tersebut untuk filter Ketua RW
        $daftarRt = [];
        if ($u['role'] === 'rw' && $rw) {
            $daftarRt = DB::table('users')
                ->where('role', 'warga')
                ->where('rw', $rw)
                ->whereNotNull('rt')
                ->distinct()
                ->orderBy('rt')
                ->pluck('rt')
                ->all();
        }

        return view('rtrw.warga', [
            'u'        => $u,
            'judul'    => 'Data Warga',
            'aktif'    => 'warga',
            'daftar'   => $daftar,
            'cari'     => $cari,
            'filterRt' => $filterRt ?? '',
            'daftarRt' => $daftarRt,
        ]);
    }

    public function form(Request $request)
    {
        $u = pengguna();
        $id = (int) $request->query('id', 0);
        $warga = null;

        if ($id) {
            $warga = $this->wargaDalamWilayah($u, $id);
            if (!$warga) {
                catat_keamanan('RT/RW mencoba membuka data warga di luar wilayahnya', ['warga_id' => $id]);
                flash('error', 'Data warga tidak ditemukan atau berada di luar wilayah Anda.');
                return redirect(url('rtrw/warga'));
            }
        }

        return view('rtrw.warga-form', [
            'u'            => $u,
            'judul'        => $warga ? 'Perbarui Data Warga' : 'Tambah Data Warga',
            'aktif'        => 'warga',
            'warga'        => $warga,
            'lanjutAjukan' => (int) $request->query('lanjut_ajukan', 0),
        ]);
    }

    public function simpan(Request $request)
    {
        $u = pengguna();
        $id = (int) $request->input('id', 0);
        $lanjutAjukan = (int) $request->input('lanjut_ajukan', 0);
        $existing = null;

        if ($id) {
            $existing = $this->wargaDalamWilayah($u, $id);
            if (!$existing) {
                catat_keamanan('RT/RW mencoba mengubah data warga di luar wilayahnya', ['warga_id' => $id]);
                flash('error', 'Data warga tidak ditemukan atau berada di luar wilayah Anda.');
                return redirect(url('rtrw/warga'));
            }
        }

        $s = fn (string $k, string $bawaan = '') => is_string($request->input($k)) ? $request->input($k) : $bawaan;
        $rwUser = normalisasi_rt_rw($u['rw'] ?? null);
        $rtUser = normalisasi_rt_rw($u['rt'] ?? null);

        // Wilayah dipaksa sesuai otorisasi RT/RW pada server
        $rtFinal = $u['role'] === 'rt' ? $rtUser : normalisasi_rt_rw($s('rt'));
        $rwFinal = $rwUser;

        $emailRaw = strtolower(trim($s('email')));
        $noHpRaw  = preg_replace('/[^\d+]/', '', $s('no_hp'));
        $noKkRaw  = preg_replace('/\D/', '', $s('no_kk'));

        $d = [
            'nama'            => mb_substr(trim(preg_replace('/\s+/', ' ', $s('nama'))), 0, 100),
            'nik'             => preg_replace('/\D/', '', $s('nik')),
            'no_kk'           => $noKkRaw !== '' ? $noKkRaw : null,
            'no_hp'           => $noHpRaw !== '' ? $noHpRaw : null,
            'email'           => $emailRaw !== '' ? $emailRaw : null,
            'tempat_lahir'    => mb_substr(trim($s('tempat_lahir')), 0, 60),
            'tanggal_lahir'   => trim($s('tanggal_lahir')),
            'jenis_kelamin'   => $s('jenis_kelamin'),
            'agama'           => $s('agama'),
            'status_kawin'    => $s('status_kawin'),
            'pekerjaan'       => mb_substr(trim($s('pekerjaan')), 0, 60),
            'kewarganegaraan' => $s('kewarganegaraan', 'WNI') === 'WNA' ? 'WNA' : 'WNI',
            'alamat'          => mb_substr(trim(preg_replace('/\s+/', ' ', $s('alamat'))), 0, 255),
            'rt'              => $rtFinal,
            'rw'              => $rwFinal,
        ];

        $galat = null;
        if (!$rwFinal || ($u['role'] === 'rt' && !$rtFinal)) {
            $galat = 'Akun RT/RW Anda belum memiliki wilayah tugas yang valid. Hubungi admin kelurahan.';
        } elseif (mb_strlen($d['nama']) < 3) {
            $galat = 'Nama lengkap minimal 3 huruf.';
        } elseif (!preg_match('/^\d{16}$/', $d['nik'])) {
            $galat = 'NIK harus 16 digit angka.';
        } elseif ($d['no_kk'] !== null && !preg_match('/^\d{16}$/', $d['no_kk'])) {
            $galat = 'Nomor KK harus 16 digit angka.';
        } elseif ($d['no_hp'] !== null && !preg_match('/^\+?\d{9,15}$/', $d['no_hp'])) {
            $galat = 'Nomor HP/WA tidak valid.';
        } elseif ($d['email'] !== null && (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 150)) {
            $galat = 'Format email tidak valid.';
        } elseif ($d['tempat_lahir'] === '') {
            $galat = 'Tempat lahir wajib diisi.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['tanggal_lahir']) || !checkdate((int) substr($d['tanggal_lahir'], 5, 2), (int) substr($d['tanggal_lahir'], 8, 2), (int) substr($d['tanggal_lahir'], 0, 4)) || $d['tanggal_lahir'] > date('Y-m-d')) {
            $galat = 'Tanggal lahir tidak valid.';
        } elseif (!in_array($d['jenis_kelamin'], PILIHAN_KELAMIN, true)) {
            $galat = 'Pilih jenis kelamin.';
        } elseif (!in_array($d['agama'], PILIHAN_AGAMA, true)) {
            $galat = 'Pilih agama.';
        } elseif (!in_array($d['status_kawin'], PILIHAN_STATUS_KAWIN, true)) {
            $galat = 'Pilih status perkawinan.';
        } elseif ($d['pekerjaan'] === '') {
            $galat = 'Pekerjaan wajib diisi.';
        } elseif (mb_strlen($d['alamat']) < 5) {
            $galat = 'Alamat wajib diisi (nama jalan/dusun dan nomor rumah).';
        } elseif (!$d['rt'] || !$d['rw']) {
            $galat = 'RT dan RW wajib diisi.';
        }

        if (!$galat) {
            $duplikatNik = DB::table('users')->where('nik', $d['nik'])->when($id, fn ($q) => $q->where('id', '<>', $id))->first();
            if ($duplikatNik) {
                $galat = 'NIK sudah terdaftar atas nama ' . $duplikatNik->nama . '. Gunakan data warga yang sudah ada.';
            } elseif ($d['email'] !== null && DB::table('users')->where('email', $d['email'])->when($id, fn ($q) => $q->where('id', '<>', $id))->exists()) {
                $galat = 'Email sudah digunakan oleh akun lain.';
            }
        }

        $kembali = $id ? 'rtrw/warga/form?id=' . $id : 'rtrw/warga/form';
        if ($lanjutAjukan) $kembali .= (str_contains($kembali, '?') ? '&' : '?') . 'lanjut_ajukan=' . $lanjutAjukan;

        if ($galat) {
            flash('error', $galat);
            return redirect(url($kembali))->withInput($d);
        }

        $kini = sekarang();
        if ($id) {
            // Jika warga sudah punya akun aktif sendiri, jangan ubah email yang sudah terhubung
            if (!empty($existing['email'])) {
                unset($d['email']);
            }
            DB::table('users')->where('id', $id)->update($d + ['updated_at' => $kini]);
            flash('success', 'Data warga berhasil diperbarui.');
            $targetId = $id;
        } else {
            $targetId = (int) DB::table('users')->insertGetId($d + [
                'role'                => 'warga',
                'is_active'           => 1,
                'didaftarkan_oleh_id' => $u['id'],
                'created_at'          => $kini,
                'updated_at'          => $kini,
            ]);
            flash('success', 'Data warga baru berhasil ditambahkan.');
        }

        if ($lanjutAjukan) {
            return redirect(url('rtrw/ajukan?warga=' . $targetId));
        }
        return redirect(url('rtrw/warga/detail?id=' . $targetId));
    }

    public function detail(Request $request)
    {
        $u = pengguna();
        $id = (int) $request->query('id', 0);
        $warga = $this->wargaDalamWilayah($u, $id);

        if (!$warga) {
            catat_keamanan('RT/RW mencoba membuka detail warga di luar wilayahnya', ['warga_id' => $id]);
            flash('error', 'Data warga tidak ditemukan atau berada di luar wilayah Anda.');
            return redirect(url('rtrw/warga'));
        }

        $riwayatPengajuan = semua(
            DB::table('pengajuan as p')
                ->join('layanan as l', 'l.id', '=', 'p.layanan_id')
                ->where('p.user_id', $warga['id'])
                ->where(function ($q) use ($u) {
                    $q->where('p.diajukan_oleh_id', $u['id']);
                    if ($u['role'] === 'rw') {
                        $q->orWhereIn('p.sumber_pengajuan', ['rt', 'rw']);
                    }
                })
                ->orderByDesc('p.id')
                ->select('p.id', 'p.kode', 'p.status', 'p.sumber_pengajuan', 'p.keperluan', 'p.diajukan_at', 'l.nama as nama_layanan')
        );

        return view('rtrw.warga-detail', [
            'u'                => $u,
            'judul'            => 'Detail Warga: ' . $warga['nama'],
            'aktif'            => 'warga',
            'warga'            => $warga,
            'kurang'           => profil_kurang($warga),
            'riwayatPengajuan' => $riwayatPengajuan,
        ]);
    }
}
