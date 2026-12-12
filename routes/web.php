<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\Pegawai;
use App\Http\Controllers\Publik\PublikController;
use App\Http\Controllers\RtRw;
use App\Http\Controllers\Warga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Alamat halaman
|--------------------------------------------------------------------------
| Sama dengan versi lama, hanya tanpa ".php" (contoh: login.php -> /login,
| warga/detail.php?id=5 -> /warga/detail?id=5). Alamat lama ber-".php"
| otomatis dialihkan ke alamat baru (lihat bagian paling bawah).
*/

// ---------- Publik ----------
Route::get('/', [PublikController::class, 'beranda']);
Route::get('/berita', [PublikController::class, 'berita']);
Route::get('/layanan', [PublikController::class, 'layanan']);
Route::get('/struktur', [PublikController::class, 'struktur']);

// ---------- Masuk, daftar, kata sandi ----------
Route::middleware('tamu')->group(function () {
    Route::get('/login', [AuthController::class, 'formLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/daftar', [AuthController::class, 'formDaftar']);
    Route::post('/daftar', [AuthController::class, 'daftar'])->middleware('throttle:daftar');
    Route::get('/lupa-password', [AuthController::class, 'formLupa']);
    Route::post('/lupa-password', [AuthController::class, 'lupa'])->middleware('throttle:lupa-sandi');
    Route::get('/google-login', [GoogleController::class, 'arahkan'])->middleware('throttle:google');
});
Route::get('/reset-password', [AuthController::class, 'formReset']);
Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:reset-sandi');
Route::get('/google-callback', [GoogleController::class, 'kembali'])->middleware('throttle:google');
Route::get('/google-callback.php', [GoogleController::class, 'kembali'])->middleware('throttle:google'); // alamat lama di Google Console
Route::post('/logout', [AuthController::class, 'logout']);
Route::get('/logout', fn () => redirect(url('login')));

// ---------- Halaman bersama (warga, RT/RW, & pegawai) ----------
Route::get('/notifikasi', [NotifikasiController::class, 'index'])->middleware('throttle:notifikasi');
Route::middleware(['peran', 'auth.session'])->group(function () {
    Route::post('/notifikasi', [NotifikasiController::class, 'aksi']);
    Route::get('/berkas', [BerkasController::class, 'tampil']);
    Route::get('/ubah-password', [AuthController::class, 'formUbah']);
    Route::post('/ubah-password', [AuthController::class, 'ubah'])->middleware('throttle:ubah-sandi');

    // Draft endpoints untuk auto-save (Warga & RT/RW)
    Route::post('/draft/save', [Warga\DraftController::class, 'store'])->name('draft.save');
    Route::post('/draft/upload/{syarat}', [Warga\DraftController::class, 'uploadFile'])->where('syarat', '.*')->name('draft.upload');
    Route::delete('/draft/file', [Warga\DraftController::class, 'deleteFile'])->name('draft.delete');
    Route::get('/draft/preview', [Warga\DraftController::class, 'previewFile'])->name('draft.preview');
});

// ---------- Warga ----------
Route::prefix('warga')->middleware(['peran:warga', 'auth.session'])->group(function () {
    Route::get('/', [Warga\DasborController::class, 'index']);
    Route::get('/profil', [Warga\ProfilController::class, 'form']);
    Route::post('/profil', [Warga\ProfilController::class, 'simpan'])->middleware('throttle:kirim-form');
    Route::get('/ajukan', [Warga\AjukanController::class, 'form']);
    Route::post('/ajukan', [Warga\AjukanController::class, 'simpan'])->middleware('throttle:kirim-form');
    Route::get('/pengajuan', [Warga\PengajuanController::class, 'index']);
    Route::get('/detail', [Warga\PengajuanController::class, 'detail']);
});

// ---------- Ketua RT & Ketua RW ----------
Route::prefix('rtrw')->middleware(['peran:rtrw', 'auth.session'])->group(function () {
    Route::get('/', [RtRw\DasborController::class, 'index']);
    Route::get('/warga', [RtRw\WargaController::class, 'index']);
    Route::get('/warga/form', [RtRw\WargaController::class, 'form']);
    Route::post('/warga/form', [RtRw\WargaController::class, 'simpan'])->middleware('throttle:kirim-form');
    Route::get('/warga/detail', [RtRw\WargaController::class, 'detail']);
    Route::get('/ajukan', [RtRw\AjukanController::class, 'form']);
    Route::post('/ajukan', [RtRw\AjukanController::class, 'simpan'])->middleware('throttle:kirim-form');
    Route::get('/pengajuan', [RtRw\PengajuanController::class, 'index']);
    Route::get('/detail', [RtRw\PengajuanController::class, 'detail']);
    Route::get('/laporan', [RtRw\LaporanController::class, 'index']);
    Route::get('/laporan/export', [RtRw\LaporanController::class, 'export']);
    Route::get('/laporan/export-word', [RtRw\LaporanController::class, 'exportWord']);
    Route::get('/profil', [RtRw\ProfilController::class, 'form']);
    Route::post('/profil', [RtRw\ProfilController::class, 'simpan'])->middleware('throttle:kirim-form');
});

// ---------- Pegawai & admin ----------
Route::prefix('pegawai')->middleware(['peran:pegawai', 'auth.session'])->group(function () {
    Route::get('/', [Pegawai\DasborController::class, 'index']);
    Route::get('/pengajuan', [Pegawai\PengajuanController::class, 'index']);
    Route::get('/periksa', [Pegawai\PengajuanController::class, 'periksa']);
    Route::post('/periksa', [Pegawai\PengajuanController::class, 'aksi'])->middleware('throttle:kirim-form');
    Route::get('/cetak', [Pegawai\PengajuanController::class, 'cetak']);
    Route::get('/laporan', [Pegawai\LaporanController::class, 'index']);
    Route::get('/laporan/export', [Pegawai\LaporanController::class, 'export']);
    Route::get('/laporan/export-word', [Pegawai\LaporanController::class, 'exportWord']);
    Route::get('/berita', [Pegawai\BeritaController::class, 'index']);
    Route::post('/berita', [Pegawai\BeritaController::class, 'aksi']);
    Route::get('/berita-form', [Pegawai\BeritaController::class, 'form']);
    Route::post('/berita/video-upload', [Pegawai\BeritaController::class, 'siapkanVideo'])->middleware('throttle:kirim-form');
    Route::post('/berita-form', [Pegawai\BeritaController::class, 'simpan'])->middleware('throttle:kirim-form');
    // Admin only routes
    Route::middleware('peran:admin')->group(function () {
        Route::get('/layanan', [Pegawai\LayananController::class, 'index']);
        Route::post('/layanan', [Pegawai\LayananController::class, 'aksi']);
        Route::get('/layanan-form', [Pegawai\LayananController::class, 'form']);
        Route::post('/layanan-form', [Pegawai\LayananController::class, 'simpan']);
        Route::get('/struktur', [Pegawai\StrukturController::class, 'index']);
        Route::post('/struktur', [Pegawai\StrukturController::class, 'simpan'])->middleware('throttle:kirim-form');
        Route::get('/akun', [Pegawai\AkunController::class, 'index']);
        Route::post('/akun', [Pegawai\AkunController::class, 'aksi'])->middleware('throttle:kirim-form');
    });
});

// ---------- Alamat lama (*.php) -> alamat baru ----------
Route::get('/{lama}.php', function (Request $request, string $lama) {
    $baru = match ($lama) {
        'index'         => '',
        'warga/index'   => 'warga',
        'pegawai/index' => 'pegawai',
        default         => $lama,
    };
    $qs = $request->getQueryString();
    return redirect(url($baru) . ($qs ? '?' . $qs : ''), 301);
})->where('lama', '(index|berita|login|daftar|lupa-password|reset-password|ubah-password|notifikasi|berkas|google-login'
    . '|warga/(index|profil|ajukan|pengajuan|detail)'
    . '|pegawai/(index|pengajuan|periksa|cetak|berita|berita-form|layanan|layanan-form|struktur|akun))');
?>
