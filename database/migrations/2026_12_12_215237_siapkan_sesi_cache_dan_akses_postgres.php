<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->unsignedInteger('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
        if (!Schema::hasTable('cache')) {
            Schema::create('cache', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->mediumText('value');
                $table->integer('expiration')->index();
            });
        }
        if (!Schema::hasTable('cache_locks')) {
            Schema::create('cache_locks', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->string('owner');
                $table->integer('expiration');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            // Laravel/Postgres mempertahankan CHECK enum lama setelah kolom diubah menjadi varchar.
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('warga', 'rt', 'rw', 'pegawai', 'admin'))");

            // Akses data dilakukan backend Laravel, bukan Data API anonim Supabase.
            $schema = DB::selectOne('select current_schema() as name')->name;
            foreach (DB::select('select tablename from pg_tables where schemaname = ?', [$schema]) as $table) {
                $identifier = '"'.str_replace('"', '""', $schema).'"."'.str_replace('"', '""', $table->tablename).'"';
                DB::statement('ALTER TABLE '.$identifier.' ENABLE ROW LEVEL SECURITY');
            }
            foreach (['anon', 'authenticated'] as $role) {
                if (DB::selectOne('select 1 from pg_roles where rolname = ?', [$role])) {
                    DB::statement('REVOKE ALL ON SCHEMA "'.str_replace('"', '""', $schema).'" FROM "'.$role.'"');
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak menghapus sesi/cache atau mengubah izin data saat rollback.
    }
};
