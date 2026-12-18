<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanPengajuanTest extends TestCase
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
        $kode = $override['kode'] ?? ('PJ-' . uniqid());
        return DB::table('pengajuan')->insertGetId(array_merge([
            'kode'             => $kode,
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
            'diajukan_at'      => '2026-12-05 10:00:00',
            'updated_at'       => '2026-12-05 10:00:00',
        ], $override));
    }

    public function test_kelengkapan_tanggal_otomatis_saat_persetujuan_ttd_selesai_dan_tolak(): void
    {
        $wargaId = $this->buatAkun('warga', 'w@uji.id', '001', '003', '3526010101900011');
        $id1 = $this->buatPengajuan(['user_id' => $wargaId, 'kode' => 'PJ-TGL-1']);
        $id2 = $this->buatPengajuan(['user_id' => $wargaId, 'kode' => 'PJ-TGL-2']);

        $this->post('/login', ['email' => 'admin@kelurahan.test', 'password' => 'Pegawai123!', 'peran' => 'pegawai']);

        // Buka periksa (diajukan -> diperiksa)
        $this->get('/pegawai/periksa?id=' . $id1)->assertOk();
        $this->assertNull(DB::table('pengajuan')->where('id', $id1)->value('disetujui_at'));

        // Setujui -> disetujui_at tercatat, ditandatangani_at masih NULL
        $this->post('/pegawai/periksa', ['id' => $id1, 'aksi' => 'setujui', 'nomor_surat' => '503 / 1 / 433.301.6 / ' . date('Y')])->assertRedirect();
        $p1 = DB::table('pengajuan')->where('id', $id1)->first();
        $this->assertNotNull($p1->disetujui_at);
        $this->assertNotNull($p1->tanggal_surat);
        $this->assertNull($p1->ditandatangani_at);

        // Tandai sudah TTD -> ditandatangani_at & siap_diambil_at tercatat
        $this->post('/pegawai/periksa', ['id' => $id1, 'aksi' => 'ttd'])->assertRedirect();
        $p1 = DB::table('pengajuan')->where('id', $id1)->first();
        $this->assertNotNull($p1->ditandatangani_at);
        $this->assertNotNull($p1->siap_diambil_at);

        // Selesai -> selesai_at tercatat
        $this->post('/pegawai/periksa', ['id' => $id1, 'aksi' => 'diambil'])->assertRedirect();
        $this->assertNotNull(DB::table('pengajuan')->where('id', $id1)->value('selesai_at'));

        // Tolak -> ditolak_at tercatat
        $this->get('/pegawai/periksa?id=' . $id2)->assertOk();
        $this->post('/pegawai/periksa', ['id' => $id2, 'aksi' => 'tolak', 'catatan' => 'Data tidak sesuai KTP.'])->assertRedirect();
        $this->assertNotNull(DB::table('pengajuan')->where('id', $id2)->value('ditolak_at'));
    }

    public function test_filter_tanggal_laporan_dan_export_excel_tiga_sheet(): void
    {
        $warga1 = $this->buatAkun('warga', 'w1@uji.id', '001', '003', '3526010101900001');
        $warga2 = $this->buatAkun('warga', 'w2@uji.id', '002', '003', '3526010101900002');
        $rt1 = $this->buatAkun('rt', 'rt1@uji.id', '001', '003');

        // Pengajuan pada 2026-12-05 (selesai, mandiri, termasuk payload formula injection pada keperluan)
        $this->buatPengajuan([
            'kode'             => 'PJ-DES05-A',
            'user_id'          => $warga1,
            'diajukan_oleh_id' => $warga1,
            'sumber_pengajuan' => 'mandiri',
            'rt_pengajuan'     => '001',
            'rw_pengajuan'     => '003',
            'status'           => 'selesai',
            'keperluan'        => '=CMD("calc")',
            'data_pemohon'     => json_encode(['nama' => 'Siti Aminah', 'nik' => '3526010101900001', 'alamat' => 'Jl. Melati 1', 'rt' => '001', 'rw' => '003']),
            'diajukan_at'      => '2026-12-05 08:30:00',
            'disetujui_at'     => '2026-12-05 10:00:00',
            'tanggal_surat'    => '2026-12-05',
            'nomor_surat'      => '470 / 1 / 433.301.6 / 2026',
            'ditandatangani_at'=> '2026-12-05 11:00:00',
            'siap_diambil_at'  => '2026-12-05 11:00:00',
            'selesai_at'       => '2026-12-05 14:15:00',
        ]);

        // Pengajuan melalui RT pada 2026-12-06
        $this->buatPengajuan([
            'kode'             => 'PJ-DES06-B',
            'user_id'          => $warga2,
            'diajukan_oleh_id' => $rt1,
            'sumber_pengajuan' => 'rt',
            'rt_pengajuan'     => '002',
            'rw_pengajuan'     => '003',
            'status'           => 'diajukan',
            'keperluan'        => 'Pengantar SKCK',
            'data_pemohon'     => json_encode(['nama' => 'Budi Warga', 'nik' => '3526010101900002', 'alamat' => 'Jl. Mawar 2', 'rt' => '002', 'rw' => '003']),
            'diajukan_at'      => '2026-12-06 09:00:00',
        ]);

        $this->post('/login', ['email' => 'admin@kelurahan.test', 'password' => 'Pegawai123!', 'peran' => 'pegawai']);

        // 1. Filter satu tanggal (2026-12-05 s.d. 2026-12-05)
        $this->get('/pegawai/laporan?periode=kustom&dari_tanggal=2026-12-05&sampai_tanggal=2026-12-05')
            ->assertOk()
            ->assertSee('PJ-DES05-A')
            ->assertDontSee('PJ-DES06-B');

        // 2. Filter tanggal awal > tanggal akhir ditolak dengan pesan jelas
        $this->get('/pegawai/laporan?periode=kustom&dari_tanggal=2026-12-10&sampai_tanggal=2026-12-05')
            ->assertOk()
            ->assertSee('Tanggal awal tidak boleh melebihi tanggal akhir');

        // 3. Export Excel dengan filter rentang 2026-12-05 s.d. 2026-12-06
        $resp = $this->get('/pegawai/laporan/export?periode=kustom&dari_tanggal=2026-12-05&sampai_tanggal=2026-12-06');
        $resp->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $resp->headers->get('Content-Type')
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_') . '.xlsx';
        ob_start();
        $resp->sendContent();
        file_put_contents($tmpFile, ob_get_clean());

        $spreadsheet = IOFactory::load($tmpFile);
        $this->assertSame(['Data Pengajuan', 'Rekapitulasi', 'Rekap Wilayah'], $spreadsheet->getSheetNames());

        $s1 = $spreadsheet->getSheetByName('Data Pengajuan');
        $this->assertSame('PJ-DES05-A', $s1->getCell('B10')->getValue());
        $this->assertSame('352601******0001', $s1->getCell('D10')->getValue());
        $this->assertSame('001', $s1->getCell('F10')->getValue());
        $this->assertSame('003', $s1->getCell('G10')->getValue());
        // Formula injection dicegah dengan prefix apostrof
        $this->assertSame("'=CMD(\"calc\")", $s1->getCell('I10')->getValue());
        $this->assertSame('PJ-DES06-B', $s1->getCell('B11')->getValue());

        $s3 = $spreadsheet->getSheetByName('Rekap Wilayah');
        $this->assertSame(2, (int) $s3->getCell('E7')->getValue()); // Total 2 pengajuan di baris TOTAL (row 7: header 4 + 2 wilayah + total)

        @unlink($tmpFile);
    }

    public function test_pembatasan_hak_akses_laporan_dan_export(): void
    {
        $wargaId = $this->buatAkun('warga', 'w@uji.id', '001', '003', '3526010101900009');
        $rt1 = $this->buatAkun('rt', 'rt1@uji.id', '001', '003');
        $rt2 = $this->buatAkun('rt', 'rt2@uji.id', '002', '003');
        $rw3 = $this->buatAkun('rw', 'rw3@uji.id', null, '003');

        $this->buatPengajuan([
            'kode' => 'PJ-RT1', 'user_id' => $wargaId, 'diajukan_oleh_id' => $rt1,
            'sumber_pengajuan' => 'rt', 'rt_pengajuan' => '001', 'rw_pengajuan' => '003',
        ]);
        $this->buatPengajuan([
            'kode' => 'PJ-RT2', 'user_id' => $wargaId, 'diajukan_oleh_id' => $rt2,
            'sumber_pengajuan' => 'rt', 'rt_pengajuan' => '002', 'rw_pengajuan' => '003',
        ]);

        // Warga tidak boleh mengakses laporan maupun export
        $this->post('/login', ['email' => 'w@uji.id', 'password' => 'Rahasia123', 'peran' => 'warga']);
        $this->get('/pegawai/laporan')->assertRedirect(url('warga'));
        $this->get('/pegawai/laporan/export')->assertRedirect(url('warga'));
        $this->get('/rtrw/laporan')->assertRedirect(url('warga'));
        $this->get('/rtrw/laporan/export')->assertRedirect(url('warga'));
        $this->post('/logout');

        // RT 001 hanya melihat PJ-RT1 (tidak bisa memanipulasi URL ?rt=002)
        $this->post('/login', ['email' => 'rt1@uji.id', 'password' => 'Rahasia123', 'peran' => 'pegawai']);
        $this->get('/rtrw/laporan?rt=002')
            ->assertOk()
            ->assertSee('PJ-RT1')
            ->assertDontSee('PJ-RT2');
        $this->get('/pegawai/laporan/export')->assertRedirect(url('rtrw'));
        $this->post('/logout');

        // RW 003 melihat PJ-RT1 & PJ-RT2
        $this->post('/login', ['email' => 'rw3@uji.id', 'password' => 'Rahasia123', 'peran' => 'pegawai']);
        $this->get('/rtrw/laporan')
            ->assertOk()
            ->assertSee('PJ-RT1')
            ->assertSee('PJ-RT2');
    }
}
