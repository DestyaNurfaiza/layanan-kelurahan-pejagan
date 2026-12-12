<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder resmi Struktur Organisasi Kelurahan Pejagan berdasarkan
 * "STRUKTUR ORGANISASI KELURAHAN PEJAGAN(1).xlsx" (22 individu unik, 24 penugasan jabatan).
 * Idempotent: aman dijalankan berulang kali tanpa menduplikasi data atau menimpa foto/ubah admin.
 */
class StrukturOrganisasiSeeder extends Seeder
{
    public function run(): void
    {
        $kini = now()->format('Y-m-d H:i:s');

        // Hapus hanya placeholder contoh lama dari DatabaseSeeder awal
        DB::table('pejabat')->whereIn('nama', ['Nama Sekretaris', 'Nama Kasi'])->delete();

        $individu = [
            [
                'nama' => 'ABD. AZIS, SE', 'tingkat' => 1, 'jabatan' => 'Lurah', 'unit_kerja' => 'pimpinan',
                'status_kepegawaian' => 'PNS', 'pangkat' => 'Penata Tk. I', 'golongan' => null,
                'nip' => '19811211 200701 1 006', 'foto' => 'assets/img/upload/struktur/abd-azis.webp',
                'urutan' => 1, 'catatan_verifikasi' => null,
                'penugasan' => [
                    ['jabatan' => 'Lurah', 'unit_kerja' => 'pimpinan', 'tingkat' => 1, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 0, 'urutan' => 1],
                ],
            ],
            [
                'nama' => 'TRIANA INDAH LESTARI, SE. MM', 'tingkat' => 2, 'jabatan' => 'Sekretaris Lurah', 'unit_kerja' => 'sekretariat',
                'status_kepegawaian' => 'PNS', 'pangkat' => 'Penata Tk. I', 'golongan' => 'III/d',
                'nip' => '19820910 201001 2 021', 'foto' => null,
                'urutan' => 1, 'catatan_verifikasi' => 'Foto belum tersedia pada Excel',
                'penugasan' => [
                    ['jabatan' => 'Sekretaris Lurah', 'unit_kerja' => 'sekretariat', 'tingkat' => 2, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 0, 'urutan' => 1],
                    ['jabatan' => 'Plt. Kasie Pemerintahan', 'unit_kerja' => 'pemerintahan', 'tingkat' => 3, 'is_utama' => 0, 'is_plt' => 1, 'perlu_konfirmasi' => 0, 'urutan' => 1],
                ],
            ],
            [
                'nama' => 'MOCH MAULIDI, SE', 'tingkat' => 4, 'jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'sekretariat',
                'status_kepegawaian' => 'PNS', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => null,
                'urutan' => 2, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi); foto belum tersedia',
                'penugasan' => [
                    ['jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'sekretariat', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 2],
                ],
            ],
            [
                'nama' => 'ROLIYANA, SE', 'tingkat' => 4, 'jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'sekretariat',
                'status_kepegawaian' => 'PNS', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => null,
                'urutan' => 3, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi); foto belum tersedia',
                'penugasan' => [
                    ['jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'sekretariat', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 3],
                ],
            ],
            [
                'nama' => 'RIAWAN SLAMET PRIBADI', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'sekretariat',
                'status_kepegawaian' => 'PNS', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/riawan-slamet-pribadi.webp',
                'urutan' => 4, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'sekretariat', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 4],
                ],
            ],
            [
                'nama' => 'MUNT TJAHJONO, SE', 'tingkat' => 4, 'jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'sekretariat',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => null,
                'urutan' => 5, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi); foto belum tersedia',
                'penugasan' => [
                    ['jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'sekretariat', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 5],
                ],
            ],
            [
                'nama' => 'VINA MEI LESTARI, SM', 'tingkat' => 4, 'jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'sekretariat',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/vina-mei-lestari.webp',
                'urutan' => 6, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'sekretariat', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 6],
                ],
            ],
            [
                'nama' => 'SYAIFUL ARIEF, SE', 'tingkat' => 4, 'jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'pemerintahan',
                'status_kepegawaian' => 'PNS', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/syaiful-arief.webp',
                'urutan' => 7, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'pemerintahan', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 7],
                ],
            ],
            [
                'nama' => 'RISOL AMBARA, SE', 'tingkat' => 4, 'jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'pemerintahan',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => null,
                'urutan' => 8, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi); foto belum tersedia',
                'penugasan' => [
                    ['jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'pemerintahan', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 8],
                ],
            ],
            [
                'nama' => 'MULAZIMATUS SYAFAAH', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemerintahan',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/mulazimatus-syafaah.webp',
                'urutan' => 9, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemerintahan', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 9],
                ],
            ],
            [
                'nama' => 'WIWIN ARIFIANTI', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemerintahan',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/wiwin-arifianti.webp',
                'urutan' => 10, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemerintahan', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 10],
                ],
            ],
            [
                'nama' => 'NENY SRI WAHYUNI', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemerintahan',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/neny-sri-wahyuni.webp',
                'urutan' => 11, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemerintahan', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 11],
                ],
            ],
            [
                'nama' => 'MOH. ZAINI, SE', 'tingkat' => 3, 'jabatan' => 'Kasie Kesejahteraan Masyarakat', 'unit_kerja' => 'kesmas',
                'status_kepegawaian' => 'PNS', 'pangkat' => 'Penata Muda Tk. I', 'golongan' => 'III/b',
                'nip' => '19701007 201001 1 001', 'foto' => 'assets/img/upload/struktur/moh-zaini.webp',
                'urutan' => 3, 'catatan_verifikasi' => null,
                'penugasan' => [
                    ['jabatan' => 'Kasie Kesejahteraan Masyarakat', 'unit_kerja' => 'kesmas', 'tingkat' => 3, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 0, 'urutan' => 3],
                    ['jabatan' => 'Plt. Kasie Pemberdayaan Masyarakat', 'unit_kerja' => 'pemberdayaan', 'tingkat' => 3, 'is_utama' => 0, 'is_plt' => 1, 'perlu_konfirmasi' => 0, 'urutan' => 2],
                ],
            ],
            [
                'nama' => 'ANA WAHYUNI, SE', 'tingkat' => 4, 'jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'pemberdayaan',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/ana-wahyuni.webp',
                'urutan' => 12, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'pemberdayaan', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 12],
                ],
            ],
            [
                'nama' => 'SITI SYAMSIYAH', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemberdayaan',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/siti-syamsiyah.webp',
                'urutan' => 13, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemberdayaan', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 13],
                ],
            ],
            [
                'nama' => 'SRI ARYATI', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemberdayaan',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/sri-aryati.webp',
                'urutan' => 14, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemberdayaan', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 14],
                ],
            ],
            [
                'nama' => 'SRI MULYANI', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemberdayaan',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => null,
                'urutan' => 15, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi); 2 foto bertumpuk di baris 22 perlu verifikasi admin',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemberdayaan', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 15],
                ],
            ],
            [
                'nama' => 'SITI NURHASANAH', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemberdayaan',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => null,
                'urutan' => 16, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi); foto belum tersedia / perlu verifikasi admin',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'pemberdayaan', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 16],
                ],
            ],
            [
                'nama' => 'YULI IRAWANTO, SH', 'tingkat' => 4, 'jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'kesmas',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/yuli-irawanto.webp',
                'urutan' => 17, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengelola Data dan Informasi', 'unit_kerja' => 'kesmas', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 17],
                ],
            ],
            [
                'nama' => 'ADDHILAL', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'kesmas',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/addhilal.webp',
                'urutan' => 18, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'kesmas', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 18],
                ],
            ],
            [
                'nama' => 'TISMIATI', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'kesmas',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/tismiati.webp',
                'urutan' => 19, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'kesmas', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 19],
                ],
            ],
            [
                'nama' => 'ENY YULIANA', 'tingkat' => 4, 'jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'kesmas',
                'status_kepegawaian' => 'PPPK PW', 'pangkat' => null, 'golongan' => null, 'nip' => '', 'foto' => 'assets/img/upload/struktur/eny-yuliana.webp',
                'urutan' => 20, 'catatan_verifikasi' => 'Unit kerja berdasarkan urutan Sheet2 (perlu konfirmasi)',
                'penugasan' => [
                    ['jabatan' => 'Pengadministrasi Perkantoran', 'unit_kerja' => 'kesmas', 'tingkat' => 4, 'is_utama' => 1, 'is_plt' => 0, 'perlu_konfirmasi' => 1, 'urutan' => 20],
                ],
            ],
        ];

        foreach ($individu as $item) {
            $penugasanList = $item['penugasan'];
            unset($item['penugasan']);
            // Unggahan lokal tidak ikut image deployment. Foto online diisi melalui
            // penyimpanan permanen dan tidak boleh ditimpa dengan alamat lokal seed.
            if (config('services.supabase.storage_enabled') && !str_starts_with((string) ($item['foto'] ?? ''), 'https://')) {
                $item['foto'] = null;
            }

            $existing = DB::table('pejabat')->whereRaw('LOWER(nama) = ?', [mb_strtolower($item['nama'])])->first();

            if ($existing) {
                // Perbarui kolom yang masih kosong agar tidak menimpa perubahan manual admin
                $update = ['updated_at' => $kini];
                if (empty($existing->foto) && $item['foto']) $update['foto'] = $item['foto'];
                if (empty($existing->pangkat) && $item['pangkat']) $update['pangkat'] = $item['pangkat'];
                if (empty($existing->golongan) && $item['golongan']) $update['golongan'] = $item['golongan'];
                if (empty($existing->nip) && $item['nip'] !== '') $update['nip'] = $item['nip'];
                if (empty($existing->unit_kerja)) $update['unit_kerja'] = $item['unit_kerja'];
                if (empty($existing->status_kepegawaian)) $update['status_kepegawaian'] = $item['status_kepegawaian'];
                DB::table('pejabat')->where('id', $existing->id)->update($update);
                $pejabatId = (int) $existing->id;
            } else {
                $pejabatId = (int) DB::table('pejabat')->insertGetId($item + [
                    'aktif'      => 1,
                    'created_at' => $kini,
                    'updated_at' => $kini,
                ]);
            }

            foreach ($penugasanList as $p) {
                $ada = DB::table('pejabat_jabatan')
                    ->where('pejabat_id', $pejabatId)
                    ->where('jabatan', $p['jabatan'])
                    ->where('unit_kerja', $p['unit_kerja'])
                    ->exists();

                if (!$ada) {
                    DB::table('pejabat_jabatan')->insert($p + [
                        'pejabat_id' => $pejabatId,
                        'aktif'      => 1,
                        'created_at' => $kini,
                        'updated_at' => $kini,
                    ]);
                }
            }
        }
    }
}
