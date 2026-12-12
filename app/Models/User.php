<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Akun warga, pegawai, dan admin (tabel "users" dari versi lama).
 * Kata sandi disimpan di kolom "password_hash" (bcrypt), bukan "password".
 */
class User extends Authenticatable
{
    protected $table = 'users';

    // Tabel lama tidak punya kolom remember_token -> fitur "ingat saya" dimatikan.
    protected $rememberTokenName = '';

    /** Hanya kolom ini yang boleh diisi massal (mencegah mass assignment, mis. role=admin). */
    protected $fillable = [
        'nama', 'email', 'nik', 'no_kk', 'no_hp', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama',
        'status_kawin', 'pekerjaan', 'kewarganegaraan', 'alamat', 'rt', 'rw',
    ];

    protected $hidden = ['password_hash', 'google_id'];

    protected function casts(): array
    {
        return [
            'is_active'       => 'boolean',
            'failed_attempts' => 'integer',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): ?string
    {
        return $this->password_hash;
    }

    public function isPegawai(): bool
    {
        return in_array($this->role, ['pegawai', 'admin'], true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isRt(): bool
    {
        return $this->role === 'rt';
    }

    public function isRw(): bool
    {
        return $this->role === 'rw';
    }

    public function isRtRw(): bool
    {
        return in_array($this->role, ['rt', 'rw'], true);
    }

    public function isWarga(): bool
    {
        return $this->role === 'warga';
    }

    public function punyaSandi(): bool
    {
        return $this->password_hash !== null;
    }

    public function pengajuan()
    {
        return $this->hasMany(Pengajuan::class, 'user_id');
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }
}
