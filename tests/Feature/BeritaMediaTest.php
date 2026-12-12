<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BeritaMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_berita_tanpa_foto_tidak_memunculkan_gambar_rusak(): void
    {
        $id = DB::table('berita')->value('id');
        DB::table('berita')->where('id', $id)->update(['gambar' => 'assets/img/upload/berita/tidak-ada.jpg']);
        $this->get('/berita?id=' . $id)->assertOk()->assertDontSee('tidak-ada.jpg');
        $this->get('/')->assertOk()->assertDontSee('tidak-ada.jpg');
    }

    public function test_admin_bisa_mengunggah_foto_dan_menyimpan_tautan_video(): void
    {
        $this->post('/login', [
            'email' => 'admin@kelurahan.test', 'password' => 'Pegawai123!', 'peran' => 'pegawai',
        ]);
        $this->post('/pegawai/berita-form', [
            'judul' => 'Kegiatan Warga Pejagan', 'kategori' => 'Kegiatan',
            'tanggal' => '2026-12-09', 'isi' => 'Dokumentasi kegiatan warga di kelurahan.',
            'terbit' => '1', 'video_url' => 'https://youtu.be/abcdefghijk',
            'gambar' => UploadedFile::fake()->image('foto.jpg', 500, 300),
        ])->assertRedirect(url('pegawai/berita'));
        $b = DB::table('berita')->where('judul', 'Kegiatan Warga Pejagan')->first();
        $this->assertNotNull($b);
        $this->assertNotNull($b->gambar);
        $this->assertFileExists(public_path($b->gambar));
        $this->assertSame('https://youtu.be/abcdefghijk', $b->video_url);
        $this->get('/berita?id=' . $b->id)->assertOk()
            ->assertSee('https://www.youtube-nocookie.com/embed/abcdefghijk');
        @unlink(public_path($b->gambar));
    }

    public function test_thumbnail_youtube_muncul_di_kartu_tanpa_foto(): void
    {
        $id = DB::table('berita')->value('id');
        DB::table('berita')->where('id', $id)->update([
            'gambar' => null,
            'video_url' => 'https://youtu.be/abcdefghijk',
            'video_file' => null,
            'terbit' => 1,
        ]);
        $this->get('/berita')->assertOk()
            ->assertSee('https://i.ytimg.com/vi/abcdefghijk/hqdefault.jpg')
            ->assertSee('▶ Video');
        $this->get('/')->assertOk()
            ->assertSee('https://i.ytimg.com/vi/abcdefghijk/hqdefault.jpg');
    }

    public function test_thumbnail_mp4_muncul_di_kartu_tanpa_foto(): void
    {
        $id = DB::table('berita')->value('id');
        $path = 'assets/video/berita/' . str_repeat('a', 32) . '.mp4';
        $full = public_path($path);
        if (!is_dir(dirname($full))) mkdir(dirname($full), 0775, true);
        file_put_contents($full, 'video-fixture');
        try {
            DB::table('berita')->where('id', $id)->update([
                'gambar' => null, 'video_url' => null, 'video_file' => $path, 'terbit' => 1,
            ]);
            $this->get('/berita')->assertOk()->assertSee($path . '#t=0.1');
            $this->get('/')->assertOk()->assertSee($path . '#t=0.1');
        } finally {
            @unlink($full);
        }
    }

    public function test_video_dari_domain_tidak_tepercaya_ditolak(): void
    {
        $this->assertNull(embed_video_berita('https://youtube.com.attacker.test/watch?v=abcdefghijk'));
        $this->assertNull(embed_video_berita('javascript:alert(1)'));
        $this->assertNotNull(embed_video_berita('https://www.youtube.com/watch?v=abcdefghijk'));
        $this->assertNotNull(embed_video_berita('https://vimeo.com/123456789'));
    }
}
