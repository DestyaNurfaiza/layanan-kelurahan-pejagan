<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Draft extends Model
{
    protected $table = 'drafts';

    protected $fillable = [
        'user_id',
        'pemohon_id',
        'layanan_id',
        'pengajuan_id',
        'scope_key',
        'data',
        'files',
        'expires_at',
    ];

    protected $casts = [
        'data' => 'array',
        'files' => 'array',
        'expires_at' => 'datetime',
    ];

    public static function makeScopeKey(int $userId, ?int $pemohonId, int $layananId, ?int $pengajuanId): string
    {
        $pemohon = $pemohonId ?: $userId;
        $pengajuan = $pengajuanId ?: 0;
        return "{$userId}:{$pemohon}:{$layananId}:{$pengajuan}";
    }

    public function user()
    {
        return $this->belongsTo(config('auth.providers.users.model'));
    }
}
