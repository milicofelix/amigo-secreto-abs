<?php

namespace App\Models\AmigoSecreto;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class Group extends Model
{
    protected $fillable = [
        'name',
        'description',
        'budget_min',
        'budget_max',
        'event_date',
        'event_location',
        'collective_reveal_at',
        'collective_reveal_timezone',
    ];

    protected $casts = [
        'user_id' => 'integer', 'collective_reveal_at' => 'datetime',
        'participant_identity_required_at' => 'datetime',
        'join_invite_code' => 'encrypted', 'join_invite_expires_at' => 'datetime',
    ];

    protected $hidden = ['join_invite_code', 'join_invite_hash'];

    public function joinRequests()
    {
        return $this->hasMany(ParticipantJoinRequest::class);
    }

    public function inviteExpiration(): CarbonInterface
    {
        $event = $this->collectiveRevealAt();
        $default = now()->addDays(30);

        return $event && $event->isFuture() ? $event->copy()->addDays(7)->max($default) : $default;
    }

    public static function selectedYear(mixed $year): int
    {
        return is_string($year) && preg_match('/^[1-9][0-9]{3}$/D', $year)
            ? (int) $year
            : now()->year;
    }

    public function eventYear(): int
    {
        return $this->event_date
            ? (int) substr($this->event_date, 0, 4)
            : $this->created_at->year;
    }

    public function scopeForYear(Builder $query, int $year): Builder
    {
        return $query->where(function (Builder $query) use ($year) {
            $query->whereYear('event_date', $year)
                ->orWhere(fn (Builder $query) => $query->whereNull('event_date')->whereYear('created_at', $year));
        });
    }

    public function scopeCreatedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeViewableBy(Builder $query, User $user): Builder
    {
        return $user->can('access-super-admin') ? $query : $query->createdBy($user);
    }

    // 🔹 Um grupo pertence a um usuário (dono do grupo)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 🔹 Um grupo tem vários participantes
    public function participants()
    {
        return $this->hasMany(Participant::class);
    }

    public function confirmedParticipants(): HasMany
    {
        return $this->participants()->where('participation_status', Participant::PARTICIPATION_CONFIRMED);
    }

    public function pendingParticipants(): HasMany
    {
        return $this->participants()->where('participation_status', Participant::PARTICIPATION_PENDING);
    }

    public function eligibleParticipants(): HasMany
    {
        return $this->confirmedParticipants()->where(function (Builder $participants) {
            $participants->whereNotNull('identity_id');
            if (!$this->participant_identity_required_at) {
                $participants->orWhere(fn (Builder $legacy) => $legacy
                    ->whereNull('expected_identity_hash')->whereNull('expected_identity_phone_hash'));
            }
        });
    }

    public function drawReadiness(): array
    {
        $eligibleCount = $this->eligibleParticipants()->count();
        $pendingCount = $this->pendingParticipants()->count();
        $awaitingIdentityCount = $this->confirmedParticipants()->count() - $eligibleCount;
        $drawBlocked = $pendingCount > 0 || $awaitingIdentityCount > 0 || $eligibleCount < 2;

        return compact('eligibleCount', 'pendingCount', 'awaitingIdentityCount', 'drawBlocked');
    }

    // 🔹 Um grupo pode ter várias restrições
    public function restrictions()
    {
        return $this->hasMany(Restriction::class);
    }

    // 🔹 Um grupo pode ter vários sorteios
    public function draws()
    {
        return $this->hasMany(AsDraw::class);
    }

    public function collectiveRevealAt(): ?CarbonInterface
    {
        return $this->collective_reveal_at?->setTimezone($this->collective_reveal_timezone ?? config('app.timezone'))
            ?? ($this->event_date ? Carbon::parse($this->event_date)->startOfDay() : null);
    }

    public function eventDayEndsAt(): ?CarbonInterface
    {
        return $this->event_date ? Carbon::parse($this->event_date, config('app.timezone'))->addDay()->startOfDay() : null;
    }

    public function withDrawLock(Closure $operation): mixed
    {
        return DB::transaction(fn () => $operation(static::lockForUpdate()->findOrFail($this->id)));
    }

    public function modifyRoster(Closure $operation): mixed
    {
        return $this->withDrawLock(function (Group $group) use ($operation) {
            if ($group->draws()->active()->exists()) {
                throw ValidationException::withMessages(['roster' => 'A lista de participantes e as restrições estão bloqueadas após o sorteio.']);
            }

            return $operation($group);
        });
    }
}
