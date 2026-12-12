<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google' => [
            'client_id' => 'google-client-uji',
            'client_secret' => 'google-secret-uji',
            'redirect' => 'http://localhost/google-callback',
        ]]);
        Http::preventStrayRequests();
    }

    private function profilGoogle(array $profil = []): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token-uji']),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response($profil + [
                'sub' => 'google-id-uji',
                'email' => 'warga@example.test',
                'email_verified' => true,
                'name' => 'Warga Uji',
            ]),
        ]);
    }

    private function kembaliDariGoogle(): \Illuminate\Testing\TestResponse
    {
        return $this->withSession(['google_state' => 'state-uji'])
            ->get('/google-callback?state=state-uji&code=kode-uji');
    }

    private function akun(array $data = []): int
    {
        return DB::table('users')->insertGetId($data + [
            'nama' => 'Warga Lama',
            'email' => 'warga@example.test',
            'role' => 'warga',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_mengarahkan_ke_google_dengan_callback_dan_state(): void
    {
        $response = $this->get('/google-login');
        $response->assertStatus(302)->assertCookie('google_state');
        $url = parse_url($response->headers->get('Location'));
        $this->assertSame('accounts.google.com', $url['host']);
        parse_str($url['query'], $params);
        $this->assertSame('http://localhost/google-callback', $params['redirect_uri']);
        $this->assertSame('openid email profile', $params['scope']);
        $this->assertNotEmpty($params['state']);
        $response->assertSessionHas('google_state', $params['state']);
        Http::assertNothingSent();
    }

    public function test_kredensial_kosong_menonaktifkan_login_google(): void
    {
        config(['services.google.client_id' => '', 'services.google.client_secret' => '']);
        $this->get('/login')->assertOk()->assertSee('Login Google belum aktif');
        $this->get('/google-login')->assertRedirect(url('login'));
        Http::assertNothingSent();
    }

    public function test_state_salah_ditolak_sebelum_menghubungi_google(): void
    {
        $this->withSession(['google_state' => 'state-benar'])
            ->get('/google-callback?state=state-palsu&code=kode-uji')
            ->assertRedirect(url('login'));
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_akun_google_terverifikasi_membuat_akun_warga_dan_login(): void
    {
        $this->profilGoogle();
        $this->kembaliDariGoogle()->assertRedirect(url('warga'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'warga@example.test',
            'google_id' => 'google-id-uji',
            'role' => 'warga',
            'password_hash' => null,
        ]);
        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['redirect_uri'] === 'http://localhost/google-callback'
            && $request['grant_type'] === 'authorization_code');
    }

    public function test_email_warga_lama_ditautkan_tanpa_membuat_akun_ganda(): void
    {
        $id = $this->akun();
        $this->profilGoogle();
        $this->kembaliDariGoogle()->assertRedirect(url('warga'));
        $this->assertAuthenticatedAs(\App\Models\User::findOrFail($id));
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $id, 'google_id' => 'google-id-uji']);
    }

    public function test_email_google_belum_terverifikasi_ditolak(): void
    {
        $this->profilGoogle(['email_verified' => false]);
        $this->kembaliDariGoogle()->assertRedirect(url('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_akun_pegawai_tidak_bisa_masuk_dengan_google(): void
    {
        $this->akun(['role' => 'pegawai']);
        $this->profilGoogle();
        $this->kembaliDariGoogle()->assertRedirect(url('login?peran=pegawai'));
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => 'warga@example.test', 'google_id' => null]);
    }

    public function test_akun_warga_nonaktif_tetap_ditolak(): void
    {
        $this->akun(['is_active' => false]);
        $this->profilGoogle();
        $this->kembaliDariGoogle()->assertRedirect(url('login'));
        $this->assertGuest();
    }

    public function test_kegagalan_token_google_tidak_membuat_akun(): void
    {
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);
        $this->kembaliDariGoogle()->assertRedirect(url('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        Http::assertSentCount(1);
    }
}
