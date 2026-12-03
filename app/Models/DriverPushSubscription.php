<?php

namespace App\Models;

use App\Models\Concerns\IsPushSubscription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Langganan Web Push satu HP/browser aplikasi PWA driver. Satu endpoint hanya milik satu driver:
 * bila driver lain login & berlangganan di HP yang sama, barisnya dipindahkan ke driver itu.
 */
class DriverPushSubscription extends Model
{
    use IsPushSubscription;

    protected $fillable = ['driver_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth', 'user_agent'];

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}
