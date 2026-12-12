<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EditBeritaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function masukAdmin(): void
    {
        $this->post('/login', [
            'email' => 'admin@kelurahan.test',
            'password' => 'Pegawai123!',
            'peran' => 'pegawai',
        ])->assertRedirect(url('pegawai'));
    }

    private function dataEdit(string $judul = 'Berita yang Telah Diperbarui'): array
    {
        return [
            'judul' => $judul,
            'kategori' => 'Berita',
            'tanggal' => '2026-12-10',
            'ringkas' => 'Ringkasan yang sudah disunting.',
            'isi' => 'Isi berita yang sudah diperbarui oleh petugas.',
            'terbit' => '1',
        ];
    }

    public function test_admin_dapat_membuka_form_dan_memperbarui_berita_tanpa_menduplikasi(): void
    {
        $this->masukAdmin();
        $id = DB::table('berita')->value('id');
        $jumlahAwal = DB::table('berita')->count();

        $this->get('/pegawai/berita')->assertOk()->assertSee('Edit Berita');
        $this->get('/pegawai/berita-form?id=' . $id)->assertOk()
            ->assertSee('Edit Berita')->assertSee('Simpan Perubahan');

        $this->post('/pegawai/berita-form', ['id' => $id] + $this->dataEdit())
            ->assertRedirect(url('pegawai/berita'));

        $this->assertSame($jumlahAwal, DB::table('berita')->count());
        $hasil = DB::table('berita')->where('id', $id)->first();
        $this->assertSame('Berita yang Telah Diperbarui', $hasil->judul);
        $this->assertSame('Isi berita yang sudah diperbarui oleh petugas.', $hasil->isi);
        $this->assertSame('2026-12-10', $hasil->tanggal);
    }

    public function test_admin_dapat_mengganti_foto_video_dan_tetap_mempertahankan_media_jika_tidak_diganti(): void
    {
        $this->masukAdmin();
        $id = DB::table('berita')->value('id');
        $simpan = fn ($data) => $this->post('/pegawai/berita-form', ['id' => $id] + $data);
        $fotoAwal = null;
        $fotoGanti = null;
        try {
            $simpan($this->dataEdit('Berita Dengan Foto Pertama') + [
                'gambar' => UploadedFile::fake()->image('pertama.jpg', 320, 240),
                'video_url' => 'https://youtu.be/abcdefghijk',
            ])->assertRedirect(url('pegawai/berita'));

            $awal = DB::table('berita')->where('id', $id)->first();
            $fotoAwal = $awal->gambar;
            $this->assertNotNull($fotoAwal);
            $this->assertFileExists(public_path($fotoAwal));

            $simpan($this->dataEdit('Berita Tanpa Mengganti Foto') + [
                'video_url' => 'https://youtu.be/abcdefghijk',
            ])->assertRedirect(url('pegawai/berita'));
            $this->assertSame($fotoAwal, DB::table('berita')->where('id', $id)->value('gambar'));

            $simpan($this->dataEdit('Berita Dengan Foto Pengganti') + [
                'gambar' => UploadedFile::fake()->image('pengganti.png', 320, 240),
                'video_url' => 'https://vimeo.com/123456789',
            ])->assertRedirect(url('pegawai/berita'));
            $baru = DB::table('berita')->where('id', $id)->first();
            $fotoGanti = $baru->gambar;
            $this->assertNotSame($fotoAwal, $fotoGanti);
            $this->assertFileExists(public_path($fotoGanti));
            $this->assertSame('https://vimeo.com/123456789', $baru->video_url);

            $simpan($this->dataEdit('Berita Setelah Hapus Video') + [
                'hapus_video' => '1',
                'video_url' => 'https://vimeo.com/123456789',
            ])->assertRedirect(url('pegawai/berita'));
            $this->assertNull(DB::table('berita')->where('id', $id)->value('video_url'));
            $this->assertSame($fotoGanti, DB::table('berita')->where('id', $id)->value('gambar'));
        } finally {
            if ($fotoAwal) @unlink(public_path($fotoAwal));
            if ($fotoGanti) @unlink(public_path($fotoGanti));
        }
    }

    public function test_pegawai_boleh_edit_tetapi_warga_tidak_boleh(): void
    {
        $id = DB::table('berita')->value('id');
        DB::table('users')->insert([
            'nama' => 'Pegawai Uji', 'email' => 'pegawai-edit@uji.test',
            'password_hash' => Hash::make('Rahasia123'), 'role' => 'pegawai',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post('/login', [
            'email' => 'pegawai-edit@uji.test', 'password' => 'Rahasia123', 'peran' => 'pegawai',
        ]);
        $this->get('/pegawai/berita-form?id=' . $id)->assertOk()->assertSee('Simpan Perubahan');
        $this->post('/pegawai/berita-form', ['id' => $id] + $this->dataEdit('Diperbarui Oleh Pegawai'))
            ->assertRedirect(url('pegawai/berita'));
        $this->assertSame('Diperbarui Oleh Pegawai', DB::table('berita')->where('id', $id)->value('judul'));

        $this->post('/logout');
        DB::table('users')->insert([
            'nama' => 'Warga Uji', 'email' => 'warga-edit@uji.test',
            'password_hash' => Hash::make('Rahasia123'), 'role' => 'warga',
            'nik' => '3526010101010012', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post('/login', ['email' => 'warga-edit@uji.test', 'password' => 'Rahasia123', 'peran' => 'warga']);
        $this->get('/pegawai/berita-form?id=' . $id)->assertRedirect();
        $this->post('/pegawai/berita-form', ['id' => $id] + $this->dataEdit('Tidak Boleh Disimpan'))
            ->assertRedirect();
        $this->assertSame('Diperbarui Oleh Pegawai', DB::table('berita')->where('id', $id)->value('judul'));
    }
}
