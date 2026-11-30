<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Model;

class ParticipantJoinRequest extends Model
{
    protected $fillable = ['identity_id', 'name', 'status', 'whatsapp'];

    protected $casts = ['whatsapp' => 'encrypted'];

    protected $hidden = ['whatsapp'];

    public static function isValidName(?string $name): bool
    {
        return $name !== null && !str_contains($name, '@') && preg_match('/\p{L}/u', $name) === 1;
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function identity()
    {
        return $this->belongsTo(ParticipantIdentity::class, 'identity_id');
    }
}
