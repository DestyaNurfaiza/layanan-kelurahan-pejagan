<?php

/**
 * FUNGSI BANTU — hasil migrasi dari includes/bootstrap.php, includes/auth.php,
 * includes/fungsi.php, dan includes/mailer.php versi lama.
 *
 * Nama fungsi & isinya dipertahankan supaya logika tidak berubah. Bedanya:
 * - query memakai Query Builder Laravel (selalu parameter binding -> kebal SQL injection),
 * - sesi, CSRF, email, dan login memakai fasilitas bawaan Laravel.
 *
 * Fungsi bawaan Laravel yang namanya sama dengan versi lama dan artinya juga sama
 * (e(), url(), redirect(), old(), csrf_token(), csrf_field()) langsung dipakai dari Laravel.
 */

use App\Models\User;
use App\Support\Unggahan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// =====================================================================
//  UMUM
// =====================================================================

/** Ambil pengaturan kelurahan dari config/kelurahan.php (.env). */
function kel(string $kunci, mixed $bawaan = null): mixed
{
    return config('kelurahan.' . $kunci, $bawaan);
}

function sekarang(): string
{
    return date('Y-m-d H:i:s');
}

/** Satu baris hasil query sebagai array (atau null). */
function baris($query): ?array
{
    $r = $query->first();
    return $r ? (array) $r : null;
}

/** Semua baris hasil query sebagai array of array. */
function semua($query): array
{
    return $query->get()->map(fn ($r) => (array) $r)->all();
}

/** Nama kelurahan tanpa awalan "Kelurahan", contoh "Pejagan". */
function nama_pendek(): string
{
    return trim(preg_replace('/^Kelurahan\s+/i', '', (string) kel('nama')));
}

/** Escape karakter wildcard LIKE (% dan _) supaya pencarian tidak bisa disalahgunakan. */
function like_aman(string $teks): string
{
    return '%' . addcslashes($teks, '%_\\') . '%';
}

// ---------- Pesan sukses/gagal (ditampilkan sekali) ----------
function flash(string $jenis, string $pesan): void
{
    $daftar = session('flash_pesan', []);
    $daftar[] = ['jenis' => $jenis, 'pesan' => $pesan];
    session(['flash_pesan' => $daftar]);
}

function ambil_flash(): array
{
    return session()->pull('flash_pesan', []);
}

// ---------- Validasi kata sandi ----------
function cek_kata_sandi(string $sandi, string $ulang): ?string
{
    if (strlen($sandi) < 8) return 'Kata sandi minimal 8 karakter.';
    // bcrypt hanya membaca 72 byte pertama; lebih dari itu ditolak supaya tidak menyesatkan.
    if (strlen($sandi) > 72) return 'Kata sandi maksimal 72 karakter.';
    if (!preg_match('/[A-Za-z]/', $sandi) || !preg_match('/\d/', $sandi)) {
        return 'Kata sandi harus berisi huruf dan angka.';
    }
    if ($sandi !== $ulang) return 'Konfirmasi kata sandi tidak sama.';
    return null;
}

/** Catat kejadian keamanan ke storage/logs/keamanan-*.log */
function catat_keamanan(string $kejadian, array $data = []): void
{
    try {
        $req = request();
        Log::channel(config('logging.security_channel', 'keamanan'))->warning($kejadian, $data + [
            'ip'      => $req?->ip(),
            'url'     => $req?->fullUrl(),
            'user_id' => Auth::id(),
            'agent'   => mb_substr((string) $req?->userAgent(), 0, 200),
        ]);
    } catch (Throwable) {
        // log tidak boleh membuat halaman gagal
    }
}

// =====================================================================
//  AKUN & PERAN
// =====================================================================

/** Akun yang sedang masuk sebagai array (seperti fungsi user() versi lama). */
function pengguna(): ?array
{
    $u = Auth::user();
    if (!$u) return null;
    if (!$u->is_active) {
        // Akun dinonaktifkan admin saat sedang masuk -> langsung dikeluarkan
        Auth::logout();
        return null;
    }
    return [
        'id'          => (int) $u->id,
        'nama'        => $u->nama,
        'email'       => $u->email,
        'role'        => $u->role,
        'nik'         => $u->nik,
        'no_hp'       => $u->no_hp,
        'rt'          => $u->rt,
        'rw'          => $u->rw,
        'foto'        => $u->foto,
        'punya_sandi' => $u->password_hash !== null,
    ];
}

function is_pegawai(?array $u): bool
{
    return $u && in_array($u['role'], ['pegawai', 'admin'], true);
}

function is_rt(?array $u): bool
{
    return $u && $u['role'] === 'rt';
}

function is_rw(?array $u): bool
{
    return $u && $u['role'] === 'rw';
}

function is_rtrw(?array $u): bool
{
    return $u && in_array($u['role'], ['rt', 'rw'], true);
}

function normalisasi_rt_rw(?string $nilai): ?string
{
    $angka = preg_replace('/\D/', '', (string) $nilai);
    if ($angka === '') return null;
    $pad = str_pad(substr($angka, 0, 3), 3, '0', STR_PAD_LEFT);
    return $pad === '000' ? null : $pad;
}

function label_role(string $role): string
{
    return [
        'warga'   => 'Warga',
        'rt'      => 'Ketua RT',
        'rw'      => 'Ketua RW',
        'pegawai' => 'Pegawai',
        'admin'   => 'Admin',
    ][$role] ?? ucfirst($role);
}

function label_sumber_pengajuan(?string $sumber): string
{
    return [
        'rt'      => 'Melalui Ketua RT',
        'rw'      => 'Melalui Ketua RW',
        'mandiri' => 'Mandiri',
    ][$sumber ?? 'mandiri'] ?? 'Mandiri';
}

