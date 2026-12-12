<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tabel "layanan" (struktur sama dengan versi lama). */
class Layanan extends Model
{
    protected $table = 'layanan';

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    // Semua kolom diisi secara eksplisit di kode (tidak pernah dari $request->all()).
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'aktif'  => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'layanan_id');
    }
}
