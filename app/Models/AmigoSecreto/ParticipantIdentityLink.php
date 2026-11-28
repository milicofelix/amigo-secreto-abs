<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Model;

class ParticipantIdentityLink extends Model
{
    public $timestamps = false;

    protected $fillable = ['email', 'phone', 'otp_hash', 'token_hash', 'invite_hash', 'identity_id', 'session_version', 'expires_at'];

    protected $casts = ['email' => 'encrypted', 'phone' => 'encrypted', 'expires_at' => 'datetime', 'session_version' => 'integer'];

    protected $hidden = ['email', 'phone', 'otp_hash', 'token_hash', 'invite_hash'];
}
