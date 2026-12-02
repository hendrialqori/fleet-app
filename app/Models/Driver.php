<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Builder;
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
    use HasFactory, LogsActivity;

    /**
     * Pilihan jabatan driver (nilai => label).
     *
     * @var array<string, string>
     */
    public const POSITIONS = [
        'driver' => 'Driver',
        'supervisor-driver' => 'Supervisor Driver',
    ];

    public const DEFAULT_POSITION = 'driver';

    /**
     * Permission driver di PWA ("{resource}:{action}", dikirim di respons login & /me).
     * Semua driver bisa mengajukan service; supervisor driver juga bisa meng-approve pengajuan driver lain.
     * Aturan per pengajuan (pemilik, status) tetap dicek server di ServiceRequest::denialFor().
     *
     * @var list<string>
     */
    public const PERMISSIONS = ['service-requests:create'];

    /**
     * @var list<string>
     */
    public const SUPERVISOR_PERMISSIONS = ['service-requests:approve'];

    /**
     * verified_at sengaja tidak ada di sini; hanya diubah lewat aksi verifikasi admin (forceFill).
     *
     * @var list<string>
     */
    protected $fillable = ['username', 'fullname', 'position', 'password', 'photo'];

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

    /**
     * Nama lengkap atau username mengandung kata kunci; kata kunci kosong = semua.
     *
     * @param  Builder<Driver>  $query
     */
    public function scopeSearch(Builder $query, string $keyword): void
    {
        if ($keyword !== '') {
            $query->where(fn (Builder $q) => $q->where('fullname', 'like', "%{$keyword}%")->orWhere('username', 'like', "%{$keyword}%"));
        }
    }

    /**
     * Driver aktif, atau yang belum aktif jika $verified false.
     *
     * @param  Builder<Driver>  $query
     */
    public function scopeVerified(Builder $query, bool $verified = true): void
    {
        $verified ? $query->whereNotNull('verified_at') : $query->whereNull('verified_at');
    }

    /**
     * Supervisor driver bisa meng-approve pengajuan service driver lain.
     */
    public function isSupervisor(): bool
    {
        return $this->position === 'supervisor-driver';
    }

    /**
     * Permission driver ini untuk PWA, contoh ["service-requests:create", "service-requests:approve"].
     *
     * @return list<string>
     */
    public function permissionKeys(): array
    {
        return $this->isSupervisor() ? [...self::PERMISSIONS, ...self::SUPERVISOR_PERMISSIONS] : self::PERMISSIONS;
    }

    public function activityModule(): string
    {
        return 'driver';
    }

    public function activityLabel(): string
    {
        return 'driver';
    }

    public function activityIdentity(): string
    {
        return "{$this->fullname} (username {$this->username})";
    }

    /**
     * Password sengaja tidak dicatat.
     *
     * @return array<string, string>
     */
    public function activityFields(): array
    {
        return [
            'username' => 'username',
            'fullname' => 'nama',
            'position' => 'jabatan',
            'verified_at' => 'status',
            'photo' => 'foto',
        ];
    }

    public function activityValue(string $key, mixed $value): ?string
    {
        return match ($key) {
            'verified_at' => $value ? 'aktif' : 'belum aktif',
            'position' => self::POSITIONS[$value] ?? $value,
            'photo' => $value ? 'ada' : 'kosong',
            default => null,
        };
    }
}
