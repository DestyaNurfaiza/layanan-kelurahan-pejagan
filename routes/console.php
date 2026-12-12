<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use App\Services\SupabaseStorageService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('supabase:prepare', function () {
    if (DB::getDriverName() !== 'pgsql') {
        $this->error('Perintah ini hanya untuk database PostgreSQL Supabase.');
        return 1;
    }
    $schema = (string) config('database.connections.pgsql.search_path');
    if (!preg_match('/^[a-z_][a-z0-9_]*$/', $schema) || in_array($schema, ['public', 'auth', 'storage'], true)) {
        $this->error('Gunakan schema privat, misalnya DB_SCHEMA=kelurahan.');
        return 1;
    }
    DB::statement('CREATE SCHEMA IF NOT EXISTS "'.$schema.'"');
    if ($this->call('migrate', ['--force' => true]) !== 0) return 1;
    if ($this->call('db:seed', ['--force' => true]) !== 0) return 1;

    $storage = app(SupabaseStorageService::class);
    if (!$storage->aktif()) {
        $this->error('Aktifkan SUPABASE_STORAGE_ENABLED sebelum menyiapkan bucket.');
        return 1;
    }
    $storage->siapkanBucket(config('services.supabase.private_bucket'), false);
    $storage->siapkanBucket(config('services.supabase.public_bucket'), true);
    $this->info('Database, sesi, cache, dan bucket Supabase siap.');
    return 0;
})->purpose('Menyiapkan schema privat dan penyimpanan Supabase untuk deployment');
