<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur database SAMA PERSIS dengan database.sql versi lama.
 *
 * AMAN untuk database lama: setiap tabel dan kolom hanya dibuat kalau belum ada,
 * jadi data warga, pengajuan, berita, dll. tidak tersentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------
        // 1. Akun (warga, pegawai, admin) + data profil warga
        // ------------------------------------------------------------------
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $t) {
                $t->increments('id');
                $t->string('nama', 100);
                $t->string('email', 150)->unique();
                $t->string('password_hash', 255)->nullable();
                $t->string('google_id', 64)->nullable()->unique();
                $t->enum('role', ['warga', 'pegawai', 'admin'])->default('warga');
                $t->char('nik', 16)->nullable()->unique();
                $t->string('foto', 255)->nullable();
                $t->boolean('is_active')->default(true);
                $t->integer('failed_attempts')->default(0);
                $t->dateTime('locked_until')->nullable();
                $t->dateTime('last_login_at')->nullable();
                $t->dateTime('created_at');
                $t->dateTime('updated_at');
            });
        }

        // Kolom profil (ditambahkan kalau belum ada, untuk database dari tahap 1)
        $profil = [
            'no_hp'           => fn (Blueprint $t) => $t->string('no_hp', 20)->nullable(),
            'tempat_lahir'    => fn (Blueprint $t) => $t->string('tempat_lahir', 60)->nullable(),
            'tanggal_lahir'   => fn (Blueprint $t) => $t->date('tanggal_lahir')->nullable(),
            'jenis_kelamin'   => fn (Blueprint $t) => $t->string('jenis_kelamin', 12)->nullable(),
            'agama'           => fn (Blueprint $t) => $t->string('agama', 20)->nullable(),
            'status_kawin'    => fn (Blueprint $t) => $t->string('status_kawin', 20)->nullable(),
            'pekerjaan'       => fn (Blueprint $t) => $t->string('pekerjaan', 60)->nullable(),
            'kewarganegaraan' => fn (Blueprint $t) => $t->string('kewarganegaraan', 10)->nullable()->default('WNI'),
            'alamat'          => fn (Blueprint $t) => $t->string('alamat', 255)->nullable(),
            'rt'              => fn (Blueprint $t) => $t->string('rt', 3)->nullable(),
            'rw'              => fn (Blueprint $t) => $t->string('rw', 3)->nullable(),
        ];
        foreach ($profil as $kolom => $buat) {
            if (! Schema::hasColumn('users', $kolom)) {
                Schema::table('users', fn (Blueprint $t) => $buat($t));
            }
        }

        if (! Schema::hasTable('password_resets')) {
            Schema::create('password_resets', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('user_id');
                $t->char('token_hash', 64)->index();
                $t->dateTime('expires_at');
                $t->dateTime('used_at')->nullable();
                $t->dateTime('created_at');
                $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        // ------------------------------------------------------------------
        // 2. Jenis layanan surat (dikelola admin)
        // ------------------------------------------------------------------
        if (! Schema::hasTable('layanan')) {
            Schema::create('layanan', function (Blueprint $t) {
                $t->increments('id');
                $t->string('slug', 60)->unique();
                $t->string('nama', 120);
                $t->string('ringkas', 255)->default('');
                $t->string('ikon', 400)->default('');
                $t->string('kode_surat', 20)->default('470');
                $t->text('syarat');
                $t->text('isian');
                $t->text('template');
                $t->boolean('aktif')->default(true);
                $t->integer('urutan')->default(0);
                $t->dateTime('created_at');
                $t->dateTime('updated_at');
            });
        }

        // ------------------------------------------------------------------
        // 3. Pengajuan surat + berkas + riwayat status
        // ------------------------------------------------------------------
        if (! Schema::hasTable('pengajuan')) {
            Schema::create('pengajuan', function (Blueprint $t) {
                $t->increments('id');
                $t->string('kode', 20)->unique();
                $t->unsignedInteger('user_id')->index();
                $t->unsignedInteger('layanan_id');
                $t->string('status', 20)->default('diajukan')->index();
                $t->string('keperluan', 255);
                $t->text('data_pemohon');
                $t->text('data_isian');
                $t->text('catatan')->nullable();
                $t->string('nomor_surat', 60)->nullable();
                $t->date('tanggal_surat')->nullable();
                $t->unsignedInteger('petugas_id')->nullable();
                $t->dateTime('diajukan_at');
                $t->dateTime('updated_at');
                $t->dateTime('selesai_at')->nullable();
                $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $t->foreign('layanan_id')->references('id')->on('layanan');
            });
        }

        if (! Schema::hasTable('pengajuan_berkas')) {
            Schema::create('pengajuan_berkas', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('pengajuan_id')->index();
                $t->string('syarat', 255);
                $t->string('file_path', 255);
                $t->string('nama_asli', 255);
                $t->string('mime', 60);
                $t->unsignedInteger('ukuran');
                $t->dateTime('created_at');
                $t->foreign('pengajuan_id')->references('id')->on('pengajuan')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('pengajuan_log')) {
            Schema::create('pengajuan_log', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('pengajuan_id')->index();
                $t->string('status', 20);
                $t->text('catatan')->nullable();
                $t->unsignedInteger('oleh_id')->nullable();
                $t->dateTime('created_at');
                $t->foreign('pengajuan_id')->references('id')->on('pengajuan')->cascadeOnDelete();
            });
        }

        // ------------------------------------------------------------------
        // 4. Berita & kegiatan, struktur organisasi
        // ------------------------------------------------------------------
        if (! Schema::hasTable('berita')) {
            Schema::create('berita', function (Blueprint $t) {
                $t->increments('id');
                $t->string('judul', 200);
                $t->string('kategori', 20)->default('Berita');
                $t->date('tanggal');
                $t->string('gambar', 255)->nullable();
                $t->string('ringkas', 300);
                $t->text('isi');
                $t->boolean('terbit')->default(true);
                $t->unsignedInteger('penulis_id')->nullable();
                $t->dateTime('created_at');
                $t->dateTime('updated_at');
                $t->index(['terbit', 'tanggal']);
            });
        }

        if (! Schema::hasTable('pejabat')) {
            Schema::create('pejabat', function (Blueprint $t) {
                $t->increments('id');
                $t->tinyInteger('tingkat')->default(3); // 1 = Lurah, 2 = Sekretaris, 3 = Kepala Seksi / staf
                $t->string('jabatan', 100);
                $t->string('nama', 100);
                $t->string('nip', 40)->default('');
                $t->string('foto', 255)->nullable();
                $t->integer('urutan')->default(0);
                $t->dateTime('created_at');
                $t->dateTime('updated_at');
            });
        }

        // ------------------------------------------------------------------
        // 5. Notifikasi di web (lonceng) untuk warga dan pegawai
        // ------------------------------------------------------------------
        if (! Schema::hasTable('notifikasi')) {
            Schema::create('notifikasi', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('user_id');
                $t->string('judul', 120);
                $t->string('pesan', 300);
                $t->string('tautan', 255)->nullable();
                $t->string('jenis', 20)->default('info'); // info, sukses, peringatan, bahaya
                $t->dateTime('dibaca_at')->nullable();
                $t->dateTime('created_at');
                $t->index(['user_id', 'dibaca_at']);
                $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    /**
     * Sengaja TIDAK menghapus tabel apa pun: tabel-tabel ini berisi data warga yang
     * mungkin sudah ada sebelum migrasi ke Laravel. Hapus manual lewat phpMyAdmin
     * kalau memang benar-benar ingin mengosongkan database.
     */
    public function down(): void
    {
        //
    }
};
