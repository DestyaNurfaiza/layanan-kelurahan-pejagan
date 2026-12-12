<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Penugasan jabatan (mendukung jabatan utama & jabatan rangkap / Plt.). */
class PejabatJabatan extends Model
{
    protected $table = 'pejabat_jabatan';

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'pejabat_id'       => 'integer',
            'tingkat'          => 'integer',
            'is_utama'         => 'boolean',
            'is_plt'           => 'boolean',
            'perlu_konfirmasi' => 'boolean',
            'urutan'           => 'integer',
            'aktif'            => 'boolean',
        ];
    }

    public function pejabat()
    {
        return $this->belongsTo(Pejabat::class, 'pejabat_id');
    }
}
