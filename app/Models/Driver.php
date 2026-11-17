<?php

namespace App\Models;

use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Akun driver untuk login di aplikasi PWA driver.
 * Extends Authenticatable agar bisa dipakai guard JWT terpisah dari user admin.
 * Password sengaja disimpan apa adanya (plain text, tidak di-hash).
 */
class Driver extends Authenticatable
{
    /** @use HasFactory<DriverFactory> */
    use HasFactory;

    /**
     * verified_at sengaja tidak ada di sini; hanya diubah lewat aksi verifikasi admin (forceFill).
     *
     * @var list<string>
     */
    protected $fillable = ['username', 'fullname', 'password', 'photo'];

    /**
     * @var list<string>
     */
    protected $hidden = ['password'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }
}
