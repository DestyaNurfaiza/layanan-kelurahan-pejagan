<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RevisiKelurahanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function profil(): array
    {
        return ['nama'=>'Warga Revisi', 'nik'=>'3526010101900009', 'no_kk'=>'0123456789012345',
            'no_hp'=>'081234567890', 'tempat_lahir'=>'Bangkalan', 'tanggal_lahir'=>'1990-01-01',
            'jenis_kelamin'=>'Perempuan', 'agama'=>'Islam', 'status_kawin'=>'Kawin',
            'pekerjaan'=>'Wiraswasta', 'alamat'=>'Jl. Uji Nomor 9', 'rt'=>'001', 'rw'=>'001'];
    }

    private function warga(): User
    {
        return User::forceCreate($this->profil()+['email'=>'revisi@example.test', 'role'=>'warga', 'is_active'=>1]);
    }

    private function pengajuan(User $warga, ?int $rt = null): int
    {
        return DB::table('pengajuan')->insertGetId(['kode'=>kode_pengajuan_baru(), 'user_id'=>$warga->id,
            'layanan_id'=>DB::table('layanan')->where('slug','usaha')->value('id'), 'status'=>'diperiksa',
            'diajukan_oleh_id'=>$rt, 'sumber_pengajuan'=>$rt?'rt':'mandiri', 'keperluan'=>'Uji revisi',
            'data_pemohon'=>json_encode(snapshot_pemohon($warga->toArray())), 'data_isian'=>'{}',
            'diajukan_at'=>now(), 'updated_at'=>now()]);
    }

    public function test_nomor_surat_wajib_manual_dan_tidak_mengubah_status_jika_isian_tidak_valid(): void
    {
        $id=$this->pengajuan($this->warga());
        $this->actingAs(User::where('role','admin')->first());
        foreach ([null, '', str_repeat('A',61), ['nomor'], "ABC\x01DEF"] as $nomor) {
            $this->post('/pegawai/periksa',['id'=>$id, 'aksi'=>'setujui', 'nomor_surat'=>$nomor])->assertRedirect();
            $this->assertDatabaseHas('pengajuan',['id'=>$id,'status'=>'diperiksa','nomor_surat'=>null]);
            $this->assertDatabaseCount('pengajuan_log',0);
        }
        $nomor='474.2 / 007 / KESMAS / XII / 2026';
        $this->post('/pegawai/periksa',['id'=>$id,'aksi'=>'setujui','nomor_surat'=>$nomor])->assertRedirect();
        $this->assertDatabaseHas('pengajuan',['id'=>$id,'status'=>'menunggu_ttd','nomor_surat'=>$nomor]);
        $this->assertDatabaseHas('pengajuan_log',['pengajuan_id'=>$id,'catatan'=>'Berkas lengkap. Nomor surat: '.$nomor]);
        $this->post('/pegawai/periksa',['id'=>$id,'aksi'=>'setujui','nomor_surat'=>'DIGANTI'])->assertRedirect();
        $this->assertSame($nomor,DB::table('pengajuan')->where('id',$id)->value('nomor_surat'));
    }

    public function test_kk_disimpan_divalidasi_dan_dipakai_kembali_pada_profil(): void
    {
        $w=$this->warga();
        $this->actingAs($w);
        foreach (['', '123', '123456789012345a'] as $kk) {
            $this->post('/warga/profil',array_replace($this->profil(),['no_kk'=>$kk]))->assertRedirect();
            $this->assertSame('0123456789012345',$w->fresh()->no_kk);
        }
        $this->post('/warga/profil',array_replace($this->profil(),['no_kk'=>'0123456789012346']))->assertRedirect();
        $this->get('/warga/profil')->assertOk()->assertSee('0123456789012346');
        $this->assertSame('0123456789012346',snapshot_pemohon($w->fresh()->toArray())['no_kk']);
        DB::table('users')->where('id',$w->id)->update(['no_kk'=>null]);
        $usaha=DB::table('layanan')->where('slug','usaha')->value('id');
        $this->get('/warga/ajukan?layanan='.$usaha)->assertRedirect(url('warga/profil?lanjut='.$usaha));
    }

    public function test_rt_wajib_mengisi_kk_dan_boleh_mendata_dua_anggota_satu_kk(): void
    {
        $rt=User::forceCreate(['nama'=>'RT Revisi','role'=>'rt','rt'=>'001','rw'=>'001','is_active'=>1]);
        $this->actingAs($rt);
        $this->post('/rtrw/warga/form',array_replace($this->profil(),['no_kk'=>'']))->assertRedirect();
        $this->assertDatabaseMissing('users',['nik'=>$this->profil()['nik']]);
        foreach (['3526010101900011','3526010101900012'] as $nik) {
            $this->post('/rtrw/warga/form',array_replace($this->profil(),['nik'=>$nik]))->assertRedirect();
            $this->assertDatabaseHas('users',['nik'=>$nik,'no_kk'=>'0123456789012345']);
        }
    }

    public function test_surat_memakai_nik_kk_snapshot_dan_detail_menampilkan_petugas(): void
    {
        $w=$this->warga();
        $rt=User::forceCreate(['nama'=>'RT Revisi','role'=>'rt','is_active'=>1]);
        $id=$this->pengajuan($w,$rt->id);
        $admin=User::where('role','admin')->first();
        $this->actingAs($admin)->post('/pegawai/periksa',['id'=>$id,'aksi'=>'setujui','nomor_surat'=>'UJI / XII / 2026']);
        DB::table('users')->where('id',$w->id)->update(['no_kk'=>'9999999999999999','nik'=>'9999999999999998']);
        $this->get('/pegawai/cetak?id='.$id)->assertOk()->assertSee('No. NIK')->assertSee('No. KK')
            ->assertSee('3526010101900009')->assertSee('0123456789012345')->assertDontSee('9999999999999999');
        $this->actingAs($w)->get('/warga/detail?id='.$id)->assertOk()->assertSee($admin->nama)->assertSee('0123456789012345');
        $this->actingAs($rt)->get('/rtrw/detail?id='.$id)->assertOk()->assertSee($admin->nama);
        DB::table('pengajuan')->where('id',$id)->update(['data_pemohon'=>json_encode(['nama'=>'Arsip Lama','nik'=>'3526010101900009'])]);
        $this->actingAs($admin)->get('/pegawai/cetak?id='.$id)->assertOk()->assertSee('No. KK')->assertDontSee('9999999999999999');
    }

    public function test_penjelasan_formulir_nikah_tersedia_di_layanan_dan_pengajuan(): void
    {
        $this->get('/layanan')->assertOk()->assertSee('N1/N2');
        $id=DB::table('layanan')->where('slug','pengantar-nikah-cerai')->value('id');
        $this->actingAs($this->warga())->get('/warga/ajukan?layanan='.$id)->assertOk()->assertSee('N1/N2');
    }
}
