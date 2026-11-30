<?php

namespace App\Models\AmigoSecreto;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AsDraw extends Model
{
    protected $fillable = [
        'group_id',
        'drawn_at',
        'status',
        'cancelled_at',
        'collective_reveal_at',
        'collective_reveal_timezone',
    ];

    protected $casts = [
        'drawn_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'collective_reveal_at' => 'datetime',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'completed')->whereNull('cancelled_at');
    }

    public function collectiveRevealAt(): ?CarbonInterface
    {
        return $this->collective_reveal_at?->setTimezone($this->collective_reveal_timezone ?? config('app.timezone'))
            ?? $this->group->collectiveRevealAt();
    }

    public function canRevealCollectively(): bool
    {
        $release = $this->collectiveRevealAt();

        return !$this->cancelled_at && $release && now()->greaterThanOrEqualTo($release);
    }

    public function pairSnapshots()
    {
        return $this->hasMany(DrawPairSnapshot::class, 'draw_id');
    }

    public function snapshotPair(Assignment $assignment, string $giver, string $receiver): void
    {
        $this->pairSnapshots()->firstOrCreate(
            ['assignment_id' => $assignment->id],
            ['giver_name' => $giver, 'receiver_name' => $receiver],
        );
    }

    public function events()
    {
        return $this->hasMany(DrawEvent::class, 'draw_id');
    }

    public function notifications()
    {
        return $this->hasMany(DrawNotification::class, 'draw_id');
    }

    // 🔹 Pertence a um grupo
    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    // 🔹 Possui várias atribuições (quem tirou quem)
    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'draw_id');
    }
}
