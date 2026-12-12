<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tabel "password_resets" (struktur sama dengan versi lama). */
class PasswordReset extends Model
{
    protected $table = 'password_resets';

    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    // Semua kolom diisi secara eksplisit di kode (tidak pernah dari $request->all()).
    protected $guarded = ['id'];
}
