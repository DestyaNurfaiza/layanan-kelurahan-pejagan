<?php

use App\Support\DataLayanan;
use Illuminate\Database\Migrations\Migration;

/**
 * Tambahan: formulir online KTP, akta, mutasi pajak, ijin praktek; tanda tangan Danramil
 * pada ijin keramaian; format domisili usaha (Nama PT + jabatan pemohon).
 * Aman diulang dan tidak menimpa layanan yang sudah diubah admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        DataLayanan::terapkan();
    }

    public function down(): void
    {
        //
    }
};
