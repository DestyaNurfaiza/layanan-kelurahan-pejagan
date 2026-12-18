<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Uji perlindungan terhadap serangan umum. */
class KeamananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function akun(string $role, string $email): int
    {
        return DB::table('users')->insertGetId(['nama' => ucfirst($role) . ' Uji', 'email' => $email, 'password_hash' => Hash::make('Rahasia123'),
            'role' => $role, 'nik' => $role === 'warga' ? substr(str_pad((string) crc32($email), 16, '9'), 0, 16) : null,
            'created_at' => now(), 'updated_at' => now()]);
    }

    private function masuk(string $email, string $peran = 'warga'): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'Rahasia123', 'peran' => $peran]);
    }

    private function pengajuanMilik(int $userId): int
    {
        return DB::table('pengajuan')->insertGetId(['kode' => 'PJUJI-' . $userId, 'user_id' => $userId, 'layanan_id' => 1, 'status' => 'diajukan',
            'keperluan' => 'Uji', 'data_pemohon' => json_encode(['nama' => 'Pemilik']), 'data_isian' => '{}', 'diajukan_at' => now(), 'updated_at' => now()]);
    }

    public function test_header_keamanan(): void
    {
        $r = $this->get('/');
        $this->assertStringContainsString("script-src 'self' 'nonce-", $r->headers->get('Content-Security-Policy'));
        $r->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_sql_injection_pada_pencarian_tidak_berpengaruh(): void
    {
        $this->akun('pegawai', 'p@uji.id');
        $this->masuk('p@uji.id', 'pegawai');
        $this->pengajuanMilik($this->akun('warga', 'w@uji.id'));
        foreach (["' OR '1'='1", "1 UNION SELECT password_hash FROM users--", "1; DROP TABLE users;--"] as $x) {
            $this->get('/pegawai/pengajuan?status=semua&cari=' . urlencode($x) . '&layanan=' . urlencode($x))
                ->assertOk()->assertSee('Tidak ada pengajuan')->assertDontSee('$2y$');
        }
        $this->assertTrue(DB::table('users')->exists());
    }

    public function test_xss_di_escape(): void
    {
        $this->akun('pegawai', 'p@uji.id');
        $this->masuk('p@uji.id', 'pegawai');
        $this->get('/pegawai/pengajuan?cari=' . urlencode('<script>alert(1)</script>'))
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_idor_warga_tidak_bisa_melihat_milik_orang_lain(): void
    {
        $id = $this->pengajuanMilik($this->akun('warga', 'pemilik@uji.id'));
        DB::table('pengajuan_berkas')->insert(['pengajuan_id' => $id, 'syarat' => 'KTP', 'file_path' => '2026/01/x.jpg', 'nama_asli' => 'x.jpg', 'mime' => 'image/jpeg', 'ukuran' => 1, 'created_at' => now()]);
        $this->akun('warga', 'penyusup@uji.id');
        $this->masuk('penyusup@uji.id');
        $this->get('/warga/detail?id=' . $id)->assertRedirect(url('warga/pengajuan'));
        $this->get('/warga/ajukan?edit=' . $id)->assertRedirect(url('warga/pengajuan'));
        $this->get('/berkas?id=' . DB::table('pengajuan_berkas')->value('id'))->assertNotFound();
    }

    public function test_pembatasan_peran(): void
    {
        $this->akun('warga', 'w@uji.id');
        $this->masuk('w@uji.id');
        $this->get('/pegawai')->assertRedirect(url('warga'));
        $this->post('/pegawai/akun', ['aksi' => 'tambah', 'nama' => 'Hacker', 'email' => 'h@x.id', 'role' => 'admin'])->assertRedirect(url('warga'));
        $this->assertFalse(DB::table('users')->where('email', 'h@x.id')->exists());

        $this->post('/logout');
        $this->akun('pegawai', 'p@uji.id');
        $this->masuk('p@uji.id', 'pegawai');
        $this->get('/pegawai/akun')->assertRedirect(url('pegawai'));
        $this->get('/pegawai/layanan')->assertRedirect(url('pegawai'));
    }

    public function test_mass_assignment_role_diabaikan(): void
    {
        $id = $this->akun('warga', 'w@uji.id');
        $this->masuk('w@uji.id');
        $this->post('/warga/profil', ['nama' => 'Warga', 'nik' => '3526000000000001', 'no_kk' => '3526000000009999', 'no_hp' => '081234567890', 'tempat_lahir' => 'X',
            'tanggal_lahir' => '1990-01-01', 'jenis_kelamin' => 'Laki-laki', 'agama' => 'Islam', 'status_kawin' => 'Kawin',
            'pekerjaan' => 'PNS', 'alamat' => 'Jl. Uji 1', 'rt' => '1', 'rw' => '1', 'role' => 'admin']);
        $this->assertSame('warga', DB::table('users')->where('id', $id)->value('role'));
    }

    public function test_akun_dikunci_setelah_salah_berkali_kali(): void
    {
        $this->akun('warga', 'w@uji.id');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'w@uji.id', 'password' => 'salah' . $i, 'peran' => 'warga']);
        }
        $this->assertNotNull(DB::table('users')->where('email', 'w@uji.id')->value('locked_until'));
        $this->post('/login', ['email' => 'w@uji.id', 'password' => 'Rahasia123', 'peran' => 'warga']);
        $this->assertGuest();
    }

    public function test_unggahan_berbahaya_ditolak(): void
    {
        $this->akun('pegawai', 'p@uji.id');
        $this->masuk('p@uji.id', 'pegawai');
        $gambar = UploadedFile::fake()->image('a.jpg');
        $polyglot = UploadedFile::fake()->createWithContent('foto.jpg', file_get_contents($gambar->getRealPath()) . '<?php system($_GET["c"]); ?>');
        $skrip = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1; ?>');
        foreach ([$polyglot, $skrip] as $f) {
            $this->post('/pegawai/berita-form', ['id' => 0, 'judul' => 'Uji unggah', 'isi' => 'isi', 'gambar' => $f]);
        }
        $this->assertFalse(DB::table('berita')->where('judul', 'Uji unggah')->exists());
    }

    public function test_tautan_notifikasi_tidak_bisa_diarahkan_ke_luar(): void
    {
        $id = $this->akun('warga', 'w@uji.id');
        $this->masuk('w@uji.id');
        foreach (['https://evil.example', '//evil.example', 'javascript:alert(1)'] as $t) {
            $nid = DB::table('notifikasi')->insertGetId(['user_id' => $id, 'judul' => 'x', 'pesan' => 'x', 'tautan' => $t, 'jenis' => 'info', 'created_at' => now()]);
            $this->get('/notifikasi?buka=' . $nid)->assertRedirect(url('notifikasi'));
        }
    }

    public function test_akun_nonaktif_langsung_keluar(): void
    {
        $id = $this->akun('warga', 'w@uji.id');
        $this->masuk('w@uji.id');
        $this->get('/warga')->assertOk();
        DB::table('users')->where('id', $id)->update(['is_active' => 0]);
        $this->app['auth']->forgetGuards(); // di server sungguhan, setiap permintaan membaca ulang data akun
        $this->get('/warga')->assertRedirect(url('login'));
    }
}
