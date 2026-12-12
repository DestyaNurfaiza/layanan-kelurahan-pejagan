<?php

use App\Support\DataLayanan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pelayanan per seksi + daftar 21 surat Kelurahan Pejagan.
 *
 * AMAN untuk database yang sudah berisi data:
 *  - kolom baru hanya ditambahkan kalau belum ada,
 *  - surat baru hanya ditambahkan kalau slug-nya belum ada (tidak menimpa),
 *  - layanan lama hanya diberi seksi kalau seksinya masih kosong,
 *  - layanan ahli waris lama hanya diperbarui kalau isinya belum pernah diubah admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        $kolom = [
            'seksi'      => fn (Blueprint $t) => $t->string('seksi', 20)->nullable(),
            'jenis'      => fn (Blueprint $t) => $t->string('jenis', 20)->default('keterangan'),
            'mengetahui' => fn (Blueprint $t) => $t->string('mengetahui', 100)->nullable(),
        ];
        foreach ($kolom as $nama => $buat) {
            if (!Schema::hasColumn('layanan', $nama)) {
                Schema::table('layanan', fn (Blueprint $t) => $buat($t));
            }
        }

        DataLayanan::terapkan();
    }

    /** Sengaja tidak menghapus apa pun (data pengajuan bisa sudah memakai layanan ini). */
    public function down(): void
    {
        //
    }
};
