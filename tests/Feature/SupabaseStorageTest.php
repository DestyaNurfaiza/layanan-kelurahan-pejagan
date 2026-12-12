<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BerkasService;
use App\Services\SupabaseStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SupabaseStorageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.supabase' => [
            'storage_enabled' => true,
            'url' => 'https://project-uji.supabase.co',
            'secret_key' => 'sb_secret_kunci-uji',
            'private_bucket' => 'kelurahan-private',
            'public_bucket' => 'kelurahan-public',
        ]]);
        Http::preventStrayRequests();
    }

    public function test_berkas_warga_dikirim_ke_bucket_privat_dan_salinan_sementara_dihapus(): void
    {
        Http::fake(['project-uji.supabase.co/storage/v1/object/*' => Http::response(['Key' => 'uji'])]);
        $hasil = app(BerkasService::class)->simpanBerkasPersyaratan(UploadedFile::fake()->image('ktp.jpg'));
        Http::assertSent(fn ($request) => str_contains($request->url(), '/object/kelurahan-private/')
            && $request->hasHeader('apikey', 'sb_secret_kunci-uji')
            && !$request->hasHeader('Authorization'));
        $this->assertFileDoesNotExist(app(BerkasService::class)->folderBerkas().'/'.$hasil['path']);
        $this->assertStringNotContainsString('https://', $hasil['path']);
    }

    public function test_gambar_publik_dikirim_ke_bucket_publik_dengan_url_tanpa_kunci(): void
    {
        Http::fake(['project-uji.supabase.co/storage/v1/object/*' => Http::response(['Key' => 'uji'])]);
        $url = app(BerkasService::class)->simpanGambarPublik(UploadedFile::fake()->image('foto.jpg'), 'struktur');
        $this->assertStringStartsWith('https://project-uji.supabase.co/storage/v1/object/public/kelurahan-public/struktur/', $url);
        $this->assertStringNotContainsString('sb_secret_', $url);
        $this->assertTrue(gambar_publik_ada($url));
        $this->assertFalse(gambar_publik_ada('https://situs-lain.test/foto.jpg'));
    }

    public function test_path_traversal_tidak_menghubungi_storage(): void
    {
        try {
            app(SupabaseStorageService::class)->bacaPrivat('../../rahasia');
            $this->fail('Path traversal harus ditolak.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Alamat berkas tidak valid.', $exception->getMessage());
        }
        Http::assertNothingSent();
    }

    private function berkasMilikWarga(): array
    {
        $this->seed();
        $warga = DB::table('users')->insertGetId([
            'nama' => 'Warga Pemilik', 'email' => 'pemilik@example.test', 'role' => 'warga',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $lain = DB::table('users')->insertGetId([
            'nama' => 'Warga Lain', 'email' => 'lain@example.test', 'role' => 'warga',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $pengajuan = DB::table('pengajuan')->insertGetId([
            'kode' => 'PJCLOUD-UJI', 'user_id' => $warga, 'layanan_id' => DB::table('layanan')->value('id'),
            'status' => 'diajukan', 'keperluan' => 'Uji', 'data_pemohon' => '{}', 'data_isian' => '{}',
            'diajukan_at' => now(), 'updated_at' => now(),
        ]);
        $berkas = DB::table('pengajuan_berkas')->insertGetId([
            'pengajuan_id' => $pengajuan, 'syarat' => 'KTP', 'file_path' => '2026/12/uji.jpg',
            'nama_asli' => 'ktp.jpg', 'mime' => 'image/jpeg', 'ukuran' => 4, 'created_at' => now(),
        ]);
        return [$warga, $lain, $berkas];
    }

    public function test_warga_lain_tidak_dapat_membaca_storage_privat(): void
    {
        [$warga, $lain, $berkas] = $this->berkasMilikWarga();
        $this->actingAs(User::findOrFail($lain))->get('/berkas?id='.$berkas)->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_pemilik_membaca_berkas_melalui_laravel_tanpa_url_publik(): void
    {
        [$warga, $lain, $berkas] = $this->berkasMilikWarga();
        Http::fake(['project-uji.supabase.co/storage/v1/object/kelurahan-private/2026/12/uji.jpg' => Http::response('gambar-uji')]);
        $this->actingAs(User::findOrFail($warga))->get('/berkas?id='.$berkas)
            ->assertOk()->assertContent('gambar-uji')->assertHeader('Content-Type', 'image/jpeg');
        Http::assertSentCount(1);
    }

    public function test_admin_contoh_tidak_dibuat_di_produksi(): void
    {
        app()->detectEnvironment(fn () => 'production');
        config(['seeding.admin_password' => null]);
        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);
        $this->assertDatabaseMissing('users', ['email' => 'admin@kelurahan.test']);
    }
}
