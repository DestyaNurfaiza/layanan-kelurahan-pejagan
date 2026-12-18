<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Alur utama: warga daftar -> lengkapi profil -> ajukan -> pegawai periksa/setujui -> selesai. */
class AlurPengajuanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function tearDown(): void
    {
        foreach (glob(storage_path('app/private/berkas/*/*/*')) ?: [] as $f) @unlink($f);
        parent::tearDown();
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('pengantar.pdf', "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n");
    }

    public function test_halaman_publik_terbuka(): void
    {
        $this->get('/')->assertOk()->assertSee('Surat yang bisa');
        $this->get('/berita')->assertOk();
        $this->get('/login')->assertOk()->assertSee('Masuk ke akun');
        $this->get('/berita.php')->assertRedirect(url('berita'));
        $this->get('/warga/detail.php?id=7')->assertRedirect(url('warga/detail?id=7'));
    }

    public function test_alur_lengkap_dari_daftar_sampai_selesai(): void
    {
        // Daftar & masuk
        $this->post('/daftar', ['nama' => 'Siti Aminah', 'nik' => '3526010101900001', 'email' => 'siti@contoh.id',
            'password' => 'Rahasia123', 'password_confirm' => 'Rahasia123', 'setuju' => '1'])->assertRedirect(url('login'));
        $this->post('/login', ['email' => 'siti@contoh.id', 'password' => 'Rahasia123', 'peran' => 'warga'])->assertRedirect(url('warga'));

        // Profil wajib lengkap sebelum mengajukan
        $usaha = (int) DB::table('layanan')->where('slug', 'usaha')->value('id');
        $this->get('/warga/ajukan?layanan=' . $usaha)->assertRedirect(url('warga/profil?lanjut=' . $usaha));
        $this->post('/warga/profil', ['lanjut' => $usaha, 'nama' => 'Siti Aminah', 'nik' => '3526010101900001', 'no_hp' => '081234567890', 'no_kk' => '3526010101909999',
            'tempat_lahir' => 'Bangkalan', 'tanggal_lahir' => '1990-01-01', 'jenis_kelamin' => 'Perempuan', 'agama' => 'Islam',
            'status_kawin' => 'Kawin', 'pekerjaan' => 'Wiraswasta', 'alamat' => 'Jl. Melati 5', 'rt' => '2', 'rw' => '3'])
            ->assertRedirect(url('warga/ajukan?layanan=' . $usaha));

        // Ajukan surat keterangan usaha
        $this->post('/warga/ajukan', ['layanan' => $usaha, 'keperluan' => 'Pengajuan KUR', 'setuju' => '1',
            'isian' => ['nama_usaha' => 'Warung Siti', 'jenis_usaha' => 'Kuliner', 'alamat_usaha' => 'Jl. Melati 5', 'lama_usaha' => '3 tahun'],
            'berkas' => [0 => $this->pdf(), 1 => UploadedFile::fake()->image('ktp.jpg'), 2 => UploadedFile::fake()->image('kk.png')],
        ])->assertRedirect();
        $p = DB::table('pengajuan')->first();
        $this->assertSame('diajukan', $p->status);
        $this->assertSame('3526010101909999', json_decode($p->data_pemohon, true)['no_kk']);
        $this->assertSame(3, DB::table('pengajuan_berkas')->where('pengajuan_id', $p->id)->count());
        $this->get('/warga/detail?id=' . $p->id)->assertOk()->assertSee($p->kode);

        // Pegawai memeriksa
        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@kelurahan.test', 'password' => 'Pegawai123!', 'peran' => 'pegawai'])->assertRedirect(url('pegawai'));
        $this->get('/pegawai/periksa?id=' . $p->id)->assertOk();
        $this->assertSame('diperiksa', DB::table('pengajuan')->value('status'));

        $this->post('/pegawai/periksa', ['id' => $p->id, 'aksi' => 'setujui', 'nomor_surat' => '503 / 1 / 433.301.6 / ' . date('Y')])->assertRedirect();
        $nomor = DB::table('pengajuan')->value('nomor_surat');
        $this->assertMatchesRegularExpression('#^503 / 1 / 433\.301\.6 / \d{4}$#', $nomor);
        $this->get('/pegawai/cetak?id=' . $p->id)->assertOk()->assertSee('SURAT KETERANGAN USAHA')->assertSee($nomor)
            ->assertSee('kelurahanpejagan@bangkalankab.go.id')->assertSee('Demikian surat keterangan ini kami buat');

        $this->post('/pegawai/periksa', ['id' => $p->id, 'aksi' => 'ttd']);
        $this->post('/pegawai/periksa', ['id' => $p->id, 'aksi' => 'diambil']);
        $this->assertSame('selesai', DB::table('pengajuan')->value('status'));
        $this->assertSame(5, DB::table('pengajuan_log')->count());
        $this->assertGreaterThan(0, DB::table('notifikasi')->where('user_id', $p->user_id)->count());
    }

    public function test_login_dengan_hash_lama_dari_versi_php_biasa(): void
    {
        // Hash bcrypt $2y$10 dari database.sql lama tetap bisa dipakai, lalu otomatis diperbarui
        $this->post('/login', ['email' => 'admin@kelurahan.test', 'password' => 'Pegawai123!', 'peran' => 'pegawai'])->assertRedirect(url('pegawai'));
        $this->assertFalse(Hash::needsRehash(DB::table('users')->where('email', 'admin@kelurahan.test')->value('password_hash')));
    }

    public function test_daftar_surat_per_seksi_masuk_ke_web(): void
    {
        $this->assertSame(26, DB::table('layanan')->count()); // 21 surat + kematian + KTP, akta, mutasi pajak, ijin praktek
        $this->assertSame(0, DB::table('layanan')->whereNull('seksi')->count());
        $this->assertSame('Surat Pernyataan Ahli Waris', DB::table('layanan')->where('slug', 'ahli-waris')->value('nama'));
        $this->get('/')->assertOk()
            ->assertSee('Seksi Pemerintahan')->assertSee('Seksi Pembangunan')->assertSee('Seksi Kesmas')->assertSee('Sekretariat')
            ->assertSee('Mutasi pajak')->assertSee('Syarat khusus ahli waris')->assertSee('Unduh formulir kosong')
            ->assertSee('Lihat selengkapnya (26 surat)')->assertSee('22 pegawai')->assertSee('Seksi Kesmas 5');
        $this->assertSame(6, substr_count($this->get('/')->getContent(), 'data-kartu-seksi='), 'beranda hanya menampilkan 6 kartu surat');
        $this->assertSame(26, substr_count($this->get('/layanan')->getContent(), 'data-kartu-seksi='));
        // Halaman semua surat
        $this->get('/layanan')->assertOk()->assertSee('Semua surat online')->assertSee('Surat Rekomendasi Ijin Keramaian')
            ->assertSee('Surat Pengantar KTP')->assertSee('Surat Pengantar Mutasi Pajak (PBB)')->assertSee('Legalisir Dokumen');
        // menjalankan ulang tidak menggandakan
        \App\Support\DataLayanan::terapkan();
        $this->assertSame(26, DB::table('layanan')->count());
        $this->assertSame('rekomendasi', DB::table('layanan')->where('slug', 'ijin-keramaian')->value('jenis'));
        $this->assertStringContainsString('jabatan_pemohon', DB::table('layanan')->where('slug', 'domisili-usaha')->value('isian'));
    }

    public function test_surat_pernyataan_ahli_waris_dengan_saksi_dan_materai(): void
    {
        $this->post('/daftar', ['nama' => 'Ahmad Waris', 'nik' => '3526010101900002', 'email' => 'ahmad@contoh.id',
            'password' => 'Rahasia123', 'password_confirm' => 'Rahasia123', 'setuju' => '1']);
        $this->post('/login', ['email' => 'ahmad@contoh.id', 'password' => 'Rahasia123', 'peran' => 'warga']);
        $this->post('/warga/profil', ['nama' => 'Ahmad Waris', 'nik' => '3526010101900002', 'no_hp' => '081234567890', 'no_kk' => '3526010101909999',
            'tempat_lahir' => 'Bangkalan', 'tanggal_lahir' => '1980-01-01', 'jenis_kelamin' => 'Laki-laki', 'agama' => 'Islam',
            'status_kawin' => 'Kawin', 'pekerjaan' => 'Wiraswasta', 'alamat' => 'Jl. Trunojoyo 7', 'rt' => '2', 'rw' => '1']);
        $layanan = DB::table('layanan')->where('slug', 'ahli-waris')->first();
        $syarat = parse_syarat($layanan->syarat);
        $berkas = [];
        foreach ($syarat as $i => $s) {
            if ($s['wajib']) $berkas[$i] = $this->pdf(); // materai (dibawa) & opsional tidak diunggah
        }
        $this->assertFalse(end($syarat)['unggah']);
        $this->post('/warga/ajukan', ['layanan' => $layanan->id, 'keperluan' => 'Balik nama sertifikat', 'setuju' => '1',
            'isian' => ['nama_pewaris' => 'H. Sulaiman', 'tanggal_meninggal' => '2025-03-01', 'letak_tanah' => 'Tanah di Jl. Trunojoyo 7 SHM 123',
                'ahli_waris' => [['nama' => 'Ahmad Waris', 'hubungan' => 'Anak kandung'], ['nama' => 'Siti Waris', 'hubungan' => 'Anak kandung']],
                'saksi_1' => 'Rahmat', 'saksi_2' => 'Junaidi'],
            'berkas' => $berkas])->assertRedirect();
        $p = DB::table('pengajuan')->first();
        $this->assertNotNull($p, 'pengajuan ahli waris tersimpan tanpa unggah materai');

        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@kelurahan.test', 'password' => 'Pegawai123!', 'peran' => 'pegawai']);
        $this->get('/pegawai/periksa?id=' . $p->id)->assertOk()->assertSee('Dibawa pemohon saat pengambilan');
        $this->post('/pegawai/periksa', ['id' => $p->id, 'aksi' => 'setujui', 'nomor_surat' => '503 / 1 / 433.301.6 / ' . date('Y')]);
        $this->get('/pegawai/cetak?id=' . $p->id)->assertOk()
            ->assertSee('SURAT PERNYATAAN AHLI WARIS')->assertSee('Yang membuat pernyataan')->assertSee('Materai')
            ->assertSee('Rahmat')->assertSee('Junaidi')->assertSee('CAMAT BANGKALAN')->assertSee('Tanda tangan');
    }

    public function test_cetak_ijin_keramaian_ditandatangani_pemohon_danramil_camat(): void
    {
        $w = DB::table('users')->insertGetId(['nama' => 'Danang', 'email' => 'danang@contoh.id', 'role' => 'warga', 'created_at' => now(), 'updated_at' => now()]);
        $l = DB::table('layanan')->where('slug', 'ijin-keramaian')->first();
        $id = DB::table('pengajuan')->insertGetId(['kode' => 'PJ-K1', 'user_id' => $w, 'layanan_id' => $l->id, 'status' => 'menunggu_ttd',
            'keperluan' => 'permohonan ijin keramaian ke Polres Bangkalan', 'data_pemohon' => json_encode(['nama' => 'Danang', 'kewarganegaraan' => 'WNI']),
            'data_isian' => json_encode(['jenis_keramaian' => 'Orkes dangdut', 'tanggal_acara' => '2026-02-14', 'waktu_acara' => '19.00 WIB - selesai', 'tempat_acara' => 'Lapangan', 'jumlah_tamu' => '300']),
            'nomor_surat' => '475 / 9 / 433.301.6 / 2026', 'tanggal_surat' => '2026-01-15', 'diajukan_at' => now(), 'updated_at' => now()]);
        $this->post('/login', ['email' => 'admin@kelurahan.test', 'password' => 'Pegawai123!', 'peran' => 'pegawai']);
        $this->get('/pegawai/cetak?id=' . $id)->assertOk()
            ->assertSee('Pemohon,')->assertSee('DANANG')->assertSee('KOMANDAN KORAMIL 0829-01/KOTA')->assertSee('CAMAT BANGKALAN')
            ->assertSee('Demikian surat rekomendasi ini kami buat')->assertSee('14 Februari 2026');
    }
}