function badge_sumber_pengajuan(?string $sumber): string
{
    $s = $sumber ?: 'mandiri';
    $cfg = [
        'rt'      => ['Melalui RT', 'bg-sky-50 text-sky-700 ring-sky-200'],
        'rw'      => ['Melalui RW', 'bg-violet-50 text-violet-700 ring-violet-200'],
        'mandiri' => ['Mandiri', 'bg-slate-100 text-slate-600 ring-slate-200'],
    ][$s] ?? ['Mandiri', 'bg-slate-100 text-slate-600 ring-slate-200'];
    return '<span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ' . $cfg[1] . '">' . e($cfg[0]) . '</span>';
}

function halaman_awal(array $u): string
{
    if (is_pegawai($u)) return 'pegawai';
    if (is_rtrw($u)) return 'rtrw';
    return 'warga';
}

/** Setelah masuk: kembali ke halaman yang tadi dituju (kalau sesuai peran), atau ke dasbor. */
function tujuan_setelah_login(array $u): string
{
    $tujuan = (string) session()->pull('setelah_login', '');
    $akar = rtrim(url('/'), '/');
    $folder = '/' . halaman_awal($u);
    // Hanya alamat di situs ini sendiri (cegah open redirect) dan di folder peran yang sesuai.
    if ($tujuan !== '' && str_starts_with($tujuan, $akar . $folder)) {
        $sisa = substr($tujuan, strlen($akar . $folder));
        if ($sisa === '' || in_array($sisa[0], ['/', '?'], true)) return $tujuan;
    }
    return url(halaman_awal($u));
}

/** Masuk: cegah session fixation + catat waktu masuk + reset hitungan gagal. */
function login_user(User $u): void
{
    Auth::login($u);
    session()->regenerate(true);
    DB::table('users')->where('id', $u->id)->update([
        'failed_attempts' => 0, 'locked_until' => null, 'last_login_at' => sekarang(),
    ]);
}

// =====================================================================
//  STATUS PENGAJUAN
// =====================================================================
const STATUS_PENGAJUAN = [
    'diajukan'     => ['Diajukan',        'bg-slate-100 text-slate-700 ring-slate-200'],
    'diperiksa'    => ['Diperiksa',       'bg-amber-50 text-amber-800 ring-amber-200'],
    'perbaikan'    => ['Perlu perbaikan', 'bg-orange-50 text-orange-700 ring-orange-200'],
    'ditolak'      => ['Ditolak',         'bg-red-50 text-red-700 ring-red-200'],
    'menunggu_ttd' => ['Menunggu TTD',    'bg-indigo-50 text-indigo-700 ring-indigo-200'],
    'siap_diambil' => ['Siap diambil',    'bg-emerald-50 text-emerald-700 ring-emerald-200'],
    'selesai'      => ['Selesai',         'bg-biru-50 text-biru-700 ring-biru-200'],
];

function label_status(string $s): string
{
    return STATUS_PENGAJUAN[$s][0] ?? ucfirst($s);
}

function badge_status(string $s): string
{
    $kelas = STATUS_PENGAJUAN[$s][1] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
    return '<span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ' . $kelas . '">' . e(label_status($s)) . '</span>';
}

// =====================================================================
//  PROFIL WARGA
// =====================================================================
const PROFIL_WAJIB = [
    'nik'           => 'NIK',
    'no_kk'         => 'Nomor KK',
    'no_hp'         => 'Nomor HP/WA',
    'tempat_lahir'  => 'Tempat lahir',
    'tanggal_lahir' => 'Tanggal lahir',
    'jenis_kelamin' => 'Jenis kelamin',
    'agama'         => 'Agama',
    'status_kawin'  => 'Status perkawinan',
    'pekerjaan'     => 'Pekerjaan',
    'alamat'        => 'Alamat',
    'rt'            => 'RT',
    'rw'            => 'RW',
];
const PILIHAN_AGAMA        = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Kepercayaan'];
const PILIHAN_STATUS_KAWIN = ['Belum kawin', 'Kawin', 'Cerai hidup', 'Cerai mati'];
const PILIHAN_KELAMIN      = ['Laki-laki', 'Perempuan'];
const PILIHAN_PEKERJAAN    = ['Belum/Tidak bekerja', 'Mengurus rumah tangga', 'Pelajar/Mahasiswa', 'Pensiunan', 'PNS', 'TNI/Polri', 'Karyawan swasta', 'Wiraswasta', 'Petani/Pekebun', 'Nelayan', 'Buruh harian lepas', 'Pedagang', 'Guru', 'Sopir'];

function profil_lengkap_user(int $id): array
{
    $p = baris(DB::table('users')->where('id', $id)) ?? [];
    unset($p['password_hash'], $p['google_id']);
    return $p;
}

/** Daftar label profil yang belum diisi. Kosong = lengkap. */
function profil_kurang(array $p, array $kecuali = []): array
{
    $kurang = [];
    foreach (PROFIL_WAJIB as $kolom => $label) {
        if (in_array($kolom, $kecuali, true)) continue;
        if (trim((string) ($p[$kolom] ?? '')) === '') $kurang[] = $label;
    }
    return $kurang;
}

/** Data pemohon yang dibekukan saat mengajukan (supaya surat tidak berubah kalau profil diubah). */
function snapshot_pemohon(array $p): array
{
    return [
        'nama'                 => $p['nama'] ?? null,
        'nik'                  => $p['nik'] ?? null,
        'no_kk'                => $p['no_kk'] ?? null,
        'no_hp'                => $p['no_hp'] ?? null,
        'email'                => $p['email'] ?? null,
        'tempat_lahir'         => $p['tempat_lahir'] ?? null,
        'tanggal_lahir'        => $p['tanggal_lahir'] ?? null,
        'tempat_tanggal_lahir' => ($p['tempat_lahir'] ?? '') . ', ' . tanggal_indo($p['tanggal_lahir'] ?? null),
        'jenis_kelamin'        => $p['jenis_kelamin'] ?? null,
        'agama'                => $p['agama'] ?? null,
        'status_kawin'         => $p['status_kawin'] ?? null,
        'pekerjaan'            => $p['pekerjaan'] ?? null,
        'kewarganegaraan'      => ($p['kewarganegaraan'] ?? '') ?: 'WNI',
        'alamat'               => $p['alamat'] ?? null,
        'rt'                   => $p['rt'] ?? null,
        'rw'                   => $p['rw'] ?? null,
        'alamat_lengkap'       => ($p['alamat'] ?? '') . ' RT ' . ($p['rt'] ?? '') . '/RW ' . ($p['rw'] ?? '') . ', ' . kel('nama'),
    ];
}

