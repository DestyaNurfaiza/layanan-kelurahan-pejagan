<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\Request;
use Tests\TestCase;

class DeploymentHostTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->detectEnvironment(fn () => 'production');
        config([
            'app.url' => 'https://layanan-kelurahan-pejagan.vercel.app',
            'deployment.environment' => 'production',
            'deployment.trusted_hosts' => [
                'layanan-kelurahan-pejagan-deploy123-destya-nurfaiza.vercel.app',
                'layanan-kelurahan-pejagan-destya-nurfaiza.vercel.app',
            ],
        ]);
    }

    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);
        TrustHosts::flushState();
        parent::tearDown();
    }

    public function test_domain_utama_dapat_dibuka(): void
    {
        $this->get('https://layanan-kelurahan-pejagan.vercel.app/up')->assertOk();
    }

    public function test_url_deployment_dialihkan_ke_domain_utama_dengan_path_dan_query(): void
    {
        $response = $this->get('https://layanan-kelurahan-pejagan-deploy123-destya-nurfaiza.vercel.app/login?peran=pegawai');
        $response->assertRedirect('https://layanan-kelurahan-pejagan.vercel.app/login?peran=pegawai');
        $response->assertCookieMissing(config('session.cookie'));
    }

    public function test_login_google_dari_alias_dialihkan_sebelum_state_dibuat(): void
    {
        $response = $this->get('https://layanan-kelurahan-pejagan-destya-nurfaiza.vercel.app/google-login');
        $response->assertRedirect('https://layanan-kelurahan-pejagan.vercel.app/google-login');
        $response->assertCookieMissing('google_state');
    }

    public function test_host_proyek_vercel_lain_ditolak(): void
    {
        $this->get('https://proyek-lain.vercel.app/up')->assertStatus(400);
    }

    public function test_domain_dengan_akhiran_palsu_ditolak(): void
    {
        $this->get('https://layanan-kelurahan-pejagan.vercel.app.example.test/up')->assertStatus(400);
    }

    public function test_post_ke_alias_tidak_diteruskan_ke_domain_lain(): void
    {
        $this->post('https://layanan-kelurahan-pejagan-destya-nurfaiza.vercel.app/login', [])
            ->assertStatus(400);
    }

    public function test_preview_tetap_dapat_diuji_pada_host_yang_terdaftar(): void
    {
        config(['deployment.environment' => 'preview']);
        $this->get('https://layanan-kelurahan-pejagan-deploy123-destya-nurfaiza.vercel.app/up')->assertOk();
    }
}
