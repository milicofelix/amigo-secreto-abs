<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Model;

class ParticipantIdentityLink extends Model
{
    public $timestamps = false;

    protected $fillable = ['email', 'phone', 'otp_hash', 'token_hash', 'invite_hash', 'identity_id', 'session_version', 'expires_at',
        'assisted_participant_id', 'assisted_code'];

    protected $casts = ['email' => 'encrypted', 'phone' => 'encrypted', 'expires_at' => 'datetime', 'session_version' => 'integer',
        'assisted_participant_id' => 'integer', 'assisted_code' => 'encrypted'];

    protected $hidden = ['email', 'phone', 'otp_hash', 'token_hash', 'invite_hash', 'assisted_code'];

    public function assistedReference(): string
    {
        return strtoupper(substr($this->token_hash, 0, 6));
    }
}
