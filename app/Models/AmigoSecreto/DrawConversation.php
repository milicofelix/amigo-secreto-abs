<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Model;

class DrawConversation extends Model
{
    public const SIDES = ['giver', 'receiver'];

    protected $fillable = ['public_id'];

    protected $attributes = ['giver_read' => 0, 'receiver_read' => 0];

    protected $casts = [
        'last_sequence' => 'integer', 'giver_read' => 'integer', 'receiver_read' => 'integer',
        'giver_muted' => 'boolean', 'receiver_muted' => 'boolean',
        'giver_notify_at' => 'datetime', 'receiver_notify_at' => 'datetime',
    ];

    public function assignment()
    {
        return $this->belongsTo(Assignment::class);
    }

    public function messages()
    {
        return $this->hasMany(DrawMessage::class, 'conversation_id');
    }

    public function unread(string $side)
    {
        return $this->messages()->where('sequence', '>', $this->{$side.'_read'})->where('sender_side', '!=', $side);
    }
}
