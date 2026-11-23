<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris aktivitas, contoh "Admin Fleet menghapus data kendaraan dengan plat KB 1234 MP".
 * Ditulis lewat App\Support\ActivityLogger; hanya punya created_at.
 * Pelaku: user atau driver (super admin hanya untuk aksi CRUD; aksi sistem tidak dicatat).
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTOR_USER = 'user';

    public const ACTOR_DRIVER = 'driver';

    /**
     * @var list<string>
     */
    protected $fillable = ['actor_type', 'actor_id', 'actor_name', 'action', 'module', 'description'];

    /**
     * Log milik satu pelaku, contoh ->forActor(ActivityLog::ACTOR_DRIVER, $driver->id).
     *
     * @param  Builder<ActivityLog>  $query
     */
    public function scopeForActor(Builder $query, string $type, int $id): void
    {
        $query->where('actor_type', $type)->where('actor_id', $id);
    }
}
