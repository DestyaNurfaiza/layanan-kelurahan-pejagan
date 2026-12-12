<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. Perluas role users & izinkan email NULL untuk warga yang didata RT/RW
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('warga', 'rt', 'rw', 'pegawai', 'admin') NOT NULL DEFAULT 'warga'");
            DB::statement("ALTER TABLE users MODIFY COLUMN email VARCHAR(150) NULL");
        } else {
            Schema::table('users', function (Blueprint $t) {
                $t->string('role', 20)->default('warga')->change();
                $t->string('email', 150)->nullable()->change();
            });
        }

        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'no_kk')) {
                $t->char('no_kk', 16)->nullable()->after('nik');
            }
            if (! Schema::hasColumn('users', 'didaftarkan_oleh_id')) {
                $t->unsignedInteger('didaftarkan_oleh_id')->nullable()->after('rw');
            }
        });

        // Index wilayah & role
        try {
            Schema::table('users', function (Blueprint $t) {
                $t->index(['role', 'rw', 'rt'], 'users_role_wilayah_idx');
            });
        } catch (\Throwable) {
            // abaikan jika index sudah ada
        }

        // 2. Tambah kolom sumber pengajuan & wilayah pada tabel pengajuan
        Schema::table('pengajuan', function (Blueprint $t) {
            if (! Schema::hasColumn('pengajuan', 'diajukan_oleh_id')) {
                $t->unsignedInteger('diajukan_oleh_id')->nullable()->after('user_id');
                $t->index('diajukan_oleh_id', 'pengajuan_diajukan_oleh_idx');
                $t->foreign('diajukan_oleh_id', 'pengajuan_diajukan_oleh_fk')
                    ->references('id')->on('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('pengajuan', 'sumber_pengajuan')) {
                $t->string('sumber_pengajuan', 10)->default('mandiri')->after('diajukan_oleh_id');
            }
            if (! Schema::hasColumn('pengajuan', 'rt_pengajuan')) {
                $t->string('rt_pengajuan', 3)->nullable()->after('sumber_pengajuan');
            }
            if (! Schema::hasColumn('pengajuan', 'rw_pengajuan')) {
                $t->string('rw_pengajuan', 3)->nullable()->after('rt_pengajuan');
            }
        });

        try {
            Schema::table('pengajuan', function (Blueprint $t) {
                $t->index(['sumber_pengajuan', 'rw_pengajuan', 'rt_pengajuan'], 'pengajuan_sumber_wilayah_idx');
            });
        } catch (\Throwable) {
            // abaikan jika index sudah ada
        }

        // Backfill pengajuan lama sebagai pengajuan mandiri
        DB::table('pengajuan')->whereNull('diajukan_oleh_id')->update([
            'diajukan_oleh_id' => DB::raw('user_id'),
            'sumber_pengajuan' => 'mandiri',
        ]);

        // Backfill rt_pengajuan & rw_pengajuan dari data_pemohon jika masih kosong
        DB::table('pengajuan')
            ->whereNull('rt_pengajuan')
            ->orderBy('id')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $pemohon = json_decode((string) $row->data_pemohon, true);
                    if (is_array($pemohon)) {
                        $rt = isset($pemohon['rt']) && $pemohon['rt'] !== '' ? str_pad(substr(preg_replace('/\D/', '', (string) $pemohon['rt']), 0, 3), 3, '0', STR_PAD_LEFT) : null;
                        $rw = isset($pemohon['rw']) && $pemohon['rw'] !== '' ? str_pad(substr(preg_replace('/\D/', '', (string) $pemohon['rw']), 0, 3), 3, '0', STR_PAD_LEFT) : null;
                        if ($rt || $rw) {
                            DB::table('pengajuan')->where('id', $row->id)->update([
                                'rt_pengajuan' => $rt !== '000' ? $rt : null,
                                'rw_pengajuan' => $rw !== '000' ? $rw : null,
                            ]);
                        }
                    }
                }
            });

        // 3. Perbarui tabel drafts agar mendukung pemohon_id (RT/RW) dan scope_key unik
        if (Schema::hasTable('drafts')) {
            Schema::table('drafts', function (Blueprint $t) {
                if (! Schema::hasColumn('drafts', 'pemohon_id')) {
                    $t->unsignedBigInteger('pemohon_id')->nullable()->after('user_id');
                }
                if (! Schema::hasColumn('drafts', 'scope_key')) {
                    $t->string('scope_key', 100)->nullable()->unique()->after('pengajuan_id');
                }
            });

            // Isi scope_key untuk draft yang sudah ada
            DB::table('drafts')->whereNull('scope_key')->orderBy('id')->chunkById(100, function ($rows) {
                foreach ($rows as $r) {
                    $pemohon = $r->pemohon_id ?: $r->user_id;
                    $pengajuan = $r->pengajuan_id ?: 0;
                    DB::table('drafts')->where('id', $r->id)->update([
                        'pemohon_id' => $pemohon,
                        'scope_key'  => "{$r->user_id}:{$pemohon}:{$r->layanan_id}:{$pengajuan}",
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom/tabel agar data lama tetap aman
    }
};
