<?php

namespace Tests\Feature;

use App\Models\Draft;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RtRwTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function tearDown(): void
    {
        foreach (glob(storage_path('app/private/berkas/*/*/*')) ?: [] as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'pengantar.pdf',
            "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n"
        );
    }

    private function buatAkun(string $role, string $email, ?string $rt = null, ?string $rw = null, ?string $nik = null): int
    {
        return DB::table('users')->insertGetId([
            'nama'          => ucfirst($role) . ' ' . ($rt ?? $rw ?? 'Uji'),
            'email'         => $email,
            'password_hash' => Hash::make('Rahasia123'),
            'role'          => $role,
            'nik'           => $nik,
            'rt'            => $rt,
            'rw'            => $rw,
            'is_active'     => 1,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
    }

    public function test_admin_kelola_akun_rt_rw_dan_login_redirect(): void
    {
        // Login admin
        $this->post('/login', [
            'email' => 'admin@kelurahan.test',
            'password' => 'Pegawai123!',
            'peran' => 'pegawai',
        ])->assertRedirect(url('pegawai'));

        // Admin membuat akun Ketua RT 001 / RW 003
        $this->post('/pegawai/akun', [
            'aksi'     => 'tambah',
            'tab'      => 'rtrw',
            'role'     => 'rt',
            'nama'     => 'Budi Santoso',
            'nik'      => '3526010101800001',
            'email'    => 'rt01@pejagan.test',
            'no_hp'    => '081234567891',
            'rt'       => '1',
            'rw'       => '3',
            'password' => 'Rahasia123',
        ])->assertRedirect(url('pegawai/akun?tab=rtrw'));

        $rtUser = DB::table('users')->where('email', 'rt01@pejagan.test')->first();
        $this->assertNotNull($rtUser);
        $this->assertSame('rt', $rtUser->role);
        $this->assertSame('001', $rtUser->rt);
        $this->assertSame('003', $rtUser->rw);

        // Admin membuat akun Ketua RW 003
        $this->post('/pegawai/akun', [
            'aksi'     => 'tambah',
            'tab'      => 'rtrw',
            'role'     => 'rw',
            'nama'     => 'Hendra Wijaya',
            'email'    => 'rw03@pejagan.test',
            'rw'       => '3',
            'password' => 'Rahasia123',
        ])->assertRedirect(url('pegawai/akun?tab=rtrw'));

        $rwUser = DB::table('users')->where('email', 'rw03@pejagan.test')->first();
        $this->assertSame('rw', $rwUser->role);
        $this->assertNull($rwUser->rt);
        $this->assertSame('003', $rwUser->rw);

        $this->post('/logout');

        // Login Ketua RT lewat tab pegawai -> redirect ke /rtrw
        $this->post('/login', [
            'email' => 'rt01@pejagan.test',
            'password' => 'Rahasia123',
            'peran' => 'pegawai',
        ])->assertRedirect(url('rtrw'));

        // RT tidak boleh masuk ke halaman pegawai atau warga
        $this->get('/pegawai')->assertRedirect(url('rtrw'));
        $this->get('/warga')->assertRedirect(url('rtrw'));
        $this->get('/rtrw')->assertOk()->assertSee('Budi Santoso');

        // RT tidak bisa mengubah wilayah penugasan sendiri
        $this->post('/rtrw/profil', [
            'nama' => 'Budi Santoso',
            'no_hp' => '081234567891',
            'rt' => '009',
            'rw' => '009',
            'role' => 'admin',
        ])->assertRedirect(url('rtrw/profil'));
        $rtReload = DB::table('users')->where('id', $rtUser->id)->first();
        $this->assertSame('001', $rtReload->rt);
        $this->assertSame('003', $rtReload->rw);
        $this->assertSame('rt', $rtReload->role);
    }

    public function test_pendataan_warga_dan_isolasi_wilayah_rt_rw(): void
    {
        $this->buatAkun('rt', 'rt1@uji.id', '001', '003');
        $this->buatAkun('rt', 'rt2@uji.id', '002', '003');
        $this->buatAkun('rw', 'rw3@uji.id', null, '003');
        $this->buatAkun('rw', 'rw4@uji.id', null, '004');

        // RT 001/003 tambah warga tanpa email & tanpa password
        $this->post('/login', ['email' => 'rt1@uji.id', 'password' => 'Rahasia123', 'peran' => 'pegawai']);
        $this->post('/rtrw/warga/form', [
            'nama'          => 'Ahmad Tanpa Email',
            'nik'           => '3526010101750001',
            'no_kk'         => '3526010101759999',
            'tempat_lahir'  => 'Bangkalan',
            'tanggal_lahir' => '1975-05-10',
            'jenis_kelamin' => 'Laki-laki',
            'agama'         => 'Islam',
            'status_kawin'  => 'Kawin',
            'pekerjaan'     => 'Petani/Pekebun',
            'alamat'        => 'Jl. Pemuda No. 12',
            'rt'            => '009', // manipulasi RT harus diabaikan & dipaksa ke 001
            'rw'            => '009', // manipulasi RW harus diabaikan & dipaksa ke 003
        ])->assertRedirect();

        $warga1 = DB::table('users')->where('nik', '3526010101750001')->first();
        $this->assertNotNull($warga1);
        $this->assertNull($warga1->email);
        $this->assertNull($warga1->password_hash);
        $this->assertSame('001', $warga1->rt);
        $this->assertSame('003', $warga1->rw);

        // Validasi NIK duplikat
        $this->post('/rtrw/warga/form', [
            'nama'          => 'Ahmad Duplikat',
            'nik'           => '3526010101750001',
            'no_kk'         => '3526010101759999',
            'tempat_lahir'  => 'Bangkalan',
            'tanggal_lahir' => '1975-05-10',
            'jenis_kelamin' => 'Laki-laki',
            'agama'         => 'Islam',
            'status_kawin'  => 'Kawin',
            'pekerjaan'     => 'Wiraswasta',
            'alamat'        => 'Jl. Pemuda No. 13',
        ])->assertRedirect(url('rtrw/warga/form'));
        $this->assertSame(1, DB::table('users')->where('nik', '3526010101750001')->count());
        $this->post('/logout');

        // RT 002/003 tidak dapat melihat atau mengubah warga RT 001/003
        $this->post('/login', ['email' => 'rt2@uji.id', 'password' => 'Rahasia123', 'peran' => 'pegawai']);
        $this->get('/rtrw/warga')->assertOk()->assertDontSee('Ahmad Tanpa Email');
        $this->get('/rtrw/warga/detail?id=' . $warga1->id)->assertRedirect(url('rtrw/warga'));
        $this->get('/rtrw/warga/form?id=' . $warga1->id)->assertRedirect(url('rtrw/warga'));
        $this->get('/rtrw/ajukan?warga=' . $warga1->id)->assertRedirect(url('rtrw/ajukan'));
        $this->post('/logout');

        // RW 003 dapat melihat warga RT 001/003
        $this->post('/login', ['email' => 'rw3@uji.id', 'password' => 'Rahasia123', 'peran' => 'pegawai']);
        $this->get('/rtrw/warga')->assertOk()->assertSee('Ahmad Tanpa Email');
        $this->get('/rtrw/warga/detail?id=' . $warga1->id)->assertOk()->assertSee('3526010101750001');
        $this->post('/logout');

        // RW 004 tidak dapat melihat warga RW 003
        $this->post('/login', ['email' => 'rw4@uji.id', 'password' => 'Rahasia123', 'peran' => 'pegawai']);
        $this->get('/rtrw/warga')->assertOk()->assertDontSee('Ahmad Tanpa Email');
        $this->get('/rtrw/warga/detail?id=' . $warga1->id)->assertRedirect(url('rtrw/warga'));
    }

    public function test_pengajuan_atas_nama_warga_draft_perbaikan_cetak_dan_aktivasi(): void
    {
        $rtId = $this->buatAkun('rt', 'rt01@uji.id', '001', '003');
        $rtLainId = $this->buatAkun('rt', 'rt02@uji.id', '002', '003');
        $wargaId = DB::table('users')->insertGetId([
            'nama'                => 'Siti Warga',
            'nik'                 => '3526010101850005',
            'no_kk'               => '3526010101859999',
            'tempat_lahir'        => 'Bangkalan',
            'tanggal_lahir'       => '1985-03-15',
            'jenis_kelamin'       => 'Perempuan',
            'agama'               => 'Islam',
            'status_kawin'        => 'Kawin',
            'pekerjaan'           => 'Pedagang',
            'kewarganegaraan'     => 'WNI',
            'alamat'              => 'Jl. Kenanga No. 8',
            'rt'                  => '001',
            'rw'                  => '003',
            'role'                => 'warga',
            'is_active'           => 1,
            'didaftarkan_oleh_id' => $rtId,
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        $usaha = (int) DB::table('layanan')->where('slug', 'usaha')->value('id');
        $syaratUsaha = parse_syarat((string) DB::table('layanan')->where('id', $usaha)->value('syarat'));
        $syarat0 = $syaratUsaha[0]['label'];

        $this->post('/login', ['email' => 'rt01@uji.id', 'password' => 'Rahasia123', 'peran' => 'pegawai']);

        // 1. Uji autosave draft teks + upload berkas ke draft
        $this->postJson('/draft/save', [
            'layanan_id' => $usaha,
            'pemohon_id' => $wargaId,
            'keperluan'  => 'Pengajuan KUR Bank BRI',
            'isian'      => ['nama_usaha' => 'Toko Siti', 'jenis_usaha' => 'Sembako'],
        ])->assertOk()->assertJson(['success' => true]);

        $up = $this->post('/draft/upload/' . rawurlencode($syarat0), [
            'layanan_id' => $usaha,
            'pemohon_id' => $wargaId,
            'file'       => $this->pdf(),
        ])->assertOk()->assertJson(['success' => true]);
        $draftId = $up->json('draft_id');

        // Simpan teks lagi tidak boleh menghapus metadata file draft
        $this->postJson('/draft/save', [
            'layanan_id' => $usaha,
            'pemohon_id' => $wargaId,
            'keperluan'  => 'Pengajuan KUR Bank BRI Terbaru',
            'isian'      => ['nama_usaha' => 'Toko Siti Jaya', 'jenis_usaha' => 'Sembako', 'alamat_usaha' => 'Jl. Kenanga 8', 'lama_usaha' => '2 tahun'],
        ])->assertOk();

        $draft = Draft::find($draftId);
        $this->assertNotNull($draft);
        $this->assertArrayHasKey($syarat0, $draft->files);
        $this->assertSame('Pengajuan KUR Bank BRI Terbaru', $draft->data['keperluan']);

        // Refresh form -> data & file draft tampil kembali
        $this->get('/rtrw/ajukan?warga=' . $wargaId . '&layanan=' . $usaha)
            ->assertOk()
            ->assertSee('Pengajuan KUR Bank BRI Terbaru')
            ->assertSee('Toko Siti Jaya')
            ->assertSee('pengantar.pdf');

        // Preview file draft
        $this->get('/draft/preview?draft_id=' . $draftId . '&syarat=' . urlencode($syarat0))->assertOk();

        // 2. Kirim pengajuan akhir menggunakan file dari draft (berkas[0] tidak diupload ulang) + berkas[1], berkas[2]
        $this->post('/rtrw/ajukan', [
            'warga'     => $wargaId,
            'layanan'   => $usaha,
            'keperluan' => 'Pengajuan KUR Bank BRI Terbaru',
            'isian'     => ['nama_usaha' => 'Toko Siti Jaya', 'jenis_usaha' => 'Sembako', 'alamat_usaha' => 'Jl. Kenanga 8', 'lama_usaha' => '2 tahun'],
            'berkas'    => [1 => UploadedFile::fake()->image('ktp.jpg'), 2 => UploadedFile::fake()->image('kk.png')],
            'setuju'    => '1',
        ])->assertRedirect();

        $p = DB::table('pengajuan')->first();
        $this->assertNotNull($p);
        $this->assertSame($wargaId, (int) $p->user_id);
        $this->assertSame($rtId, (int) $p->diajukan_oleh_id);
        $this->assertSame('rt', $p->sumber_pengajuan);
        $this->assertSame('3526010101859999', json_decode($p->data_pemohon, true)['no_kk']);
        $this->assertSame('001', $p->rt_pengajuan);
        $this->assertSame('003', $p->rw_pengajuan);
        $this->assertSame(3, DB::table('pengajuan_berkas')->where('pengajuan_id', $p->id)->count());
        $this->assertDatabaseMissing('drafts', ['id' => $draftId]);

        $berkasId = (int) DB::table('pengajuan_berkas')->where('pengajuan_id', $p->id)->value('id');
        // RT pengaju boleh membuka berkas
        $this->get('/berkas?id=' . $berkasId)->assertOk();
        $this->post('/logout');

        // RT lain tidak boleh membuka detail atau berkas pengajuan
        $this->post('/login', ['email' => 'rt02@uji.id', 'password' => 'Rahasia123', 'peran' => 'pegawai']);
        $this->get('/rtrw/detail?id=' . $p->id)->assertRedirect(url('rtrw/pengajuan'));
        $this->get('/berkas?id=' . $berkasId)->assertNotFound();
        $this->post('/logout');

        // 3. Pegawai melihat sumber pengajuan, memeriksa, dan meminta perbaikan
        $this->post('/login', ['email' => 'admin@kelurahan.test', 'password' => 'Pegawai123!', 'peran' => 'pegawai']);
        $this->get('/pegawai/pengajuan?status=tindakan&sumber=rt&rt=001&rw=003')
            ->assertOk()
            ->assertSee('Siti Warga')
            ->assertSee('Melalui RT');
        $this->get('/pegawai/periksa?id=' . $p->id)->assertOk()->assertSee('Melalui RT');
        $this->post('/pegawai/periksa', [
            'id'      => $p->id,
            'aksi'    => 'perbaikan',
            'catatan' => 'Lama usaha mohon diperjelas.',
        ])->assertRedirect();

        // RT pengaju menerima notifikasi perbaikan
        $this->assertGreaterThan(0, DB::table('notifikasi')->where('user_id', $rtId)->count());
        $this->post('/logout');

        // 4. RT memperbaiki pengajuan dan mengirim ulang
        $this->post('/login', ['email' => 'rt01@uji.id', 'password' => 'Rahasia123', 'peran' => 'pegawai']);
        $this->get('/rtrw/ajukan?edit=' . $p->id)->assertOk()->assertSee('Lama usaha mohon diperjelas.');
        $this->post('/rtrw/ajukan', [
            'edit'      => $p->id,
            'keperluan' => 'Pengajuan KUR Bank BRI Terbaru',
            'isian'     => ['nama_usaha' => 'Toko Siti Jaya', 'jenis_usaha' => 'Sembako', 'alamat_usaha' => 'Jl. Kenanga 8', 'lama_usaha' => '3 tahun'],
            'setuju'    => '1',
        ])->assertRedirect(url('rtrw/detail?id=' . $p->id));
        $this->assertSame('diajukan', DB::table('pengajuan')->where('id', $p->id)->value('status'));
        $this->post('/logout');

        // 5. Pegawai menyetujui & mencetak surat -> identitas tetap Siti Warga
        $this->post('/login', ['email' => 'admin@kelurahan.test', 'password' => 'Pegawai123!', 'peran' => 'pegawai']);
        $this->get('/pegawai/periksa?id=' . $p->id)->assertOk();
        $this->post('/pegawai/periksa', ['id' => $p->id, 'aksi' => 'setujui', 'nomor_surat' => '503 / 1 / 433.301.6 / ' . date('Y')])->assertRedirect();
        $this->get('/pegawai/cetak?id=' . $p->id)
            ->assertOk()
            ->assertSee('SITI WARGA')
            ->assertSee('3526010101850005')
            ->assertDontSee('Rt 001');

        // Admin mengaktifkan akun warga tanpa email menjadi akun mandiri tanpa kehilangan riwayat
        $this->post('/pegawai/akun', [
            'aksi'  => 'aktivasi_warga',
            'tab'   => 'warga',
            'id'    => $wargaId,
            'email' => 'siti.warga@contoh.id',
        ])->assertRedirect(url('pegawai/akun?tab=warga'));

        $wargaAktif = DB::table('users')->where('id', $wargaId)->first();
        $this->assertSame('siti.warga@contoh.id', $wargaAktif->email);
        $this->assertNotNull($wargaAktif->password_hash);
        $this->assertSame(1, DB::table('pengajuan')->where('user_id', $wargaId)->count());
    }
}
