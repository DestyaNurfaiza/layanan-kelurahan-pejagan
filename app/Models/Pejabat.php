<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tabel "pejabat" (data individu perangkat kelurahan). */
class Pejabat extends Model
{
    protected $table = 'pejabat';

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tingkat' => 'integer',
            'urutan'  => 'integer',
            'aktif'   => 'boolean',
        ];
    }

    public function penugasan()
    {
        return $this->hasMany(PejabatJabatan::class, 'pejabat_id')->orderByDesc('is_utama')->orderBy('tingkat')->orderBy('urutan');
    }
}
