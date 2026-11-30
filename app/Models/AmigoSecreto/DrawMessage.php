<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Model;

class DrawMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['sequence', 'sender_side', 'request_id', 'body'];

    protected $casts = ['sequence' => 'integer', 'body' => 'encrypted'];

    protected $hidden = ['body', 'sender_side', 'request_id'];
}
