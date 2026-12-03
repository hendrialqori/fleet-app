<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\LogsActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['name', 'email', 'password'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = ['password', 'remember_token'];

    /**
     * Hasil isSuperAdmin() & permissionKeys() untuk instance ini. Satu request memeriksa permission berkali-kali
     * (middleware route, shared prop auth.permissions, bagian dashboard, ActivityLogger), jadi cukup di-query sekali.
     * User diambil ulang dari database di setiap request, sehingga perubahan role berlaku di request berikutnya.
     */
    private ?bool $superAdminCache = null;

    /**
     * @var list<string>|null
     */
    private ?array $permissionKeysCache = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /**
     * User aktif (email terverifikasi) yang boleh melakukan permission "{resource}:{action}":
     * super admin, atau punya role dengan permission itu. Padanan query dari allows().
     */
    public function scopeAllowedTo(Builder $query, string $permission): void
    {
        [$resource, $action] = array_pad(explode(':', $permission, 2), 2, '');

        $query->whereNotNull('email_verified_at')->whereHas('roles', fn (Builder $roles) => $roles->where(fn (Builder $role) => $role
            ->where('name', config('rbac.super_admin_role'))
            ->orWhereHas('permissions', fn (Builder $q) => $q->where('resource', $resource)->where('action', $action))));
    }

    /**
     * Nama atau email mengandung kata kunci; kata kunci kosong = semua.
     *
     * @param  Builder<User>  $query
     */
    public function scopeSearch(Builder $query, string $keyword): void
    {
        if ($keyword !== '') {
            $query->where(fn (Builder $q) => $q->where('name', 'like', "%{$keyword}%")->orWhere('email', 'like', "%{$keyword}%"));
        }
    }

    /**
     * User aktif (email terverifikasi), atau yang belum aktif jika $verified false.
     *
     * @param  Builder<User>  $query
     */
    public function scopeVerified(Builder $query, bool $verified = true): void
    {
        $verified ? $query->whereNotNull('email_verified_at') : $query->whereNull('email_verified_at');
    }

    public function hasRole(string $name): bool
    {
        return $this->roles()->where('name', $name)->exists();
    }

    /**
     * User dengan role super admin (config rbac.super_admin_role) lolos semua permission.
     */
    public function isSuperAdmin(): bool
    {
        return $this->superAdminCache ??= $this->hasRole(config('rbac.super_admin_role'));
    }

    /**
     * Cek permission dalam bentuk "{resource}:{action}", contoh "drivers:create". Dipakai middleware "permission".
     * Memakai permissionKeys() yang sama dengan shared prop auth.permissions, jadi tidak menambah query.
     */
    public function allows(string $permission): bool
    {
        return $this->isSuperAdmin() || in_array($permission, $this->permissionKeys(), true);
    }

    /**
     * Semua permission dari role-role user, contoh ["driver:create", "driver:read"].
     * Super admin mendapat semua permission yang terdaftar.
     *
     * @return list<string>
     */
    public function permissionKeys(): array
    {
        return $this->permissionKeysCache ??= Permission::query()
            ->unless($this->isSuperAdmin(), fn ($query) => $query->whereHas('roles.users', fn ($q) => $q->whereKey($this->getKey())))
            ->orderBy('resource')
            ->orderBy('action')
            ->get(['resource', 'action'])
            ->map(fn (Permission $permission) => "{$permission->resource}:{$permission->action}")
            ->all();
    }

    public function activityModule(): string
    {
        return 'user';
    }

    public function activityLabel(): string
    {
        return 'user';
    }

    public function activityIdentity(): string
    {
        return "{$this->name} ({$this->email})";
    }

    /**
     * Password dan remember_token sengaja tidak dicatat.
     *
     * @return array<string, string>
     */
    public function activityFields(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'email_verified_at' => 'status',
        ];
    }

    public function activityValue(string $key, mixed $value): ?string
    {
        return $key === 'email_verified_at' ? ($value ? 'aktif' : 'belum aktif') : null;
    }
}
