<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Model;

class ParticipantPushSubscription extends Model
{
    protected $fillable = ['participant_id', 'endpoint_hash', 'subscription', 'last_notified_draw_id', 'device_hash', 'access_scope', 'access_expires_at'];

    protected $casts = ['subscription' => 'encrypted:array', 'access_expires_at' => 'datetime'];

    protected $hidden = ['subscription', 'endpoint_hash', 'device_hash', 'access_scope'];

    public function matchesAccess(Participant $participant): bool
    {
        if (!$this->device_hash || !$this->access_scope || !$this->access_expires_at?->isFuture()
            || (int) $this->participant_id !== $participant->id) {
            return false;
        }

        $identity = $participant->identity;
        if (!$identity && ($participant->requiresVerifiedIdentity() || !$participant->hasActiveInvite())) {
            return false;
        }

        return hash_equals($this->access_scope, $participant->inviteScope($identity?->session_version));
    }
}
