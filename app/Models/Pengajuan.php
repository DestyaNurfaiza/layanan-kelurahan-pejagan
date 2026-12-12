<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tabel "pengajuan" (struktur sama dengan versi lama). */
class Pengajuan extends Model
{
    protected $table = 'pengajuan';

    const CREATED_AT = 'diajukan_at';
    const UPDATED_AT = 'updated_at';

    // Semua kolom diisi secara eksplisit di kode (tidak pernah dari $request->all()).
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'data_pemohon' => 'array',
            'data_isian'   => 'array',
            'diajukan_at'  => 'datetime',
            'updated_at'   => 'datetime',
            'selesai_at'   => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(PengajuanBerkas::class, 'pengajuan_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PengajuanLog::class, 'pengajuan_id')->orderBy('id');
    }
}
