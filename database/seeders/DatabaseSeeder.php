<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * DATA AWAL — sama dengan bagian "DATA AWAL" di database.sql versi lama.
 *
 * Aman dijalankan berulang kali dan aman di atas database lama:
 * - akun admin hanya dibuat kalau email-nya belum ada,
 * - layanan hanya ditambahkan kalau slug-nya belum ada,
 * - struktur & berita contoh hanya diisi kalau tabelnya masih kosong.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $kini = now()->format('Y-m-d H:i:s');

        // Produksi hanya membuat admin bila sandi awal diberikan secara eksplisit.
        // Akun contoh tetap tersedia untuk pengembangan dan pengujian lokal.
        $adminPassword = config('seeding.admin_password');
        if (filled($adminPassword) || !app()->isProduction()) {
            DB::table('users')->insertOrIgnore([
            'nama' => 'Admin Kelurahan',
            'email' => config('seeding.admin_email'),
            'password_hash' => filled($adminPassword) ? Hash::make($adminPassword)
                : '$2y$10$Ep1yIJP3bRRlIshvgc9Yq.iKcL52tv4EBTPFgUIq2h8hfVeR4WbHe',
            'role' => 'admin',
            'created_at' => $kini,
            'updated_at' => $kini,
            ]);
        }

        // Lima layanan awal (versi lama)
        foreach ($this->layanan() as $l) {
            DB::table('layanan')->insertOrIgnore($l + ['created_at' => $kini, 'updated_at' => $kini]);
        }
        // Seksi, surat pernyataan ahli waris, dan 17 surat lain dari daftar 21 surat kelurahan
        \App\Support\DataLayanan::terapkan();

        // Struktur organisasi resmi Kelurahan Pejagan (22 individu, 24 penugasan jabatan)
        $this->call(StrukturOrganisasiSeeder::class);

        // Berita awal (CONTOH, ganti lewat menu Berita di dasbor pegawai)
        if (! DB::table('berita')->exists()) {
            foreach ($this->berita() as $b) {
                DB::table('berita')->insert($b + ['created_at' => $kini, 'updated_at' => $kini]);
            }
        }
    }

    private function layanan(): array
    {
        return [
            [
                'slug' => 'ahli-waris',
                'nama' => 'Surat Keterangan Ahli Waris',
                'ringkas' => 'Untuk pengurusan tanah atau harta warisan.',
                'ikon' => 'M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6',
                'kode_surat' => '593',
                'syarat' => 'Surat pengantar RT/RW
KTP pemohon
KSK (Kartu Keluarga) pemohon
KTP dan KK pewaris
Surat kematian pewaris
Surat pernyataan ahli waris bermaterai
Surat nikah pewaris (opsional)',
                'isian' => 'nama_pewaris | Nama pewaris (almarhum/almarhumah) | text | wajib
nik_pewaris | NIK pewaris | text | opsional
tanggal_meninggal | Tanggal meninggal pewaris | date | wajib
nama_ayah_pewaris | Nama ayah pewaris | text | opsional
nama_ibu_pewaris | Nama ibu pewaris | text | opsional
letak_tanah | Letak tanah / harta warisan | textarea | opsional
ahli_waris | Daftar ahli waris | ahli_waris | wajib',
                'template' => 'Berdasarkan surat pernyataan ahli waris dan keterangan yang bersangkutan, benar bahwa almarhum/almarhumah {nama_pewaris} telah meninggal dunia pada tanggal {tanggal_meninggal} dan meninggalkan ahli waris sebagai berikut:
{tabel_ahli_waris}
Surat keterangan ini dibuat untuk keperluan {keperluan}.',
                'aktif' => 1,
                'urutan' => 1,
            ],
            [
                'slug' => 'usaha',
                'nama' => 'Surat Keterangan Usaha',
                'ringkas' => 'Untuk pinjaman bank, KUR, atau izin usaha.',
                'ikon' => 'M4 7h16l-1 4H5L4 7zm1 4v8h14v-8M9 19v-4h6v4M8 7l1-3h6l1 3',
                'kode_surat' => '503',
                'syarat' => 'Surat pengantar RT/RW
KTP pemohon
KSK (Kartu Keluarga) pemohon
Foto tempat usaha (opsional)',
                'isian' => 'nama_usaha | Nama usaha | text | wajib
jenis_usaha | Jenis usaha | text | wajib
alamat_usaha | Alamat usaha | textarea | wajib
lama_usaha | Lama usaha berjalan (contoh: 3 tahun) | text | wajib',
                'template' => 'Berdasarkan keterangan yang bersangkutan dan pengamatan kami, benar bahwa nama tersebut di atas mempunyai usaha {jenis_usaha} dengan nama "{nama_usaha}" yang berlokasi di {alamat_usaha} dan telah berjalan selama {lama_usaha}.
Surat keterangan ini dibuat untuk keperluan {keperluan}.',
                'aktif' => 1,
                'urutan' => 2,
            ],
            [
                'slug' => 'domisili-usaha',
                'nama' => 'Surat Keterangan Domisili Usaha',
                'ringkas' => 'Bukti lokasi tempat usaha di wilayah kelurahan.',
                'ikon' => 'M12 21s-7-6.2-7-11a7 7 0 1114 0c0 4.8-7 11-7 11zm0-8a3 3 0 100-6 3 3 0 000 6z',
                'kode_surat' => '503',
                'syarat' => 'Surat pengantar RT/RW
KTP pemohon
KSK (Kartu Keluarga) pemohon
Bukti kepemilikan atau sewa tempat usaha (opsional)
Foto tempat usaha (opsional)',
                'isian' => 'nama_usaha | Nama usaha | text | wajib
jenis_usaha | Jenis usaha | text | wajib
alamat_usaha | Alamat tempat usaha | textarea | wajib
status_tempat | Status tempat usaha | select:Milik sendiri,Sewa,Lainnya | wajib',
                'template' => 'Berdasarkan keterangan yang bersangkutan, benar bahwa nama tersebut di atas memiliki tempat usaha {jenis_usaha} dengan nama "{nama_usaha}" yang berdomisili di {alamat_usaha}, wilayah {nama_kelurahan}, dengan status tempat {status_tempat}.
Surat keterangan ini dibuat untuk keperluan {keperluan}.',
                'aktif' => 1,
                'urutan' => 3,
            ],
            [
                'slug' => 'tidak-mampu',
                'nama' => 'Surat Keterangan Tidak Mampu',
                'ringkas' => 'Untuk keringanan biaya sekolah atau berobat.',
                'ikon' => 'M12 21C7 17 3 13.5 3 9a4.5 4.5 0 019-1 4.5 4.5 0 019 1c0 4.5-4 8-9 12z',
                'kode_surat' => '400',
                'syarat' => 'Surat pengantar RT/RW
KTP pemohon
KSK (Kartu Keluarga) pemohon',
                'isian' => 'jumlah_tanggungan | Jumlah tanggungan keluarga (orang) | number | wajib
penghasilan | Penghasilan rata-rata per bulan (contoh: Rp 1.500.000) | text | wajib',
                'template' => 'Berdasarkan keterangan Ketua RT/RW setempat, benar bahwa nama tersebut di atas adalah warga kami yang termasuk keluarga kurang mampu, dengan jumlah tanggungan {jumlah_tanggungan} orang dan penghasilan rata-rata {penghasilan} per bulan.
Surat keterangan ini dibuat untuk keperluan {keperluan}.',
                'aktif' => 1,
                'urutan' => 4,
            ],
            [
                'slug' => 'kematian',
                'nama' => 'Surat Keterangan Kematian',
                'ringkas' => 'Untuk pengurusan akta kematian dan administrasi.',
                'ikon' => 'M7 3h10v18H7zM10 8h4M12 6v6',
                'kode_surat' => '474.3',
                'syarat' => 'Surat pengantar RT/RW
KTP pelapor
KSK (Kartu Keluarga)
Surat kematian dari RS/puskesmas/dokter (opsional)
KTP almarhum/almarhumah (opsional)',
                'isian' => 'nama_almarhum | Nama almarhum/almarhumah | text | wajib
nik_almarhum | NIK almarhum/almarhumah | text | opsional
jenis_kelamin_almarhum | Jenis kelamin almarhum/almarhumah | select:Laki-laki,Perempuan | wajib
tanggal_meninggal | Tanggal meninggal | date | wajib
tempat_meninggal | Tempat meninggal | text | wajib
sebab_meninggal | Sebab meninggal | text | opsional
hubungan_pelapor | Hubungan pelapor dengan almarhum | text | wajib',
                'template' => 'Menerangkan bahwa {nama_almarhum} ({jenis_kelamin_almarhum}) telah meninggal dunia pada tanggal {tanggal_meninggal} di {tempat_meninggal}. Kematian tersebut dilaporkan oleh nama tersebut di atas selaku {hubungan_pelapor} almarhum/almarhumah.
Surat keterangan ini dibuat untuk keperluan {keperluan}.',
                'aktif' => 1,
                'urutan' => 5,
            ],
        ];
    }

    private function pejabat(): array
    {
        return [
            ['tingkat' => 1, 'jabatan' => 'Lurah', 'nama' => 'ABD. AZIS, SE', 'nip' => 'NIP. 19811211 200701 1 006', 'urutan' => 1],
            ['tingkat' => 2, 'jabatan' => 'Sekretaris Kelurahan', 'nama' => 'Nama Sekretaris', 'nip' => 'NIP. 19xxxxxxxxxxxxxx', 'urutan' => 1],
            ['tingkat' => 3, 'jabatan' => 'Kasi Pemerintahan', 'nama' => 'Nama Kasi', 'nip' => 'NIP. 19xxxxxxxxxxxxxx', 'urutan' => 1],
            ['tingkat' => 3, 'jabatan' => 'Kasi Ketenteraman & Ketertiban Umum', 'nama' => 'Nama Kasi', 'nip' => 'NIP. 19xxxxxxxxxxxxxx', 'urutan' => 2],
            ['tingkat' => 3, 'jabatan' => 'Kasi Pemberdayaan Masyarakat', 'nama' => 'Nama Kasi', 'nip' => 'NIP. 19xxxxxxxxxxxxxx', 'urutan' => 3],
            ['tingkat' => 3, 'jabatan' => 'Kasi Kesejahteraan Sosial', 'nama' => 'Nama Kasi', 'nip' => 'NIP. 19xxxxxxxxxxxxxx', 'urutan' => 4],
        ];
    }

    private function berita(): array
    {
        return [
            [
                'judul' => 'Layanan surat keterangan kini bisa diajukan online',
                'kategori' => 'Pengumuman',
                'tanggal' => '2026-10-20',
                'ringkas' => 'Warga dapat mengajukan surat keterangan dari rumah dan cukup datang ke kantor untuk mengambil surat yang sudah jadi.',
                'isi' => 'Mulai bulan ini, warga dapat mengajukan surat keterangan secara online melalui website kelurahan. Cukup daftar akun, pilih jenis surat, isi data, dan unggah berkas persyaratan.

Pegawai kelurahan akan memeriksa berkas. Jika lengkap, surat dicetak dan ditandatangani Lurah. Warga cukup datang membawa KTP asli saat status pengajuan berubah menjadi "Siap diambil".',
                'terbit' => 1,
            ],
            [
                'judul' => 'Kerja bakti bersih lingkungan bersama warga',
                'kategori' => 'Kegiatan',
                'tanggal' => '2026-10-12',
                'ringkas' => 'Perangkat kelurahan bersama warga, RT, dan RW membersihkan saluran air dan fasilitas umum menjelang musim hujan.',
                'isi' => 'Perangkat kelurahan bersama warga, ketua RT, dan ketua RW melaksanakan kerja bakti membersihkan saluran air, jalan lingkungan, dan fasilitas umum.

Kegiatan ini dilakukan untuk mencegah genangan dan banjir menjelang musim hujan. Terima kasih kepada seluruh warga yang telah berpartisipasi.',
                'terbit' => 1,
            ],
            [
                'judul' => 'Jadwal Posyandu balita dan lansia bulan November',
                'kategori' => 'Berita',
                'tanggal' => '2026-10-05',
                'ringkas' => 'Pemeriksaan kesehatan balita dan lansia dilaksanakan di setiap pos sesuai jadwal masing-masing RW.',
                'isi' => 'Posyandu balita dan lansia bulan November dilaksanakan di setiap pos sesuai jadwal masing-masing RW. Layanan meliputi penimbangan, imunisasi, pemeriksaan tekanan darah, dan konsultasi gizi.

Warga diharapkan membawa buku KIA atau kartu kesehatan. Informasi jadwal lengkap dapat ditanyakan kepada kader Posyandu atau kantor kelurahan.',
                'terbit' => 1,
            ],
        ];
    }
}
