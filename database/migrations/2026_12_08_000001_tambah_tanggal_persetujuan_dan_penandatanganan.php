<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan', function (Blueprint $t) {
            if (! Schema::hasColumn('pengajuan', 'disetujui_at')) {
                $t->dateTime('disetujui_at')->nullable()->after('diajukan_at');
            }
            if (! Schema::hasColumn('pengajuan', 'ditandatangani_at')) {
                $t->dateTime('ditandatangani_at')->nullable()->after('disetujui_at');
            }
            if (! Schema::hasColumn('pengajuan', 'siap_diambil_at')) {
                $t->dateTime('siap_diambil_at')->nullable()->after('ditandatangani_at');
            }
            if (! Schema::hasColumn('pengajuan', 'ditolak_at')) {
                $t->dateTime('ditolak_at')->nullable()->after('selesai_at');
            }
        });

        // Index untuk mempercepat filter tanggal
        foreach ([
            ['pengajuan_diajukan_at_idx', 'diajukan_at'],
            ['pengajuan_disetujui_at_idx', 'disetujui_at'],
            ['pengajuan_tanggal_surat_idx', 'tanggal_surat'],
            ['pengajuan_selesai_at_idx', 'selesai_at'],
        ] as [$idxName, $col]) {
            try {
                Schema::table('pengajuan', fn (Blueprint $t) => $t->index($col, $idxName));
            } catch (\Throwable) {
                // abaikan jika index sudah ada
            }
        }

        // Backfill data lama dari pengajuan_log secara aman (tanpa mengarang tanggal)
        DB::table('pengajuan')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                $update = [];

                if ($row->disetujui_at === null) {
                    $logSetuju = DB::table('pengajuan_log')
                        ->where('pengajuan_id', $row->id)
                        ->where('status', 'menunggu_ttd')
                        ->orderByDesc('id')
                        ->value('created_at');
                    if ($logSetuju) {
                        $update['disetujui_at'] = $logSetuju;
                    }
                }

                if ($row->ditandatangani_at === null || $row->siap_diambil_at === null) {
                    $logSiap = DB::table('pengajuan_log')
                        ->where('pengajuan_id', $row->id)
                        ->where('status', 'siap_diambil')
                        ->orderByDesc('id')
                        ->value('created_at');
                    if ($logSiap) {
                        if ($row->ditandatangani_at === null) $update['ditandatangani_at'] = $logSiap;
                        if ($row->siap_diambil_at === null) $update['siap_diambil_at'] = $logSiap;
                    }
                }

                if ($row->ditolak_at === null && $row->status === 'ditolak') {
                    $logTolak = DB::table('pengajuan_log')
                        ->where('pengajuan_id', $row->id)
                        ->where('status', 'ditolak')
                        ->orderByDesc('id')
                        ->value('created_at');
                    if ($logTolak) {
                        $update['ditolak_at'] = $logTolak;
                    }
                }

                if ($update !== []) {
                    DB::table('pengajuan')->where('id', $row->id)->update($update);
                }
            }
        });
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom agar data historis tetap aman
    }
};
