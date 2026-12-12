<?php

namespace Tests\Unit;

use App\Services\BerkasService;
use App\Services\NotifikasiService;
use App\Services\PengajuanService;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    public function test_pengajuan_service_kode_format(): void
    {
        $service = app(PengajuanService::class);
        $kode = $service->buatKodeBaru();

        $this->assertMatchesRegularExpression('/^PJ\d{6}-[A-F0-9]{5}$/', $kode);
    }

    public function test_pengajuan_service_isi_surat(): void
    {
        $service = app(PengajuanService::class);
        $data = [
            'keperluan'        => 'Melamar Pekerjaan',
            'template'         => "Surat ini untuk {keperluan}.\nNama: {nama}",
            'isian_layanan'    => '',
            'isian'            => [],
            'pemohon'          => [
                'nama' => 'Ahmad Fulan',
            ],
        ];

        $html = $service->isiSurat($data);
        $this->assertStringContainsString('Melamar Pekerjaan', $html);
        $this->assertStringContainsString('Ahmad Fulan', $html);
    }

    public function test_pengajuan_service_tabel_ahli_waris(): void
    {
        $service = app(PengajuanService::class);
        $baris = [
            ['nama' => 'Budi Santoso', 'hubungan' => 'Anak Kandung', 'ket' => 'Ahli waris'],
        ];

        $html = $service->tabelAhliWaris($baris, false);
        $this->assertStringContainsString('Budi Santoso', $html);
        $this->assertStringContainsString('Anak Kandung', $html);
    }

    public function test_berkas_service_folder(): void
    {
        $service = app(BerkasService::class);
        $this->assertSame(storage_path('app/private/berkas'), $service->folderBerkas());
    }
}