/** Kode data pemohon yang bisa dipakai di template surat. */
function snapshot_kosong(): array
{
    return array_fill_keys(['nama', 'nik', 'no_kk', 'tempat_lahir', 'tanggal_lahir', 'tempat_tanggal_lahir', 'jenis_kelamin', 'agama', 'status_kawin', 'pekerjaan', 'kewarganegaraan', 'alamat', 'rt', 'rw', 'alamat_lengkap', 'no_hp', 'email'], '');
}

/** Urutan data pemohon yang ditampilkan di surat dan di halaman periksa. */
const FIELD_PEMOHON = [
    'nama'                 => 'Nama lengkap',
    'nik'                  => 'NIK',
    'no_kk'                => 'Nomor KK',
    'tempat_tanggal_lahir' => 'Tempat, tanggal lahir',
    'jenis_kelamin'        => 'Jenis kelamin',
    'agama'                => 'Agama',
    'status_kawin'         => 'Status perkawinan',
    'pekerjaan'            => 'Pekerjaan',
    'kewarganegaraan'      => 'Kewarganegaraan',
    'alamat_lengkap'       => 'Alamat',
];

// =====================================================================
//  TANGGAL & TEKS
// =====================================================================
function tanggal_indo(?string $tgl, bool $jam = false): string
{
    if (!$tgl) return '-';
    $t = strtotime($tgl);
    if (!$t) return $tgl;
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t) . ($jam ? ', ' . date('H.i', $t) : '');
}

function inisial(string $nama): string
{
    $hasil = '';
    foreach (array_slice(preg_split('/\s+/', trim($nama)), 0, 2) as $k) $hasil .= mb_strtoupper(mb_substr($k, 0, 1));
    return $hasil;
}

function bulan_romawi(int $b): string
{
    return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$b];
}

// =====================================================================
//  LAYANAN: syarat & isian khusus ditulis per baris di database
// =====================================================================
function layanan_aktif(): array
{
    return semua(DB::table('layanan')->where('aktif', 1)->orderBy('urutan')->orderBy('id'));
}

function cari_layanan(int $id, bool $hanyaAktif = true): ?array
{
    $q = DB::table('layanan')->where('id', $id);
    if ($hanyaAktif) $q->where('aktif', 1);
    return baris($q);
}

/**
 * "KTP pemohon" -> wajib diunggah; "Foto tempat usaha (opsional)" -> boleh tidak diunggah;
 * "Materai Rp 10.000 (dibawa saat pengambilan)" -> tidak diunggah, cukup dibawa ke kantor.
 */
function parse_syarat(string $teks): array
{
    $hasil = [];
    foreach (preg_split('/\R/', $teks) as $baris) {
        $baris = trim($baris);
        if ($baris === '') continue;
        $unggah = stripos($baris, '(dibawa') === false;
        $hasil[] = ['label' => $baris, 'wajib' => $unggah && stripos($baris, '(opsional)') === false, 'unggah' => $unggah];
    }
    return $hasil;
}

/** Hanya syarat yang diunggah lewat website. */
function syarat_unggah(string $teks): array
{
    return array_values(array_filter(parse_syarat($teks), fn ($s) => $s['unggah']));
}

/** Pengingat hanya untuk materai yang memang disyaratkan dibawa, bukan berkas unggahan. */
function pengingat_materai(string $syarat): ?string
{
    $materai = [];
    foreach (parse_syarat($syarat) as $s) {
        if ($s['unggah'] || !preg_match('/\b(materai|meterai)\b/iu', $s['label'])) continue;
        $materai[] = lcfirst(trim(preg_replace('/\s*\(dibawa[^)]*\)/iu', '', $s['label'])));
    }
    return $materai ? 'Jangan lupa membawa ' . implode(', ', array_unique($materai)) . ' saat pengambilan surat.' : null;
}

// ---------- Seksi pelayanan ----------
/** [kunci => nama], urut sesuai config/kelurahan.php */
function daftar_seksi(): array
{
    return array_map(fn ($s) => $s['nama'], (array) kel('seksi', []));
}

function nama_seksi(?string $kunci): string
{
    return daftar_seksi()[$kunci ?? ''] ?? 'Lainnya';
}

/** Kelompokkan daftar layanan per seksi: [kunci => [layanan, ...]] (seksi kosong tidak ikut). */
function layanan_per_seksi(array $layanan): array
{
    $hasil = array_fill_keys(array_keys(daftar_seksi()), []);
    foreach ($layanan as $l) {
        $k = isset($hasil[$l['seksi'] ?? '']) ? $l['seksi'] : 'lainnya';
        $hasil[$k][] = $l;
    }
    return array_filter($hasil);
}

const JENIS_SURAT = [
    'keterangan' => 'Keterangan / pengantar (TTD Lurah)',
    'pernyataan' => 'Pernyataan (TTD pemohon + materai)',
    'rekomendasi' => 'Rekomendasi / permohonan (TTD pemohon + Lurah)',
];

/** Formulir kosong yang bisa diunduh warga: public/assets/formulir/{slug}.pdf (kalau ada). */
function formulir_layanan(?string $slug): ?string
{
    if (!$slug || !preg_match('/^[a-z0-9-]+$/', $slug)) return null;
    $rel = 'assets/formulir/' . $slug . '.pdf';
    return is_file(public_path($rel)) ? $rel : null;
}

