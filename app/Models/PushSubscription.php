<?php

namespace App\Models;

use App\Models\Concerns\IsPushSubscription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Langganan Web Push satu browser milik user admin. Satu endpoint hanya milik satu user:
 * bila user lain berlangganan dari browser yang sama, barisnya dipindahkan ke user itu.
 */
class PushSubscription extends Model
{
    use IsPushSubscription;

    protected $fillable = ['user_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth', 'user_agent'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
