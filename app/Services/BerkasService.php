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
        $cloud = app(SupabaseStorageService::class);
        if ($cloud->aktif()) {
            $file = $this->folderBerkas().'/'.$hasil['path'];
            try {
                $cloud->simpan(config('services.supabase.private_bucket'), $hasil['path'], $file, $hasil['mime']);
            } finally {
                @unlink($file);
            }
        }
        return $hasil;
    }

    public function hapusBerkasPersyaratan(?string $path): void
    {
        if (!$path) return;
        $cloud = app(SupabaseStorageService::class);
        if ($cloud->aktif()) {
            $cloud->hapus(config('services.supabase.private_bucket'), $path);
            return;
        }
        $folder = realpath($this->folderBerkas());
        $file = realpath($this->folderBerkas() . '/' . $path);
        if ($folder && $file && str_starts_with($file, $folder . DIRECTORY_SEPARATOR) && is_file($file)) {
            @unlink($file);
        }
    }

    public function simpanGambarPublik(?UploadedFile $f, string $sub): string
    {
        if (!in_array($sub, ['berita', 'struktur'], true)) {
            throw new \RuntimeException('Jenis gambar tidak valid.');
        }
        $cloud = app(SupabaseStorageService::class);
        if ($cloud->aktif()) {
            $folder = storage_path('app/private/gambar/'.$sub);
            $hasil = Unggahan::simpan($f, $folder, MIME_GAMBAR, true);
            $file = $folder.'/'.$hasil['nama_file'];
            $path = $sub.'/'.$hasil['nama_file'];
            try {
                $cloud->simpan(config('services.supabase.public_bucket'), $path, $file, $hasil['mime']);
            } finally {
                @unlink($file);
            }

            return $cloud->urlPublik($path);
        }
        $hasil = Unggahan::simpan($f, public_path('assets/img/upload/' . $sub), MIME_GAMBAR, true);
        return 'assets/img/upload/' . $sub . '/' . $hasil['nama_file'];
    }

    public function hapusGambarPublik(?string $path): void
    {
        $cloud = app(SupabaseStorageService::class);
        if ($cloud->aktif() && ($remotePath = $cloud->pathDariUrlPublik($path)) !== null) {
            $cloud->hapus(config('services.supabase.public_bucket'), $remotePath);
            return;
        }
        if ($path && str_starts_with($path, 'assets/img/upload/') && !str_contains($path, '..')) {
            $file = public_path($path);
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}
