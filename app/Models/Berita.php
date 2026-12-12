<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tabel "berita" (struktur sama dengan versi lama). */
class Berita extends Model
{
    protected $table = 'berita';

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    // Semua kolom diisi secara eksplisit di kode (tidak pernah dari $request->all()).
    protected $guarded = ['id'];
}