/** "kode | Label | tipe | wajib" -> array isian */
function parse_isian(string $teks): array
{
    $hasil = [];
    foreach (preg_split('/\R/', $teks) as $baris) {
        $bagian = array_map('trim', explode('|', $baris));
        if (count($bagian) < 2 || $bagian[0] === '') continue;
        $kode = preg_replace('/[^a-z0-9_]/', '', strtolower($bagian[0]));
        if ($kode === '') continue;
        $tipe = strtolower($bagian[2] ?? 'text');
        $opsi = [];
        if (str_starts_with($tipe, 'select:')) {
            $opsi = array_values(array_filter(array_map('trim', explode(',', substr($bagian[2], 7)))));
            $tipe = 'select';
        }
        if (!in_array($tipe, ['text', 'textarea', 'date', 'number', 'select', 'ahli_waris'], true)) $tipe = 'text';
        $hasil[] = [
            'kode'  => $kode,
            'label' => $bagian[1],
            'tipe'  => $tipe,
            'opsi'  => $opsi,
            'wajib' => strtolower($bagian[3] ?? 'wajib') !== 'opsional',
        ];
    }
    return $hasil;
}

/** Nilai isian siap tampil (tanggal diubah ke format Indonesia). */
function nilai_isian(array $isian, array $data): string
{
    $v = $data[$isian['kode']] ?? '';
    if ($isian['tipe'] === 'ahli_waris') return is_array($v) ? count($v) . ' orang' : '-';
    if ($v === '' || $v === null) return '-';
    if (is_array($v)) return '-';
    return $isian['tipe'] === 'date' ? tanggal_indo($v) : (string) $v;
}

// =====================================================================
//  UNGGAH BERKAS (pemeriksaan lengkap ada di App\Support\Unggahan)
// =====================================================================
const MIME_BERKAS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
const MIME_GAMBAR = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/** Berkas persyaratan warga: storage/app/private/berkas/TAHUN/BULAN (tidak bisa dibuka langsung dari web). */
function simpan_berkas_persyaratan($f): array
{
    return app(\App\Services\BerkasService::class)->simpanBerkasPersyaratan($f);
}

function folder_berkas(): string
{
    return app(\App\Services\BerkasService::class)->folderBerkas();
}

function hapus_berkas_persyaratan(?string $path): void
{
    app(\App\Services\BerkasService::class)->hapusBerkasPersyaratan($path);
}

/** Foto berita/pejabat: publik, disimpan di public/assets/img/upload/... (gambar diproses ulang, metadata dibuang). */
function simpan_gambar_publik($f, string $sub): string
{
    return app(\App\Services\BerkasService::class)->simpanGambarPublik($f, $sub);
}

function hapus_gambar_publik(?string $path): void
{
    app(\App\Services\BerkasService::class)->hapusGambarPublik($path);
}

function ukuran_file(int $byte): string
{
    return $byte >= 1048576 ? number_format($byte / 1048576, 1, ',', '.') . ' MB' : max(1, round($byte / 1024)) . ' KB';
}

// =====================================================================
//  PENGAJUAN
// =====================================================================
function cari_pengajuan(int $id): ?array
{
    return app(\App\Services\PengajuanService::class)->cari($id);
}

function berkas_pengajuan(int $id): array
{
    return app(\App\Services\PengajuanService::class)->berkas($id);
}

function riwayat_pengajuan(int $id): array
{
    return app(\App\Services\PengajuanService::class)->riwayat($id);
}

function kode_pengajuan_baru(): string
{
    return app(\App\Services\PengajuanService::class)->buatKodeBaru();
}

/** Ubah status + catat riwayat + kirim notifikasi/email pemberitahuan. */
function ubah_status(int $pengajuanId, string $status, ?string $catatan, ?int $olehId, array $tambahan = []): void
{
    app(\App\Services\PengajuanService::class)->ubahStatus($pengajuanId, $status, $catatan, $olehId, $tambahan);
}

// =====================================================================
//  NOTIFIKASI DI WEB (lonceng)
// =====================================================================
function buat_notifikasi(int $userId, string $judul, string $pesan, ?string $tautan = null, string $jenis = 'info'): void
{
    app(\App\Services\NotifikasiService::class)->kirim($userId, $judul, $pesan, $tautan, $jenis);
}

/** Kirim notifikasi ke semua pegawai & admin yang aktif (kecuali pelaku). */
function notifikasi_pegawai(string $judul, string $pesan, ?string $tautan, string $jenis = 'info', ?int $kecuali = null): void
{
    app(\App\Services\NotifikasiService::class)->kirimKePegawai($judul, $pesan, $tautan, $jenis, $kecuali);
}

/** Dipanggil otomatis setiap status pengajuan berubah. */
function notifikasi_status(int $pengajuanId, string $status, ?string $catatan, ?int $olehId): void
{
    app(\App\Services\NotifikasiService::class)->notifikasiStatus($pengajuanId, $status, $catatan, $olehId);
}

function jumlah_notifikasi_baru(int $userId): int
{
    return app(\App\Services\NotifikasiService::class)->jumlahBaru($userId);
}

function id_notifikasi_terakhir(int $userId): int
{
    return app(\App\Services\NotifikasiService::class)->idTerakhir($userId);
}

/** "5 menit lalu", "2 jam lalu", dst. */
function waktu_lalu(string $waktu): string
{
    $d = time() - strtotime($waktu);
    if ($d < 60) return 'baru saja';
    if ($d < 3600) return floor($d / 60) . ' menit lalu';
    if ($d < 86400) return floor($d / 3600) . ' jam lalu';
    if ($d < 604800) return floor($d / 86400) . ' hari lalu';
    return tanggal_indo($waktu);
}

/** Tautan notifikasi yang aman: hanya alamat di dalam situs ini (cegah open redirect). */
function tautan_notifikasi_aman(?string $tautan): ?string
{
    if (!$tautan) return null;
    $tautan = trim($tautan);
    if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//|\\\\)#i', $tautan) || str_contains($tautan, '\\') || preg_match('/[\x00-\x1F]/', $tautan)) {
        return null;
    }
    return ltrim($tautan, '/');
}

