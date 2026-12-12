<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Pemeriksaan & penyimpanan file unggahan.
 *
 * Sama seperti versi lama:
 *  - ukuran dibatasi (UPLOAD_MAKS_MB),
 *  - jenis file diperiksa dari ISINYA (finfo), bukan dari nama/ekstensi,
 *  - gambar harus bisa dibaca sebagai gambar,
 *  - nama file diacak (tidak bisa ditebak dan tidak bisa menimpa file lain).
 *
 * Tambahan keamanan:
 *  - PDF wajib diawali tanda tangan "%PDF-",
 *  - file yang menyelipkan kode PHP/skrip (file "polyglot", mis. gambar berisi <?php) ditolak,
 *  - gambar publik (berita/struktur) digambar ulang dengan GD sehingga kode tersembunyi
 *    dan metadata (lokasi GPS, dsb.) ikut terbuang,
 *  - nama asli file dibersihkan dari karakter kontrol & path.
 */
class Unggahan
{
    /** @return array{nama_file:string,nama_asli:string,mime:string,ukuran:int} */
    public static function simpan(?UploadedFile $f, string $folderTujuan, array $mimeBoleh, bool $prosesUlangGambar): array
    {
        if (!$f) throw new RuntimeException('File tidak ditemukan.');
        $namaAsli = self::bersihkanNama($f->getClientOriginalName());

        if (!$f->isValid()) {
            throw new RuntimeException(in_array($f->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Ukuran file "' . $namaAsli . '" terlalu besar.' : 'File "' . $namaAsli . '" gagal diunggah. Coba lagi.');
        }
        $maks = (int) config('kelurahan.upload_maks_mb', 2);
        $ukuran = (int) $f->getSize();
        if ($ukuran <= 0 || $ukuran > $maks * 1024 * 1024) {
            throw new RuntimeException('File "' . $namaAsli . '" lebih dari ' . $maks . ' MB.');
        }

        $tmp  = $f->getRealPath();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset($mimeBoleh[$mime])) {
            throw new RuntimeException('File "' . $namaAsli . '" harus berformat ' . strtoupper(implode(', ', array_unique($mimeBoleh))) . '.');
        }
        if (str_starts_with($mime, 'image/') && !@getimagesize($tmp)) {
            throw new RuntimeException('File "' . $namaAsli . '" bukan gambar yang valid.');
        }

        $isi = (string) file_get_contents($tmp);
        if ($mime === 'application/pdf' && !str_starts_with($isi, '%PDF-')) {
            throw new RuntimeException('File "' . $namaAsli . '" bukan PDF yang valid.');
        }
        if (self::adaKodeBerbahaya($isi, $mime)) {
            catat_keamanan('Unggahan berbahaya ditolak', ['nama' => $namaAsli, 'mime' => $mime]);
            throw new RuntimeException('File "' . $namaAsli . '" ditolak karena berisi kode yang tidak diizinkan.');
        }

        if (!is_dir($folderTujuan) && !mkdir($folderTujuan, 0775, true) && !is_dir($folderTujuan)) {
            throw new RuntimeException('Folder penyimpanan tidak bisa dibuat.');
        }
        $namaBaru = bin2hex(random_bytes(16)) . '.' . $mimeBoleh[$mime];
        $tujuan = rtrim($folderTujuan, '/\\') . DIRECTORY_SEPARATOR . $namaBaru;

        if ($prosesUlangGambar && self::gambarUlang($tmp, $tujuan, $mime)) {
            $ukuran = (int) filesize($tujuan);
        } else {
            try {
                $f->move($folderTujuan, $namaBaru);
            } catch (\Throwable) {
                throw new RuntimeException('File "' . $namaAsli . '" gagal disimpan.');
            }
        }
        @chmod($tujuan, 0644);

        return ['nama_file' => $namaBaru, 'nama_asli' => $namaAsli, 'mime' => $mime, 'ukuran' => $ukuran];
    }

    /** Nama asli hanya untuk ditampilkan: buang path, karakter kontrol, dan batasi panjang. */
    public static function bersihkanNama(string $nama): string
    {
        $nama = basename(str_replace('\\', '/', $nama));
        $nama = preg_replace('/[\x00-\x1F\x7F"<>]/u', '', $nama) ?? '';
        $nama = trim($nama);
        return mb_substr($nama !== '' ? $nama : 'berkas', 0, 200);
    }

    /** Deteksi kode PHP / skrip yang diselipkan ke dalam file. */
    private static function adaKodeBerbahaya(string $isi, string $mime): bool
    {
        // Pola dibuat cukup panjang supaya data biner gambar/PDF biasa tidak salah terdeteksi.
        if (preg_match('/<\?php/i', $isi)) return true;
        if (str_starts_with($mime, 'image/') && preg_match('/<script[\s>]/i', $isi)) return true;
        return false;
    }

    /** Gambar ulang dengan GD (membuang payload tersembunyi & metadata EXIF). */
    private static function gambarUlang(string $sumber, string $tujuan, string $mime): bool
    {
        if (!function_exists('imagecreatefromstring')) return false;
        $img = @imagecreatefromstring((string) file_get_contents($sumber));
        if (!$img) throw new RuntimeException('Gambar tidak bisa dibaca.');
        try {
            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($img, false);
                imagesavealpha($img, true);
            }
            return match ($mime) {
                'image/jpeg' => imagejpeg($img, $tujuan, 90),
                'image/png'  => imagepng($img, $tujuan, 6),
                'image/webp' => function_exists('imagewebp') ? imagewebp($img, $tujuan, 90) : false,
                default      => false,
            };
        } finally {
            imagedestroy($img);
        }
    }
}
