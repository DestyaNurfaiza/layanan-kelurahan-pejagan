<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pejabat', function (Blueprint $t) {
            if (! Schema::hasColumn('pejabat', 'pangkat')) {
                $t->string('pangkat', 60)->nullable()->after('nip');
            }
            if (! Schema::hasColumn('pejabat', 'golongan')) {
                $t->string('golongan', 20)->nullable()->after('pangkat');
            }
            if (! Schema::hasColumn('pejabat', 'status_kepegawaian')) {
                $t->string('status_kepegawaian', 20)->default('PNS')->after('golongan');
            }
            if (! Schema::hasColumn('pejabat', 'unit_kerja')) {
                $t->string('unit_kerja', 60)->nullable()->after('status_kepegawaian');
            }
            if (! Schema::hasColumn('pejabat', 'aktif')) {
                $t->boolean('aktif')->default(true)->after('urutan');
            }
            if (! Schema::hasColumn('pejabat', 'catatan_verifikasi')) {
                $t->string('catatan_verifikasi', 255)->nullable()->after('aktif');
            }
        });

        if (! Schema::hasTable('pejabat_jabatan')) {
            Schema::create('pejabat_jabatan', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('pejabat_id');
                $t->string('jabatan', 100);
                $t->string('unit_kerja', 60);
                $t->tinyInteger('tingkat')->default(4); // 1=Lurah, 2=Sekretaris, 3=Kasi, 4=Staf
                $t->boolean('is_utama')->default(true);
                $t->boolean('is_plt')->default(false);
                $t->boolean('perlu_konfirmasi')->default(false);
                $t->integer('urutan')->default(0);
                $t->boolean('aktif')->default(true);
                $t->dateTime('created_at');
                $t->dateTime('updated_at');

                $t->index(['tingkat', 'unit_kerja', 'urutan'], 'pejabat_jabatan_hierarki_idx');
                $t->foreign('pejabat_id', 'pejabat_jabatan_pejabat_fk')
                    ->references('id')->on('pejabat')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus data agar riwayat & struktur tetap aman
    }
};