function kabari_warga(int $pengajuanId): void
{
    $p = cari_pengajuan($pengajuanId);
    if (!$p || !email_aktif() || empty($p['email_warga'])) return;
    $pesan = [
        'perbaikan'    => 'Pengajuan kamu perlu diperbaiki. Silakan buka website untuk melihat catatan dari petugas.',
        'ditolak'      => 'Mohon maaf, pengajuan kamu tidak dapat diproses. Silakan buka website untuk melihat alasannya.',
        'siap_diambil' => 'Surat kamu sudah selesai dan siap diambil di kantor kelurahan. Jangan lupa membawa KTP asli.',
    ][$p['status']] ?? '';
    if ($p['status'] === 'siap_diambil' && ($pengingat = pengingat_materai($p['syarat_layanan'] ?? ''))) {
        $pesan .= ' ' . $pengingat;
    }
    $isi = '<p>Halo ' . e($p['pemohon']['nama'] ?? '') . ',</p><p>' . e($pesan) . '</p>'
         . '<p><b>' . e($p['nama_layanan']) . '</b><br>Kode pengajuan: ' . e($p['kode']) . '<br>Status: ' . e(label_status($p['status'])) . '</p>'
         . '<p><a href="' . e(url('warga/detail?id=' . $p['id'])) . '">Lihat pengajuan</a></p>';
    kirim_email($p['email_warga'], $p['pemohon']['nama'] ?? '', 'Status pengajuan ' . $p['kode'] . ' - ' . kel('nama'), template_email('Status pengajuan surat', $isi));
}

/**
 * Simpan nomor surat yang diisi petugas sesuai penomoran seksi.
 * Kunci persetujuan agar pengajuan yang sama tidak disetujui bersamaan.
 */
function setujui_dengan_nomor_surat(array $p, int $olehId, string $nomor): string
{
    return app(\App\Services\PengajuanService::class)->setujuiDenganNomorSurat($p, $olehId, $nomor);
}

// =====================================================================
//  ISI SURAT
// =====================================================================
function tabel_ahli_waris(array $baris, bool $kolomTtd = false): string
{
    return app(\App\Services\PengajuanService::class)->tabelAhliWaris($baris, $kolomTtd);
}

/** Ubah template layanan menjadi paragraf HTML dengan data pengajuan (semua nilai di-escape). */
function isi_surat(array $p): string
{
    return app(\App\Services\PengajuanService::class)->isiSurat($p);
}

/** "Kelurahan Pejagan Kecamatan Bangkalan Kabupaten Bangkalan" */
function wilayah_lengkap(): string
{
    return trim(kel('nama') . ' ' . str_replace(',', '', (string) kel('wilayah')));
}

/** Daftar pejabat "Mengetahui" dari kolom layanan.mengetahui (dipisah titik koma). */
function daftar_mengetahui(?string $teks): array
{
    return array_values(array_filter(array_map('trim', explode(';', (string) $teks))));
}

/** Pejabat penanda tangan (Lurah) dari struktur organisasi. */
function pejabat_lurah(): array
{
    $q = DB::table('pejabat')->where('tingkat', 1);
    if (\Illuminate\Support\Facades\Schema::hasColumn('pejabat', 'aktif')) {
        $q->where('aktif', 1);
    }
    $r = baris($q->orderBy('urutan')->orderBy('id'));
    return $r ?: ['nama' => '....................', 'nip' => '', 'jabatan' => 'Lurah'];
}

// =====================================================================
//  TAMPILAN FORMULIR (kelas Tailwind yang dipakai berulang)
// =====================================================================
const KELAS_INPUT        = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-biru-500 focus:ring-4 focus:ring-biru-100';
const KELAS_LABEL        = 'mb-1.5 block text-sm font-semibold text-slate-700';
const KELAS_TOMBOL       = 'inline-flex items-center justify-center gap-2 rounded-xl bg-biru-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lembut transition hover:bg-biru-700 disabled:opacity-60';
const KELAS_TOMBOL_GARIS = 'inline-flex items-center justify-center gap-2 rounded-xl border-2 border-biru-600 bg-white px-5 py-2 text-sm font-semibold text-biru-700 transition hover:bg-biru-50';
const KELAS_KARTU        = 'rounded-3xl bg-white p-5 shadow-[0_12px_32px_-20px_rgba(30,58,138,.35)] ring-1 ring-slate-100 sm:p-6';

const HUBUNGAN_WARIS = ['Istri', 'Suami', 'Anak kandung', 'Anak angkat', 'Ayah', 'Ibu', 'Saudara kandung', 'Cucu', 'Lainnya'];

function pilihan(array $opsi, ?string $terpilih, string $kosong = 'Pilih...'): string
{
    $html = '<option value="">' . e($kosong) . '</option>';
    foreach ($opsi as $o) {
        $html .= '<option value="' . e($o) . '"' . ((string) $terpilih === $o ? ' selected' : '') . '>' . e($o) . '</option>';
    }
    return $html;
}

/** Satu baris isian ahli waris. $i = indeks baris (atau "__i__" untuk cetakan JavaScript). */
function baris_ahli_waris(string $kode, string $i, array $r = []): string
{
    $n = 'isian[' . $kode . '][' . e($i) . ']';
    $k = 'w-full min-w-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-biru-500 focus:ring-2 focus:ring-biru-100';
    $s = fn ($v) => e(is_string($v) ? $v : '');
    return '<div class="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-[28px_1.4fr_1fr_1fr_1fr_36px] sm:items-center" data-baris>'
        . '<span class="text-sm font-bold text-biru-700" data-nomor></span>'
        . '<input name="' . $n . '[nama]" value="' . $s($r['nama'] ?? '') . '" placeholder="Nama lengkap" class="' . $k . '">'
        . '<select name="' . $n . '[hubungan]" class="' . $k . '">' . pilihan(HUBUNGAN_WARIS, is_string($r['hubungan'] ?? null) ? $r['hubungan'] : '', 'Hubungan') . '</select>'
        . '<input name="' . $n . '[tempat_lahir]" value="' . $s($r['tempat_lahir'] ?? '') . '" placeholder="Tempat lahir" class="' . $k . '">'
        . '<input type="date" name="' . $n . '[tanggal_lahir]" value="' . $s($r['tanggal_lahir'] ?? '') . '" class="' . $k . '">'
        . '<button type="button" data-hapus-baris class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Hapus baris">&times;</button>'
        . '</div>';
}

