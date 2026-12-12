<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use ZipArchive;

class LaporanPengajuanWordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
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

    private function buatPengajuan(array $override): int
    {
        $layananId = (int) ($override['layanan_id'] ?? DB::table('layanan')->value('id'));
        $userId = (int) $override['user_id'];
        return DB::table('pengajuan')->insertGetId(array_merge([
            'kode'             => $override['kode'] ?? ('PJ-' . uniqid()),
            'user_id'          => $userId,
            'diajukan_oleh_id' => $userId,
            'sumber_pengajuan' => 'mandiri',
            'rt_pengajuan'     => '001',
            'rw_pengajuan'     => '003',
            'layanan_id'       => $layananId,
            'status'           => 'diajukan',
            'keperluan'        => 'Keperluan uji',
            'data_pemohon'     => json_encode(['nama' => 'Warga Uji', 'nik' => '3526010101900001', 'alamat' => 'Jl. Uji', 'rt' => '001', 'rw' => '003']),
            'data_isian'       => '{}',
            'diajukan_at'      => '2026-12-08 10:00:00',
            'updated_at'       => '2026-12-08 10:00:00',
        ], $override));
    }

    public function test_export_word_laporan_dan_validasi_ooxml(): void
    {
        $warga1 = $this->buatAkun('warga', 'w1@uji.id', '001', '003', '3526010101900001');
        $rt1 = $this->buatAkun('rt', 'rt1@uji.id', '001', '003');

        $this->buatPengajuan([
            'kode'             => 'PJ-WORD-01',
            'user_id'          => $warga1,
            'diajukan_oleh_id' => $warga1,
            'sumber_pengajuan' => 'mandiri',
            'rt_pengajuan'     => '001',
            'rw_pengajuan'     => '003',
            'status'           => 'selesai',
            'keperluan'        => 'Keperluan & Pengajuan <Resmi>',
            'data_pemohon'     => json_encode(['nama' => 'Siti & Aminah', 'nik' => '3526010101900001', 'alamat' => 'Jl. Melati 1', 'rt' => '001', 'rw' => '003']),
            'diajukan_at'      => '2026-12-08 08:00:00',
            'disetujui_at'     => '2026-12-08 09:30:00',
            'tanggal_surat'    => '2026-12-08',
            'nomor_surat'      => '470 / 1 / 433.301.6 / 2026',
            'selesai_at'       => '2026-12-08 13:00:00',
        ]);

        $this->buatPengajuan([
            'kode'             => 'PJ-WORD-02',
            'user_id'          => $warga1,
            'diajukan_oleh_id' => $rt1,
            'sumber_pengajuan' => 'rt',
            'rt_pengajuan'     => '001',
            'rw_pengajuan'     => '003',
            'status'           => 'diajukan',
            'diajukan_at'      => '2026-12-08 11:00:00',
        ]);

        $this->post('/login', ['email' => 'admin@kelurahan.test', 'password' => 'Pegawai123!', 'peran' => 'pegawai']);

        // Tombol Export Word & Export Excel tampil di halaman laporan & daftar pengajuan
        $this->get('/pegawai/laporan')->assertOk()->assertSee('Export Word (.docx)')->assertSee('Export Excel (.xlsx)');
        $this->get('/pegawai/pengajuan')->assertOk()->assertSee('Export Word (.docx)');

        // Export Word rentang 2026-12-08 s.d. 2026-12-08
        $resp = $this->get('/pegawai/laporan/export-word?periode=kustom&dari_tanggal=2026-12-08&sampai_tanggal=2026-12-08');
        $resp->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            (string) $resp->headers->get('Content-Type')
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'docx_') . '.docx';
        copy($resp->getFile()->getPathname(), $tmpFile);

        // Validasi arsip DOCX (OOXML)
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmpFile) === true);
        $this->assertNotFalse($zip->locateName('[Content_Types].xml'));
        $this->assertNotFalse($zip->locateName('word/document.xml'));

        $docXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        // Pastikan konten utama, Lurah dinamis, portrait+landscape, dan karakter & ter-escape
        $this->assertStringContainsString('LAPORAN PELAYANAN ADMINISTRASI DAN PENGAJUAN SURAT', $docXml);
        $this->assertStringContainsString('LAMPIRAN DAFTAR PENGAJUAN SURAT', $docXml);
        $this->assertStringContainsString('PJ-WORD-01', $docXml);
        $this->assertStringContainsString('PJ-WORD-02', $docXml);
        $this->assertStringContainsString('Siti &amp; Aminah', $docXml);
        $this->assertStringContainsString('w:orient="landscape"', $docXml);
        // Jangan pernah menyertakan NIK lengkap
        $this->assertStringNotContainsString('3526010101900001', $docXml);

        $lurah = pejabat_lurah();
        $this->assertStringContainsString($lurah['nama'], $docXml);

        @unlink($tmpFile);
    }

    public function test_pembatasan_hak_akses_dan_kondisi_kosong_export_word(): void
    {
        $wargaId = $this->buatAkun('warga', 'w@uji.id', '001', '003', '3526010101900009');
        $rt1 = $this->buatAkun('rt', 'rt1@uji.id', '001', '003');
        $rt2 = $this->buatAkun('rt', 'rt2@uji.id', '002', '003');

        $this->buatPengajuan([
            'kode' => 'PJ-RT1-DOCX', 'user_id' => $wargaId, 'diajukan_oleh_id' => $rt1,
            'sumber_pengajuan' => 'rt', 'rt_pengajuan' => '001', 'rw_pengajuan' => '003',
        ]);
        $this->buatPengajuan([
            'kode' => 'PJ-RT2-DOCX', 'user_id' => $wargaId, 'diajukan_oleh_id' => $rt2,
            'sumber_pengajuan' => 'rt', 'rt_pengajuan' => '002', 'rw_pengajuan' => '003',
        ]);

        // Warga ditolak mengakses endpoint export Word
        $this->post('/login', ['email' => 'w@uji.id', 'password' => 'Rahasia123', 'peran' => 'warga']);
        $this->get('/pegawai/laporan/export-word')->assertRedirect(url('warga'));
        $this->get('/rtrw/laporan/export-word')->assertRedirect(url('warga'));
        $this->post('/logout');

        // RT 001 tidak dapat mengakses data RT 002 meski memanipulasi URL ?rt=002
        $this->post('/login', ['email' => 'rt1@uji.id', 'password' => 'Rahasia123', 'peran' => 'pegawai']);
        $resp = $this->get('/rtrw/laporan/export-word?rt=002');
        $resp->assertOk();

        $tmpFile = tempnam(sys_get_temp_dir(), 'docx_') . '.docx';
        copy($resp->getFile()->getPathname(), $tmpFile);
        $zip = new ZipArchive();
        $zip->open($tmpFile);
        $docXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertStringContainsString('PJ-RT1-DOCX', $docXml);
        $this->assertStringNotContainsString('PJ-RT2-DOCX', $docXml);
        @unlink($tmpFile);

        // Kondisi kosong -> redirect dengan pesan error
        $this->get('/rtrw/laporan/export-word?periode=kustom&dari_tanggal=2020-01-01&sampai_tanggal=2020-01-02')
            ->assertRedirect(url('rtrw/laporan'));
    }
}
