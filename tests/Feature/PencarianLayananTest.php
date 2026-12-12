<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PencarianLayananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_search_admin_tetap_di_jenis_layanan_dan_bisa_mencari_ijin_keramaian(): void
    {
        $this->post('/login', [
            'email' => 'admin@kelurahan.test',
            'password' => 'Pegawai123!',
            'peran' => 'pegawai',
        ])->assertRedirect(url('pegawai'));

        $this->get('/pegawai/layanan')
            ->assertOk()
            ->assertSee('action="' . url('pegawai/layanan') . '"', false)
            ->assertSee('Cari jenis surat atau layanan');

        $this->get('/pegawai/layanan?cari=ijin')
            ->assertOk()
            ->assertSee('Surat Rekomendasi Ijin Keramaian')
            ->assertSee('layanan ditemukan untuk');

        $this->get('/pegawai/layanan?cari=izin')
            ->assertOk()
            ->assertSee('Surat Rekomendasi Ijin Keramaian');
    }

    public function test_search_layanan_tanpa_hasil_menampilkan_pesan(): void
    {
        $this->post('/login', [
            'email' => 'admin@kelurahan.test',
            'password' => 'Pegawai123!',
            'peran' => 'pegawai',
        ]);

        $this->get('/pegawai/layanan?cari=tidakada-layanan-987654321')
            ->assertOk()
            ->assertSee('Tidak ada jenis layanan yang cocok');
    }

    public function test_halaman_publik_memiliki_pencarian_layanan_sendiri(): void
    {
        $this->get('/layanan')
            ->assertOk()
            ->assertSee('id="cari-jenis-layanan"', false)
            ->assertSee('Surat Rekomendasi Ijin Keramaian');
    }
}
