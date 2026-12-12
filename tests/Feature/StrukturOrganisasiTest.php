<?php

namespace Tests\Feature;

use Database\Seeders\StrukturOrganisasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StrukturOrganisasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_seeder_mengimpor_22_individu_24_penugasan_dan_idempoten(): void
    {
        $this->assertSame(22, DB::table('pejabat')->count());
        $this->assertSame(24, DB::table('pejabat_jabatan')->count());
        $this->assertSame(7, DB::table('pejabat')->where('status_kepegawaian', 'PNS')->count());
        $this->assertSame(15, DB::table('pejabat')->where('status_kepegawaian', 'PPPK PW')->count());

        // Pastikan tidak ada duplikasi saat seeder dijalankan ulang
        $this->seed(StrukturOrganisasiSeeder::class);
        $this->assertSame(22, DB::table('pejabat')->count());
        $this->assertSame(24, DB::table('pejabat_jabatan')->count());

        // Cek 15 foto terverifikasi & 7 tanpa foto
        $berfoto = DB::table('pejabat')->whereNotNull('foto')->count();
        $this->assertSame(15, $berfoto);

        $lurah = pejabat_lurah();
        $this->assertSame('ABD. AZIS, SE', $lurah['nama']);
        $this->assertSame('19811211 200701 1 006', $lurah['nip']);

        // Pastikan data pejabat tidak membuat akun di tabel users
        $this->assertSame(1, DB::table('users')->count()); // hanya admin awal dari DatabaseSeeder
    }

    public function test_halaman_publik_beranda_dan_struktur_menampilkan_hierarki_lengkap(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('ABD. AZIS, SE')
            ->assertSee('TRIANA INDAH LESTARI, SE. MM')
            ->assertDontSee('Kelompok / Jabatan Fungsional')
            ->assertSee('Plt. Kasie Pemerintahan')
            ->assertSee('Plt. Kasie Pemberdayaan Masyarakat')
            ->assertSee('Kasie Kesejahteraan Masyarakat')
            ->assertSee('Lihat Seluruh Perangkat Kelurahan (22 Pegawai)');

        $this->get('/struktur')
            ->assertOk()
            ->assertDontSee('Kelompok / Jabatan Fungsional')
            ->assertDontSee('22 Pegawai Unik')
            ->assertDontSee('24 Penugasan Jabatan')
            ->assertDontSee('Jabatan Rangkap / Plt.')
            ->assertSee('VINA MEI LESTARI, SM')
            ->assertSee('ENY YULIANA')
            ->assertSee('Jabatan Rangkap:');
    }

    public function test_admin_kelola_struktur_tambah_ubah_foto_dan_jabatan_rangkap(): void
    {
        $this->post('/login', [
            'email'    => 'admin@kelurahan.test',
            'password' => 'Pegawai123!',
            'peran'    => 'pegawai',
        ])->assertRedirect(url('pegawai'));

        $this->get('/pegawai/struktur?unit=sekretariat&status=PNS')
            ->assertOk()
            ->assertSee('TRIANA INDAH LESTARI, SE. MM')
            ->assertDontSee('ENY YULIANA');

        // Tambah pegawai baru dengan foto
        $this->post('/pegawai/struktur', [
            'nama'               => 'Pegawai Baru Uji',
            'status_kepegawaian' => 'PPPK PW',
            'tingkat'            => 4,
            'unit_kerja'         => 'kesmas',
            'jabatan'            => 'Staf Pelayanan',
            'urutan'             => 25,
            'aktif'              => '1',
            'foto'               => UploadedFile::fake()->image('baru.jpg', 200, 200),
        ])->assertRedirect(url('pegawai/struktur'));

        $baru = DB::table('pejabat')->where('nama', 'Pegawai Baru Uji')->first();
        $this->assertNotNull($baru);
        $this->assertNotNull($baru->foto);
        $this->assertFileExists(public_path($baru->foto));

        // Tambah jabatan rangkap
        $this->post('/pegawai/struktur', [
            'id'              => $baru->id,
            'aksi'            => 'tambah_jabatan',
            'jabatan_rangkap' => 'Plt. Operator Data',
            'unit_rangkap'    => 'sekretariat',
            'tingkat_rangkap' => 4,
            'is_plt_rangkap'  => '1',
        ])->assertRedirect(url('pegawai/struktur?id=' . $baru->id . '#jabatan-tambahan'));

        $this->assertSame(2, DB::table('pejabat_jabatan')->where('pejabat_id', $baru->id)->count());

        // Edit jabatan tambahan tanpa mengubah identitas utama.
        $rangkap = DB::table('pejabat_jabatan')->where('pejabat_id', $baru->id)->where('is_utama', 0)->first();
        $this->post('/pegawai/struktur', [
            'id' => $baru->id, 'aksi' => 'ubah_jabatan', 'jabatan_id' => $rangkap->id,
            'jabatan_rangkap' => 'Koordinator Layanan', 'unit_rangkap' => 'pemerintahan',
            'tingkat_rangkap' => 3, 'urutan_rangkap' => 5,
        ])->assertRedirect(url('pegawai/struktur?id=' . $baru->id . '#jabatan-tambahan'));
        $this->assertSame('Koordinator Layanan', DB::table('pejabat_jabatan')->where('id', $rangkap->id)->value('jabatan'));
        $this->assertSame(2, DB::table('pejabat_jabatan')->where('pejabat_id', $baru->id)->count());

        // Nonaktifkan penugasan tanpa menghilangkan histori; lalu aktifkan kembali.
        $this->post('/pegawai/struktur', [
            'id' => $baru->id, 'aksi' => 'hapus_jabatan', 'jabatan_id' => $rangkap->id,
        ])->assertRedirect(url('pegawai/struktur?id=' . $baru->id . '#jabatan-tambahan'));
        $this->assertSame(0, (int) DB::table('pejabat_jabatan')->where('id', $rangkap->id)->value('aktif'));
        $this->post('/pegawai/struktur', [
            'id' => $baru->id, 'aksi' => 'aktifkan_jabatan', 'jabatan_id' => $rangkap->id,
        ])->assertRedirect(url('pegawai/struktur?id=' . $baru->id . '#jabatan-tambahan'));
        $this->assertSame(1, (int) DB::table('pejabat_jabatan')->where('id', $rangkap->id)->value('aktif'));


        // Edit pegawai lewat ?id=... termasuk ganti foto, NIP, pangkat, dan unit kerja
        $fotoLama = $baru->foto;
        $this->get('/pegawai/struktur?id=' . $baru->id)
            ->assertOk()
            ->assertSee('Pegawai Baru Uji')
            ->assertSee('Simpan Perubahan');

        $this->post('/pegawai/struktur', [
            'id'                 => $baru->id,
            'nama'               => 'Pegawai Diedit Uji',
            'status_kepegawaian' => 'PNS',
            'tingkat'            => 4,
            'unit_kerja'         => 'pemerintahan',
            'jabatan'            => 'Analis Layanan',
            'nip'                => '19900101 202001 1 001',
            'pangkat'            => 'Penata Muda',
            'golongan'           => 'III/a',
            'urutan'             => 25,
            'aktif'              => '1',
            'foto'               => UploadedFile::fake()->image('pengganti.png', 200, 200),
        ])->assertRedirect(url('pegawai/struktur?id=' . $baru->id));

        $terubah = DB::table('pejabat')->where('id', $baru->id)->first();
        $this->assertSame('Pegawai Diedit Uji', $terubah->nama);
        $this->assertSame('19900101 202001 1 001', $terubah->nip);
        $this->assertSame('pemerintahan', $terubah->unit_kerja);
        $this->assertNotSame($fotoLama, $terubah->foto);
        $this->assertFileExists(public_path($terubah->foto));

        // Upload file tidak valid harus ditolak dan foto lama tetap utuh
        $fotoSebelumGagal = $terubah->foto;
        $this->post('/pegawai/struktur', [
            'id'                 => $baru->id,
            'nama'               => 'Pegawai Diedit Uji',
            'status_kepegawaian' => 'PNS',
            'tingkat'            => 4,
            'unit_kerja'         => 'pemerintahan',
            'jabatan'            => 'Analis Layanan',
            'foto'               => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1; ?>'),
        ])->assertRedirect(url('pegawai/struktur?id=' . $baru->id));
        $this->assertSame($fotoSebelumGagal, DB::table('pejabat')->where('id', $baru->id)->value('foto'));

        // Pastikan foto baru muncul di halaman publik /struktur
        $this->get('/struktur')->assertOk()->assertSee('Pegawai Diedit Uji')->assertSee($terubah->foto);

        // Hapus pegawai uji agar bersih
        $this->post('/pegawai/struktur', ['id' => $baru->id, 'aksi' => 'hapus'])
            ->assertRedirect(url('pegawai/struktur'));
        $this->assertSame(0, (int) DB::table('pejabat')->where('id', $baru->id)->value('aktif'));
    }
}
