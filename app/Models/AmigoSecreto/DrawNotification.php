<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DrawNotification extends Model
{
    public const EMAIL = 'email';

    public const PUSH = 'push';

    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    public const DISCARDED = 'discarded';

    public const FAILED = 'failed';

    public const MAX_ATTEMPTS = 3;

    protected $fillable = ['participant_id', 'subscription_id', 'channel', 'recipient_key', 'status', 'attempts', 'retry_at'];

    protected $casts = ['retry_at' => 'datetime'];

    public function draw()
    {
        return $this->belongsTo(AsDraw::class);
    }

    public function scopeReady(Builder $query): Builder
    {
        return $query->where(fn (Builder $eligible) => $eligible->where('status', self::PENDING)
            ->orWhere(fn (Builder $failed) => $failed->where('status', self::FAILED)->where('retry_at', '<=', now())));
    }
}
