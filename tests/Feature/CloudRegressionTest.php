<?php

namespace Tests\Feature;

use App\Models\Draft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function warga(string $email = 'cloud@example.test'): User
    {
        $id = DB::table('users')->insertGetId([
            'nama'=>'Warga Uji Cloud', 'email'=>$email, 'role'=>'warga', 'nik'=>'3526010101900021',
            'no_kk'=>'3526010101909999',
            'no_hp'=>'081234567890', 'tempat_lahir'=>'Bangkalan', 'tanggal_lahir'=>'1990-01-01',
            'jenis_kelamin'=>'Perempuan', 'agama'=>'Islam', 'status_kawin'=>'Kawin',
            'pekerjaan'=>'Wiraswasta', 'alamat'=>'Alamat Uji', 'rt'=>'001', 'rw'=>'001',
            'created_at'=>now(), 'updated_at'=>now(),
        ]);
        return User::findOrFail($id);
    }

    private function storage(): void
    {
        config(['services.supabase.storage_enabled'=>true, 'services.supabase.url'=>'https://uji.supabase.co', 'services.supabase.secret_key'=>'sb_secret_uji']);
        Http::preventStrayRequests();
    }

    public function test_akun_google_bisa_membuat_sandi_lalu_login_email(): void
    {
        $u = $this->warga();
        $this->actingAs($u)->post('/ubah-password', ['password'=>'RahasiaBaru123!', 'password_confirm'=>'RahasiaBaru123!'])->assertRedirect(url('warga'));
        $this->assertTrue(Hash::check('RahasiaBaru123!', $u->fresh()->password_hash));
        $this->post('/logout');
        $this->post('/login', ['email'=>$u->email, 'password'=>'RahasiaBaru123!', 'peran'=>'warga'])->assertRedirect(url('warga'));
    }

    public function test_akun_bersandi_tetap_memerlukan_sandi_lama_yang_benar(): void
    {
        $u = $this->warga();
        DB::table('users')->where('id',$u->id)->update(['password_hash'=>Hash::make('SandiLama123!')]);
        $this->actingAs($u->fresh())->post('/ubah-password', ['password'=>'RahasiaBaru123!', 'password_confirm'=>'RahasiaBaru123!'])->assertRedirect(url('ubah-password'));
        $this->post('/ubah-password', ['password_lama'=>'salah', 'password'=>'RahasiaBaru123!', 'password_confirm'=>'RahasiaBaru123!'])->assertRedirect(url('ubah-password'));
        $this->assertTrue(Hash::check('SandiLama123!', $u->fresh()->password_hash));
    }

    public function test_upload_draft_cloud_pratinjau_dan_kirim_tanpa_file_lokal(): void
    {
        $this->seed();
        $this->storage();
        Http::fake([
            'uji.supabase.co/storage/v1/object/info/*'=>Http::response(['metadata'=>['size'=>64, 'mimetype'=>'application/pdf']]),
            'uji.supabase.co/storage/v1/object/*'=>Http::response('%PDF-1.4 uji'),
        ]);
        $u = $this->warga();
        $this->actingAs($u);
        $layanan = DB::table('layanan')->where('slug','usaha')->first();
        $draftId = null;
        foreach (parse_syarat($layanan->syarat) as $s) {
            if (!$s['unggah'] || !$s['wajib']) continue;
            $response = $this->post('/draft/upload/'.rawurlencode($s['label']), ['layanan_id'=>$layanan->id, 'file'=>UploadedFile::fake()->createWithContent('uji.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF")])->assertOk()->assertJson(['success'=>true]);
            $draftId = $response->json('draft_id');
            $this->get('/draft/preview?'.http_build_query(['draft_id'=>$draftId,'syarat'=>$s['label']]))->assertOk()->assertHeader('Content-Type','application/pdf')->assertContent('%PDF-1.4 uji');
        }
        foreach (Draft::findOrFail($draftId)->files as $meta) $this->assertFileDoesNotExist(folder_berkas().'/'.$meta['path']);
        $this->post('/warga/ajukan', ['layanan'=>$layanan->id, 'keperluan'=>'Uji cloud', 'setuju'=>'1', 'isian'=>['nama_usaha'=>'Warung Uji','jenis_usaha'=>'Kuliner','alamat_usaha'=>'Pejagan','lama_usaha'=>'1 tahun']])->assertRedirect();
        $this->assertDatabaseHas('pengajuan',['user_id'=>$u->id,'status'=>'diajukan']);
        $this->assertDatabaseCount('pengajuan_berkas',3);
        $this->assertDatabaseMissing('drafts',['id'=>$draftId]);
    }

    public function test_draft_cloud_tidak_bisa_dilihat_warga_lain(): void
    {
        $this->seed();
        $this->storage();
        $u = $this->warga();
        $draft = Draft::create(['user_id'=>$u->id,'pemohon_id'=>$u->id,'layanan_id'=>DB::table('layanan')->value('id'),'scope_key'=>'uji','files'=>['KTP'=>['path'=>'2026/12/uji.pdf','mime'=>'application/pdf']]]);
        $this->actingAs(User::where('role','admin')->first())->get('/draft/preview?draft_id='.$draft->id.'&syarat=KTP')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_reset_tidak_mengaku_mengirim_email_jika_belum_dikonfigurasi(): void
    {
        app()->detectEnvironment(fn ()=>'production');
        $this->get('/lupa-password')->assertOk()->assertSee('Pemulihan lewat email belum tersedia')->assertDontSee('Kirim tautan reset');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)->post('/lupa-password',['email'=>'uji@example.test'])->assertRedirect(url('lupa-password'));
        $this->assertDatabaseCount('password_resets',0);
    }

    public function test_video_cloud_memakai_izin_sesi_dan_dapat_ditampilkan_setelah_disimpan(): void
    {
        $this->seed();
        $this->storage();
        $mp4 = pack('N', 24).'ftypisom'.str_repeat("\0", 12);
        Http::fake([
            'uji.supabase.co/storage/v1/object/upload/sign/*'=>Http::response(['url'=>'/object/upload/sign/kelurahan-public/berita-video/uji.mp4?token=izin-sementara']),
            'uji.supabase.co/storage/v1/object/info/*'=>Http::response(['size'=>strlen($mp4),'content_type'=>'video/mp4','metadata'=>[]]),
            'uji.supabase.co/storage/v1/object/kelurahan-public/*'=>Http::response($mp4,206),
        ]);
        $this->actingAs(User::where('role','admin')->first());
        $response = $this->postJson('/pegawai/berita/video-upload',['size'=>strlen($mp4),'type'=>'video/mp4'])->assertOk();
        $this->assertStringNotContainsString('sb_secret_', $response->getContent());
        $this->post('/pegawai/berita-form',['judul'=>'Video cloud yang diuji','tanggal'=>'2026-12-13','kategori'=>'Berita','isi'=>'Isi berita dengan video online.','terbit'=>'1','video_upload'=>$response->json('id')])->assertRedirect(url('pegawai/berita'));
        $b = DB::table('berita')->where('judul','Video cloud yang diuji')->first();
        $this->assertNotNull($b);
        $this->assertTrue(video_berita_ada($b->video_file));
        $this->get('/berita?id='.$b->id)->assertOk()->assertSee($b->video_file);
        $this->get('/berita')->assertOk()->assertSee($b->video_file.'#t=0.1');
    }

    public function test_tiket_video_palsu_dan_akses_warga_ditolak(): void
    {
        $this->seed();
        $this->storage();
        $this->actingAs($this->warga())->postJson('/pegawai/berita/video-upload',['size'=>100,'type'=>'video/mp4'])->assertRedirect();
        $this->actingAs(User::where('role','admin')->first())->post('/pegawai/berita-form',['judul'=>'Video palsu','tanggal'=>'2026-12-13','kategori'=>'Berita','isi'=>'Isi uji.','video_upload'=>'id-palsu'])->assertRedirect(url('pegawai/berita-form'));
        $this->assertDatabaseMissing('berita',['judul'=>'Video palsu']);
        Http::assertNothingSent();
    }

    public function test_draft_perbaikan_menentukan_layanan_dari_pengajuan(): void
    {
        $this->seed();
        $this->storage();
        Http::fake(['uji.supabase.co/storage/v1/object/*'=>Http::response(['Key'=>'uji'])]);
        $u=$this->warga();
        $layanan=DB::table('layanan')->where('slug','usaha')->first();
        $id=DB::table('pengajuan')->insertGetId(['kode'=>'UJI-PERBAIKAN','user_id'=>$u->id,'layanan_id'=>$layanan->id,'status'=>'perbaikan','keperluan'=>'Uji','data_pemohon'=>'{}','data_isian'=>'{}','diajukan_at'=>now(),'updated_at'=>now()]);
        $this->actingAs($u)->postJson('/draft/save',['pengajuan_id'=>$id,'keperluan'=>'Perbaikan draft'])->assertOk()->assertJson(['success'=>true]);
        $syarat=collect(parse_syarat($layanan->syarat))->first(fn ($s)=>$s['unggah']);
        $this->post('/draft/upload/'.rawurlencode($syarat['label']),['pengajuan_id'=>$id,'file'=>UploadedFile::fake()->image('pengganti.jpg')])->assertOk()->assertJson(['success'=>true]);
        $this->assertDatabaseHas('drafts',['user_id'=>$u->id,'pengajuan_id'=>$id,'layanan_id'=>$layanan->id]);
    }

    public function test_seed_cloud_tidak_membuat_alamat_foto_lokal_dan_mempertahankan_foto_admin(): void
    {
        $this->storage();
        $this->seed();
        $this->assertSame(0,DB::table('pejabat')->whereNotNull('foto')->count());
        $url='https://uji.supabase.co/storage/v1/object/public/kelurahan-public/struktur/foto-admin.webp';
        DB::table('pejabat')->where('nama','ABD. AZIS, SE')->update(['foto'=>$url]);
        $this->seed();
        $this->assertDatabaseHas('pejabat',['nama'=>'ABD. AZIS, SE','foto'=>$url]);
    }
}