/** Kolom formulir untuk satu isian khusus layanan. */
function input_isian(array $d, $nilai): string
{
    $nama  = 'isian[' . $d['kode'] . ']';
    $id    = 'isian-' . $d['kode'];
    $wajib = $d['wajib'] ? ' required' : '';
    $tanda = $d['wajib'] ? ' <span class="text-red-500">*</span>' : ' <span class="font-normal text-slate-400">(opsional)</span>';
    $label = '<label for="' . $id . '" class="' . KELAS_LABEL . '">' . e($d['label']) . $tanda . '</label>';
    $lebar = in_array($d['tipe'], ['textarea', 'ahli_waris'], true) ? 'sm:col-span-2' : '';
    $teks  = is_array($nilai) ? '' : (string) $nilai;

    switch ($d['tipe']) {
        case 'textarea':
            $kolom = '<textarea id="' . $id . '" name="' . $nama . '" rows="3" class="' . KELAS_INPUT . '"' . $wajib . '>' . e($teks) . '</textarea>';
            break;
        case 'date':
            $kolom = '<input type="date" id="' . $id . '" name="' . $nama . '" value="' . e($teks) . '" class="' . KELAS_INPUT . '"' . $wajib . '>';
            break;
        case 'number':
            $kolom = '<input type="number" min="0" id="' . $id . '" name="' . $nama . '" value="' . e($teks) . '" class="' . KELAS_INPUT . '"' . $wajib . '>';
            break;
        case 'select':
            $kolom = '<select id="' . $id . '" name="' . $nama . '" class="' . KELAS_INPUT . '"' . $wajib . '>' . pilihan($d['opsi'], $teks) . '</select>';
            break;
        case 'ahli_waris':
            $baris = '';
            foreach (is_array($nilai) ? array_values($nilai) : [] as $i => $r) {
                if (is_array($r)) $baris .= baris_ahli_waris($d['kode'], (string) $i, $r);
            }
            $kolom = '<div data-ahli-waris class="space-y-2">'
                   . '<div class="space-y-2" data-baris-wadah>' . $baris . '</div>'
                   . '<template>' . baris_ahli_waris($d['kode'], '__i__') . '</template>'
                   . '<button type="button" data-tambah-baris class="text-sm font-semibold text-biru-700 hover:underline">+ Tambah ahli waris</button>'
                   . '</div>';
            break;
        default:
            $kolom = '<input id="' . $id . '" name="' . $nama . '" value="' . e($teks) . '" class="' . KELAS_INPUT . '"' . $wajib . '>';
    }
    return '<div class="' . $lebar . '">' . $label . $kolom . '</div>';
}

