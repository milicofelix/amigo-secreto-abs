<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Model;

class ParticipantJoinRequest extends Model
{
    protected $fillable = ['identity_id', 'name', 'status'];

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function identity()
    {
        return $this->belongsTo(ParticipantIdentity::class, 'identity_id');
    }
}
