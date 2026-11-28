<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Model;

class DrawPairSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = ['assignment_id', 'giver_name', 'receiver_name'];

    protected $casts = ['giver_name' => 'encrypted', 'receiver_name' => 'encrypted'];

    protected $hidden = ['giver_name', 'receiver_name'];
}