/** Periksa & rapikan isian dari formulir. Mengembalikan [data bersih, pesan galat atau null]. */
function validasi_isian(array $defs, array $masuk): array
{
    $bersih = [];
    foreach ($defs as $d) {
        $v = $masuk[$d['kode']] ?? '';
        if ($d['tipe'] === 'ahli_waris') {
            $baris = [];
            foreach (is_array($v) ? $v : [] as $r) {
                if (!is_array($r) || trim((string) (is_string($r['nama'] ?? null) ? $r['nama'] : '')) === '') continue;
                $r = [
                    'nama'          => mb_substr(trim((string) $r['nama']), 0, 100),
                    'hubungan'      => in_array($r['hubungan'] ?? '', HUBUNGAN_WARIS, true) ? $r['hubungan'] : '',
                    'tempat_lahir'  => mb_substr(trim(is_string($r['tempat_lahir'] ?? null) ? $r['tempat_lahir'] : ''), 0, 60),
                    'tanggal_lahir' => preg_match('/^\d{4}-\d{2}-\d{2}$/', is_string($r['tanggal_lahir'] ?? null) ? $r['tanggal_lahir'] : '') ? $r['tanggal_lahir'] : '',
                ];
                if ($r['hubungan'] === '') return [$bersih, 'Pilih hubungan untuk ahli waris "' . $r['nama'] . '".'];
                $baris[] = $r;
                if (count($baris) > 50) return [$bersih, 'Daftar ahli waris maksimal 50 orang.'];
            }
            if ($d['wajib'] && !$baris) return [$bersih, 'Isi minimal satu ahli waris.'];
            $bersih[$d['kode']] = $baris;
            continue;
        }
        $v = mb_substr(trim(is_string($v) ? $v : ''), 0, 500);
        if ($v === '') {
            if ($d['wajib']) return [$bersih, $d['label'] . ' wajib diisi.'];
            $bersih[$d['kode']] = '';
            continue;
        }
        if ($d['tipe'] === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return [$bersih, $d['label'] . ' harus berupa tanggal.'];
        if ($d['tipe'] === 'number' && !is_numeric($v)) return [$bersih, $d['label'] . ' harus berupa angka.'];
        if ($d['tipe'] === 'select' && !in_array($v, $d['opsi'], true)) return [$bersih, 'Pilihan ' . $d['label'] . ' tidak valid.'];
        $bersih[$d['kode']] = $v;
    }
    return [$bersih, null];
}

// Warna & ikon kartu berita per kategori
const WARNA_KATEGORI = [
    'Pengumuman' => ['chip' => 'bg-biru-600',    'latar' => 'from-biru-500 to-biru-800',      'ikon' => 'M11 5 6 9H2v6h4l5 4V5zm4.5 3.5a5 5 0 010 7M18.4 5.6a9 9 0 010 12.8'],
    'Kegiatan'   => ['chip' => 'bg-emerald-600', 'latar' => 'from-emerald-400 to-teal-700',   'ikon' => 'M17 20h5v-2a3 3 0 00-5.4-1.8M17 20H7m10 0v-2c0-.7-.1-1.3-.4-1.8M7 20H2v-2a3 3 0 015.4-1.8M7 20v-2c0-.7.1-1.3.4-1.8m0 0a5 5 0 019.2 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
    'Berita'     => ['chip' => 'bg-indigo-600',  'latar' => 'from-indigo-400 to-indigo-800',  'ikon' => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2M7 8h6M7 12h6M7 16h4'],
];
const KATEGORI_BERITA = ['Berita', 'Kegiatan', 'Pengumuman'];

const IKON_LAYANAN = [
    'Gedung'   => 'M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6',
    'Toko'     => 'M4 7h16l-1 4H5L4 7zm1 4v8h14v-8M9 19v-4h6v4M8 7l1-3h6l1 3',
    'Lokasi'   => 'M12 21s-7-6.2-7-11a7 7 0 1114 0c0 4.8-7 11-7 11zm0-8a3 3 0 100-6 3 3 0 000 6z',
    'Hati'     => 'M12 21C7 17 3 13.5 3 9a4.5 4.5 0 019-1 4.5 4.5 0 019 1c0 4.5-4 8-9 12z',
    'Nisan'    => 'M7 3h10v18H7zM10 8h4M12 6v6',
    'Dokumen'  => 'M9 12h6m-6 4h6M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2z',
    'Keluarga' => 'M17 20h5v-2a3 3 0 00-5.4-1.8M9 20H2v-2a4 4 0 017-2.6M15 7a3 3 0 11-6 0 3 3 0 016 0z',
    'Rumah'    => 'M3 12l9-8 9 8M5 10v10h14V10',
    'Kartu'    => 'M3 7h18v10H3zM7 11h4M7 14h6M15 11h2',
    'Cincin'   => 'M12 21a7 7 0 100-14 7 7 0 000 14zM9 3h6l-3 4z',
];

const TINGKAT_PEJABAT = [
    1 => 'Pimpinan (Lurah)',
    2 => 'Sekretaris Lurah',
    3 => 'Kepala Seksi',
    4 => 'Staf / Pelaksana',
];

const UNIT_KERJA_PEJABAT = [
    'pimpinan'     => 'Pimpinan Kelurahan',
    'sekretariat'  => 'Sekretariat',
    'pemerintahan' => 'Seksi Pemerintahan',
    'pemberdayaan' => 'Seksi Pemberdayaan Masyarakat',
    'kesmas'       => 'Seksi Kesejahteraan Masyarakat',
];

const STATUS_KEPEGAWAIAN = ['PNS', 'PPPK PW'];

// ---------- Dasbor ----------
/** Ucapan sesuai jam. */
function salam_waktu(): string
{
    $j = (int) date('G');
    return $j < 11 ? 'Selamat pagi' : ($j < 15 ? 'Selamat siang' : ($j < 18 ? 'Selamat sore' : 'Selamat malam'));
}

/** Ikon garis (Heroicons) yang dipakai kartu angka dasbor. */
const IKON_DASBOR = [
    'masuk'   => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.6a1 1 0 01.7.3l5.4 5.4a1 1 0 01.3.7V19a2 2 0 01-2 2z',
    'periksa' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
    'ttd'     => 'M15.2 5.2l3.6 3.6M16.7 3.7a2.5 2.5 0 113.6 3.6L6.5 21H3v-3.6L16.7 3.7z',
    'siap'    => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
    'selesai' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
    'proses'  => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
    'perbaikan' => 'M12 9v2m0 4h.01M5.1 19h13.8c1.5 0 2.5-1.7 1.7-3L13.7 4c-.8-1.3-2.6-1.3-3.4 0L3.4 16c-.8 1.3.2 3 1.7 3z',
];

/** Kartu angka sederhana: ikon bulat + angka + label. $warna = nama warna Tailwind (amber, indigo, ...). */
function kartu_angka(string $label, int $angka, string $ikon, string $warna, ?string $tautan = null, float $tunda = 0): string
{
    $kelasWarna = [
        'biru'    => 'bg-biru-50 text-biru-600',
        'amber'   => 'bg-amber-50 text-amber-600',
        'indigo'  => 'bg-indigo-50 text-indigo-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'orange'  => 'bg-orange-50 text-orange-600',
    ][$warna] ?? 'bg-biru-50 text-biru-600';
    $tag = $tautan ? 'a href="' . e(url($tautan)) . '"' : 'div';
    return '<' . $tag . ' class="muncul flex items-center gap-3 rounded-3xl bg-white p-4 sm:gap-4 sm:p-5 shadow-[0_12px_32px_-20px_rgba(30,58,138,.35)] ring-1 ring-slate-100 transition'
         . ($tautan ? ' hover:-translate-y-0.5 hover:ring-biru-200' : '') . '" style="--t:' . $tunda . 's">'
         . '<span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl sm:h-12 sm:w-12 ' . $kelasWarna . '">'
         . '<svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="' . (IKON_DASBOR[$ikon] ?? '') . '"/></svg></span>'
         . '<span class="min-w-0"><span class="block text-2xl font-extrabold text-biru-950">' . $angka . '</span>'
         . '<span class="block text-xs font-medium leading-tight text-slate-500">' . e($label) . '</span></span>'
         . '</' . ($tautan ? 'a' : 'div') . '>';
}

/** Isi file SVG ilustrasi (dari public/assets/img) untuk ditempel langsung di halaman. */
function svg_ilustrasi(string $nama): string
{
    $file = public_path('assets/img/' . basename($nama));
    return is_file($file) ? (string) file_get_contents($file) : '';
}

// =====================================================================
//  EMAIL
// =====================================================================
function email_aktif(): bool
{
    return config('mail.default') === 'smtp' && (string) config('mail.mailers.smtp.username') !== '' && (string) config('mail.mailers.smtp.password') !== '';
}

/**
 * Kirim email lewat SMTP (Gmail) bawaan Laravel.
 * Kalau email belum diatur dan aplikasi berjalan di komputer sendiri (APP_ENV=local + APP_DEBUG=true),
 * tautan ditampilkan di layar supaya bisa diuji. Di server online hal ini TIDAK pernah terjadi.
 */
function kirim_email(string $ke, string $nama, string $judul, string $html, string $tautanUji = ''): bool
{
    if (email_aktif()) {
        try {
            Mail::send([], [], function ($m) use ($ke, $nama, $judul, $html) {
                $m->to($ke, $nama)->subject($judul)
                  ->html($html)
                  ->text(strip_tags(str_replace(['<br>', '</p>'], "\n", $html)));
            });
            return true;
        } catch (Throwable $ex) {
            Log::error('Gagal kirim email: ' . $ex->getMessage());
            if (!config('app.debug')) return false;
        }
    }

    // Mode pengembangan: tampilkan tautan di layar
    if (config('app.debug') && app()->environment('local') && $tautanUji !== '') {
        session(['tautan_uji' => $tautanUji]);
        return true;
    }
    return false;
}

function template_email(string $judul, string $isi): string
{
    $kel = e(kel('nama'));
    $judul = e($judul);
    return <<<HTML
    <div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;background:#f8fafc;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0">
      <div style="background:linear-gradient(90deg,#1e3a8a,#3b82f6,#1e3a8a);color:#fff;padding:20px 24px;font-size:18px;font-weight:bold">{$kel}</div>
      <div style="padding:24px;color:#1f2937;line-height:1.6">
        <h2 style="margin-top:0;color:#1d4ed8">{$judul}</h2>
        {$isi}
      </div>
      <div style="padding:14px 24px;font-size:12px;color:#6b7280;border-top:1px solid #e2e8f0">Email ini dikirim otomatis. Mohon tidak membalas email ini.</div>
    </div>
    HTML;
}

/** Nonce Content-Security-Policy untuk tag <script> di halaman ini. */
function csp_nonce(): string
{
    return app()->bound('csp-nonce') ? (string) app('csp-nonce') : '';
}

// =====================================================================
//  BERANDA (dulu didefinisikan di index.php)
// =====================================================================
function gambar_publik_ada(?string $path): bool
{
    if ($path && app(\App\Services\SupabaseStorageService::class)->pathDariUrlPublik($path) !== null) return true;
    return !empty($path) && !str_contains($path, '..') && is_file(public_path($path));
}

/** Kartu satu pejabat di struktur organisasi */
function kartu_pejabat(array $p, bool $utama = false): string
{
    $avatar = gambar_publik_ada($p['foto'] ?? null)
        ? '<img src="' . e(asset($p['foto']) . '?v=' . (@filemtime(public_path($p['foto'])) ?: 1)) . '" alt="' . e($p['nama']) . '" loading="lazy" class="h-full w-full object-cover object-top">'
        : '<span>' . e(inisial($p['nama'])) . '</span>';
    $kartu  = $utama ? 'bg-gradient-to-br from-biru-600 to-biru-800 text-white ring-biru-700 shadow-lembut' : 'bg-white text-slate-800 ring-slate-200';
    $bulat  = $utama ? 'bg-white/15 text-white ring-white/40' : 'bg-biru-50 text-biru-700 ring-biru-100';
    $jabat  = $utama ? 'text-biru-100' : 'text-biru-600';
    $nip    = $utama ? 'text-biru-200' : 'text-slate-400';
    $sub    = trim((string) ($p['nip'] ?? ''));
    if ($sub !== '' && !str_starts_with(strtoupper($sub), 'NIP')) {
        $sub = 'NIP. ' . $sub;
    }
    $badgePlt = !empty($p['is_plt'])
        ? '<span class="mt-1 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Plt.</span>'
        : '';
    return '<div class="flex h-full w-full max-w-[270px] flex-col items-center rounded-2xl p-5 text-center ring-1 transition duration-300 hover:-translate-y-1 hover:shadow-xl ' . $kartu . '">'
         . '<div class="mx-auto grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-full text-lg font-bold ring-4 ' . $bulat . '">' . $avatar . '</div>'
         . '<p class="mt-3 text-[11px] font-bold uppercase tracking-wider ' . $jabat . '">' . e($p['jabatan']) . '</p>'
         . $badgePlt
         . '<p class="mt-1 font-bold leading-snug">' . e($p['nama']) . '</p>'
         . ($sub !== '' ? '<p class="mt-0.5 text-xs ' . $nip . '">' . e($sub) . '</p>' : '')
         . '</div>';
}

/** Label kecil di atas judul bagian */
function label_bagian(string $teks, bool $gelap = false): string
{
    $warna = $gelap ? 'text-langit-300' : 'text-biru-600';
    return '<p class="text-xs font-bold uppercase tracking-[.2em] ' . $warna . '">' . e($teks) . '</p>';
}

function video_berita_ada(?string $path): bool
{
    if (!$path) return false;
    $cloud = app(\App\Services\SupabaseStorageService::class);
    $remote = $cloud->pathDariUrlPublik($path);
    if ($remote !== null) return (bool) preg_match('~^berita-video/[a-f0-9]{32}\.mp4$~', $remote);
    return (bool) preg_match('~^assets/video/berita/[a-f0-9]{32}\.mp4$~', $path) && gambar_publik_ada($path);
}

function embed_video_berita(?string $url): ?string
{
    if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) return null;
    $parts = parse_url($url);
    if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) return null;
    $host = strtolower($parts['host']);
    $path = trim($parts['path'] ?? '', '/');
    parse_str($parts['query'] ?? '', $query);

    if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'], true)) {
        $id = in_array($host, ['youtu.be', 'www.youtu.be'], true) ? $path : (($path === 'watch') ? ($query['v'] ?? '') : (preg_match('~^(?:shorts|embed)/([A-Za-z0-9_-]{11})$~', $path, $m) ? $m[1] : ''));
        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? 'https://www.youtube-nocookie.com/embed/' . $id : null;
    }
    if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
        if (preg_match('~^(?:video/)?([0-9]{6,12})$~', $path, $m)) return 'https://player.vimeo.com/video/' . $m[1];
    }
    return null;
}

/** Thumbnail video YouTube dari URL yang sudah divalidasi oleh embed_video_berita(). */
function thumbnail_youtube_berita(?string $url): ?string
{
    $embed = embed_video_berita($url);
    if ($embed && preg_match('~^https://www\.youtube-nocookie\.com/embed/([A-Za-z0-9_-]{11})$~', $embed, $m)) {
        return 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg';
    }
    return null;
}
