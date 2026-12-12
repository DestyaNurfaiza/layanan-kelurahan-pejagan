<?php

namespace App\Services;

use App\Support\Unggahan;
use Illuminate\Http\UploadedFile;

class BerkasService
{
    public function folderBerkas(): string
    {
        return storage_path('app/private/berkas');
    }

    public function simpanBerkasPersyaratan(?UploadedFile $f): array
    {
        $sub = date('Y/m');
        $hasil = Unggahan::simpan($f, $this->folderBerkas() . '/' . $sub, MIME_BERKAS, false);
        $hasil['path'] = $sub . '/' . $hasil['nama_file'];
        return $hasil;
    }

    public function hapusBerkasPersyaratan(?string $path): void
    {
        if (!$path) return;
        $folder = realpath($this->folderBerkas());
        $file = realpath($this->folderBerkas() . '/' . $path);
        if ($folder && $file && str_starts_with($file, $folder . DIRECTORY_SEPARATOR) && is_file($file)) {
            @unlink($file);
        }
    }

    public function simpanGambarPublik(?UploadedFile $f, string $sub): string
    {
        $hasil = Unggahan::simpan($f, public_path('assets/img/upload/' . $sub), MIME_GAMBAR, true);
        return 'assets/img/upload/' . $sub . '/' . $hasil['nama_file'];
    }

    public function hapusGambarPublik(?string $path): void
    {
        if ($path && str_starts_with($path, 'assets/img/upload/') && !str_contains($path, '..')) {
            $file = public_path($path);
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}
