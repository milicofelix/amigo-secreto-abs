<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizerRequest extends Model
{
    public const EMAIL = 'email';
    public const REVIEW = 'review';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const ACTIVE = 'active';

    public const LABELS = [
        self::EMAIL => 'Aguardando confirmação do e-mail',
        self::REVIEW => 'Aguardando análise',
        self::APPROVED => 'Aguardando ativação',
        self::REJECTED => 'Recusada',
        self::ACTIVE => 'Ativada',
    ];

    protected $fillable = ['name', 'email', 'status'];

    protected $hidden = ['notice_version'];

    protected $casts = [
        'verified_at' => 'datetime', 'decided_at' => 'datetime', 'activated_at' => 'datetime',
        'link_expires_at' => 'datetime', 'notice_due_at' => 'datetime',
    ];

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
