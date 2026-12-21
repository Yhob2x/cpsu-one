<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A browser or phone that turned on notifications (Web Push); deleted when the push service says it expired. */
class PushSubscription extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'endpoint', 'p256dh', 'auth'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
