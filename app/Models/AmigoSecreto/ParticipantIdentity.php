<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Model;

class ParticipantIdentity extends Model
{
    protected $fillable = ['email', 'email_hash', 'phone', 'phone_hash', 'verified_at'];

    protected $casts = ['email' => 'encrypted', 'phone' => 'encrypted', 'verified_at' => 'datetime', 'session_version' => 'integer'];

    protected $hidden = ['email', 'email_hash', 'phone', 'phone_hash', 'session_version'];

    public function participants()
    {
        return $this->hasMany(Participant::class, 'identity_id');
    }
}
