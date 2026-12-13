<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class PengingatPengambilanTest extends TestCase
{
    use RefreshDatabase;

    private const PENGINGAT = 'Jangan lupa membawa materai Rp 10.000 saat pengambilan surat.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function pengajuan(string $slug, string $status = 'siap_diambil', ?User $rt = null): array
    {
        $warga = User::forceCreate(['nama' => 'Warga Uji', 'role' => 'warga', 'email' => uniqid().'@example.test', 'is_active' => 1]);
        $id = DB::table('pengajuan')->insertGetId([
            'kode' => kode_pengajuan_baru(), 'user_id' => $warga->id,
            'layanan_id' => DB::table('layanan')->where('slug', $slug)->value('id'),
            'status' => $status, 'keperluan' => 'Pengujian pengingat pengambilan',
            'data_pemohon' => json_encode(['nama' => 'Warga Uji']), 'data_isian' => '{}',
            'sumber_pengajuan' => $rt ? 'rt' : 'mandiri', 'diajukan_oleh_id' => $rt?->id,
            'diajukan_at' => now(), 'updated_at' => now(),
        ]);
        return [$warga, $id];
    }

    public function test_hanya_syarat_materai_yang_dibawa_memiliki_pengingat(): void
    {
        foreach (['persetujuan-orang-tua', 'ahli-waris'] as $slug) {
            $this->assertSame(self::PENGINGAT, pengingat_materai(DB::table('layanan')->where('slug', $slug)->value('syarat')));
        }
        $this->assertNull(pengingat_materai(DB::table('layanan')->where('slug', 'usaha')->value('syarat')));
        $this->assertNull(pengingat_materai('Surat pernyataan ahli waris bermaterai'));
        $this->assertNull(pengingat_materai('Materai Rp 10.000'));
    }

    public function test_warga_dan_rt_melihat_pengingat_hanya_saat_surat_siap_diambil(): void
    {
        $rt = User::forceCreate(['nama' => 'RT Uji', 'role' => 'rt', 'email' => 'rt@example.test', 'rt' => '001', 'rw' => '001', 'is_active' => 1]);
        [$warga, $id] = $this->pengajuan('persetujuan-orang-tua', rt: $rt);
        $this->actingAs($warga)->get('/warga/detail?id='.$id)->assertOk()->assertSee(self::PENGINGAT);
        $this->actingAs($rt)->get('/rtrw/detail?id='.$id)->assertOk()->assertSee(self::PENGINGAT);

        DB::table('pengajuan')->where('id', $id)->update(['status' => 'diperiksa']);
        $this->actingAs($warga)->get('/warga/detail?id='.$id)->assertOk()->assertDontSee(self::PENGINGAT);
        $this->actingAs($rt)->get('/rtrw/detail?id='.$id)->assertOk()->assertDontSee(self::PENGINGAT);

        [$warga, $id] = $this->pengajuan('usaha', rt: $rt);
        $this->actingAs($warga)->get('/warga/detail?id='.$id)->assertOk()->assertDontSee(self::PENGINGAT);
        $this->actingAs($rt)->get('/rtrw/detail?id='.$id)->assertOk()->assertDontSee(self::PENGINGAT);
    }

    public function test_notifikasi_ke_warga_dan_rt_tetap_memuat_materai_meski_nama_panjang(): void
    {
        $rt = User::forceCreate(['nama' => 'RT Uji', 'role' => 'rt', 'email' => 'rt@example.test', 'is_active' => 1]);
        [$warga, $id] = $this->pengajuan('persetujuan-orang-tua', rt: $rt);
        DB::table('pengajuan')->where('id', $id)->update(['data_pemohon' => json_encode(['nama' => str_repeat('Nama panjang ', 20)])]);
        $service = app(NotifikasiService::class);
        $admin = User::where('role', 'admin')->first();
        $service->notifikasiStatus($id, 'siap_diambil', null, $admin->id);
        $notifikasi = DB::table('notifikasi')->get();
        $this->assertCount(2, $notifikasi);
        foreach ($notifikasi as $n) {
            $this->assertStringContainsString(self::PENGINGAT, $n->pesan);
            $this->assertLessThanOrEqual(300, mb_strlen($n->pesan));
        }
        $this->assertEqualsCanonicalizing([$warga->id, $rt->id], $notifikasi->pluck('user_id')->all());

        DB::table('notifikasi')->delete();
        $service->notifikasiStatus($id, 'diperiksa', null, $admin->id);
        foreach (DB::table('notifikasi')->get() as $n) {
            $this->assertStringNotContainsString(self::PENGINGAT, $n->pesan);
        }
    }

    public function test_email_siap_diambil_memuat_pengingat_tanpa_mengirim_email_sungguhan(): void
    {
        [$warga, $id] = $this->pengajuan('persetujuan-orang-tua');
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.username' => 'uji', 'mail.mailers.smtp.password' => 'uji']);
        Mail::shouldReceive('send')->once()->withArgs(function ($view, $data, $callback) use ($warga) {
            $email = new Email;
            $callback(new Message($email));
            $this->assertSame($warga->email, $email->getTo()[0]->getAddress());
            $this->assertStringContainsString(self::PENGINGAT, $email->getHtmlBody());
            $this->assertStringContainsString(self::PENGINGAT, $email->getTextBody());
            $this->assertStringContainsString('KTP asli', $email->getHtmlBody());
            return true;
        });
        kabari_warga($id);
    }
}
