<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SupabaseStorageService
{
    public function aktif(): bool
    {
        return (bool) config('services.supabase.storage_enabled');
    }

    private function client(): PendingRequest
    {
        $key = (string) config('services.supabase.secret_key');
        $url = (string) config('services.supabase.url');
        if ($key === '' || !str_starts_with($url, 'https://')) {
            throw new RuntimeException('Penyimpanan online belum dikonfigurasi.');
        }

        $headers = ['apikey' => $key];
        // Kunci secret baru memakai apikey; service_role lama juga memerlukan Bearer JWT.
        if (!str_starts_with($key, 'sb_secret_')) $headers['Authorization'] = 'Bearer '.$key;

        return Http::baseUrl(rtrim($url, '/').'/storage/v1')->withHeaders($headers)->timeout(20);
    }

    private function objectPath(string $bucket, string $path): string
    {
        if ($path === '' || str_contains($path, '..') || str_contains($path, '\\') || str_starts_with($path, '/')) {
            throw new RuntimeException('Alamat berkas tidak valid.');
        }

        return rawurlencode($bucket).'/'.implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    public function simpan(string $bucket, string $path, string $file, string $mime): void
    {
        $response = $this->client()->withBody((string) file_get_contents($file), $mime)
            ->post('/object/'.$this->objectPath($bucket, $path));
        if (!$response->successful()) throw new RuntimeException('Berkas gagal disimpan ke penyimpanan online.');
    }

    public function siapkanBucket(string $bucket, bool $public): void
    {
        $settings = [
            'public' => $public,
            'file_size_limit' => ($public ? 20 : (int) config('kelurahan.upload_maks_mb', 2)) * 1024 * 1024,
            'allowed_mime_types' => $public ? [...array_keys(MIME_GAMBAR), 'video/mp4'] : array_keys(MIME_BERKAS),
        ];
        $existing = $this->client()->get('/bucket/'.rawurlencode($bucket));
        if ($existing->successful()) {
            if ((bool) $existing->json('public') !== $public) {
                throw new RuntimeException('Hak akses bucket penyimpanan tidak sesuai.');
            }
            if (!$this->client()->put('/bucket/'.rawurlencode($bucket), $settings)->successful()) {
                throw new RuntimeException('Batas penyimpanan belum dapat diperbarui.');
            }
            return;
        }
        if (!in_array($existing->status(), [400, 404], true)) {
            throw new RuntimeException('Konfigurasi bucket belum dapat diperiksa.');
        }
        $response = $this->client()->post('/bucket', [
            'id' => $bucket, 'name' => $bucket, ...$settings,
        ]);
        if (!$response->successful()) throw new RuntimeException('Bucket penyimpanan gagal dibuat.');
    }

    public function bacaPrivat(string $path): ?string
    {
        $response = $this->client()->get('/object/'.$this->objectPath(
            config('services.supabase.private_bucket'), $path
        ));
        if ($response->status() === 404 || ($response->status() === 400 && in_array($response->json('statusCode'), ['404', 404], true))) {
            return null;
        }
        if (!$response->successful()) throw new RuntimeException('Berkas online belum dapat diakses. Coba lagi nanti.');

        return $response->body();
    }

    public function infoPrivat(string $path): ?array
    {
        return $this->info(config('services.supabase.private_bucket'), $path);
    }

    public function info(string $bucket, string $path): ?array
    {
        $response = $this->client()->get('/object/info/'.$this->objectPath($bucket, $path));
        if (in_array($response->status(), [400, 404], true)
            && in_array($response->json('statusCode'), [null, '404', 404], true)) return null;
        if (!$response->successful()) throw new RuntimeException('Berkas online belum dapat diperiksa. Coba lagi nanti.');
        return $response->json();
    }

    public function tautanUnggahVideo(string $path): string
    {
        $response = $this->client()->post('/object/upload/sign/'.$this->objectPath(config('services.supabase.public_bucket'), $path), []);
        if (!$response->successful() || !is_string($response->json('url'))) throw new RuntimeException('Unggahan video belum dapat disiapkan.');
        return rtrim(config('services.supabase.url'), '/').'/storage/v1'.$response->json('url');
    }

    public function periksaVideo(string $path, int $size): void
    {
        $bucket = config('services.supabase.public_bucket');
        $info = $this->info($bucket, $path);
        $meta = $info['metadata'] ?? [];
        if (!$info || (int) ($meta['size'] ?? $info['size'] ?? 0) !== $size || $size < 12 || $size > 20 * 1024 * 1024
            || ($meta['mimetype'] ?? $info['content_type'] ?? $info['contentType'] ?? '') !== 'video/mp4') {
            throw new RuntimeException('Video belum selesai diunggah atau formatnya tidak valid.');
        }
        $response = $this->client()->withHeaders(['Range' => 'bytes=0-4095'])->get('/object/'.$this->objectPath($bucket, $path));
        if (!$response->successful() || (new \finfo(FILEINFO_MIME_TYPE))->buffer($response->body()) !== 'video/mp4') {
            $this->hapus($bucket, $path);
            throw new RuntimeException('Isi video harus berupa MP4 yang valid.');
        }
    }

    public function hapus(string $bucket, string $path): void
    {
        $this->objectPath($bucket, $path);
        $response = $this->client()->delete('/object/'.rawurlencode($bucket), ['prefixes' => [$path]]);
        if (!$response->successful()) throw new RuntimeException('Berkas online gagal dihapus.');
    }

    public function urlPublik(string $path): string
    {
        return rtrim((string) config('services.supabase.url'), '/').'/storage/v1/object/public/'
            .$this->objectPath(config('services.supabase.public_bucket'), $path);
    }

    public function pathDariUrlPublik(?string $url): ?string
    {
        if (!$url || !$this->aktif()) return null;
        $prefix = rtrim((string) config('services.supabase.url'), '/').'/storage/v1/object/public/'
            .rawurlencode((string) config('services.supabase.public_bucket')).'/';
        if (!str_starts_with($url, $prefix)) return null;
        $path = rawurldecode(substr($url, strlen($prefix)));
        $this->objectPath(config('services.supabase.public_bucket'), $path);

        return $path;
    }
}
