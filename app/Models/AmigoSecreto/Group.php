<?php

namespace App\Models\AmigoSecreto;

use App\Services\ParticipantPhone;
use App\Services\ParticipantWhatsApp;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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

    public function eligibleParticipants(): Collection
    {
        $members = $this->participants()->with('identity:id,email_hash,phone_hash')->orderBy('id')->get()
            ->each(fn (Participant $member) => $member->setRelation('group', $this));
        $contactCounts = $members->flatMap(fn (Participant $member) => array_unique(array_filter([
            $member->email_lookup_hash, $member->expected_identity_hash, $member->invite_identity_hash, $member->identity?->email_hash,
            ParticipantPhone::lookupHash($member->whatsapp), $member->expected_identity_phone_hash,
            $member->invite_identity_phone_hash, $member->identity?->phone_hash,
        ])))->countBy();

        return $members->filter(function (Participant $member) use ($contactCounts) {
            if ($member->participation_status !== Participant::PARTICIPATION_CONFIRMED) {
                return false;
            }
            if ($member->identity_id || !$member->requiresVerifiedIdentity()) {
                return true;
            }

            $email = $member->drawVerificationEmailHash();
            $phone = $member->drawVerificationPhoneHash();

            return $member->organizer_response_at && ($email || $phone)
                && (!$email || $contactCounts->get($email) === 1)
                && (!$phone || $contactCounts->get($phone) === 1);
        })->values();
    }

    public function drawReadiness(): array
    {
        $eligible = $this->eligibleParticipants();
        $eligibleCount = $eligible->count();
        $pendingCount = $this->pendingParticipants()->count();
        $awaitingIdentityCount = $this->confirmedParticipants()->count() - $eligibleCount;
        $toVerify = $eligible->filter(fn (Participant $member) => !$member->identity_id && $member->requiresVerifiedIdentity());
        $verifyAfterDrawCount = $toVerify->count();
        $whatsappAccessUnavailable = !ParticipantWhatsApp::enabled()
            && $toVerify->contains(fn (Participant $member) => !$member->drawVerificationEmailHash());
        $drawBlocked = $pendingCount > 0 || $awaitingIdentityCount > 0 || $eligibleCount < 2;

        return compact('eligibleCount', 'pendingCount', 'awaitingIdentityCount', 'verifyAfterDrawCount', 'whatsappAccessUnavailable', 'drawBlocked');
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
