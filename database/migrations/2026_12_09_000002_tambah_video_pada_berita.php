<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('berita', function (Blueprint $table) {
            $table->string('video_url', 255)->nullable();
            $table->string('video_file', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('berita', function (Blueprint $table) {
            $table->dropColumn(['video_url', 'video_file']);
        });
    }
};
