<?php

namespace App\Models\AmigoSecreto;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;
use App\Services\ParticipantPhone;

class Participant extends Model
{
    public const PARTICIPATION_PENDING = 'pending';

    public const PARTICIPATION_CONFIRMED = 'confirmed';

    public const PARTICIPATION_DECLINED = 'declined';

    public function participationLabel(): string
    {
        return match ($this->participation_status) {
            self::PARTICIPATION_CONFIRMED => 'Participação confirmada',
            self::PARTICIPATION_DECLINED => 'Participação recusada',
            default => 'Participação pendente',
        };
    }

    protected $fillable = [
        'group_id',
        'name',
        'gender',
        'email',
        'whatsapp',
        'wishlist',
        'secret_key',
        'shared_gift_idea',
        'bought_gift',
        'photo',
        'last_access_at',
    ];

    protected $casts = [
        'invite_expires_at' => 'datetime',
        'invite_code' => 'encrypted',
        'invite_recovery_expires_at' => 'datetime',
        'first_revealed_at' => 'datetime',
        'draw_email_enabled' => 'boolean',
        'organizer_response_at' => 'datetime',
    ];

    protected $hidden = [
        'pwa_access_hash', 'invite_code', 'invite_recovery_hash', 'invite_recovery_expires_at',
        'email_lookup_hash', 'expected_identity_hash', 'expected_identity_phone_hash', 'invite_identity_hash', 'invite_identity_phone_hash', 'secret_key', 'email', 'whatsapp', 'photo', 'wishlist',
    ];

    public function hasActiveInvite(): bool
    {
        return filled($this->pwa_access_hash) && $this->invite_expires_at?->isFuture();
    }

    public function scopeWithActiveInvite($query)
    {
        return $query->whereNotNull('pwa_access_hash')->where('invite_expires_at', '>', now());
    }

    public function scopeAllowsLegacyAccess($query)
    {
        return $query->whereNull('identity_id')->whereNull('expected_identity_hash')->whereNull('expected_identity_phone_hash')
            ->whereHas('group', fn ($group) => $group->whereNull('participant_identity_required_at'));
    }

    public function requiresVerifiedIdentity(): bool
    {
        return (bool) ($this->identity_id || $this->expected_identity_hash || $this->expected_identity_phone_hash || $this->group->participant_identity_required_at);
    }

    public function drawVerificationEmailHash(): ?string
    {
        if ($this->expected_identity_hash || $this->invite_identity_hash) {
            return $this->expected_identity_hash ?? $this->invite_identity_hash;
        }

        return !$this->expected_identity_phone_hash && !$this->invite_identity_phone_hash
            && filter_var($this->email, FILTER_VALIDATE_EMAIL) ? $this->email_lookup_hash : null;
    }

    public function drawVerificationPhoneHash(): ?string
    {
        return $this->expected_identity_phone_hash ?? $this->invite_identity_phone_hash
            ?? ($this->drawVerificationEmailHash() ? null : ParticipantPhone::lookupHash($this->whatsapp));
    }

    public function identity()
    {
        return $this->belongsTo(ParticipantIdentity::class, 'identity_id');
    }

    public function contactEmail(): ?string
    {
        return $this->identity?->email ?? $this->email;
    }

    public function contactWhatsapp(): ?string
    {
        $verifiedPhone = $this->identity?->phone;

        return $verifiedPhone ? '+'.$verifiedPhone : $this->whatsapp;
    }

    public function emailIsLocked(): bool
    {
        return (bool) ($this->identity_id || $this->invite_identity_hash || $this->expected_identity_hash);
    }

    public function whatsappIsLocked(): bool
    {
        return (bool) ($this->identity?->phone_hash || $this->invite_identity_phone_hash || $this->expected_identity_phone_hash);
    }

    // 🔒 Criptografa ao salvar
    // public function setNameAttribute($value)
    // {
    //     $this->attributes['name'] = !empty($value) ? Crypt::encryptString($value) : null;
    // }

    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = filled($value) ? Crypt::encryptString($value) : null;
        $lookupHash = filled($value) ? self::emailLookupHash($value) : null;

        if ($lookupHash !== ($this->attributes['email_lookup_hash'] ?? null)) {
            $this->attributes['invite_recovery_hash'] = null;
            $this->attributes['invite_recovery_expires_at'] = null;
        }

        $this->attributes['email_lookup_hash'] = $lookupHash;
    }

    public static function emailLookupHash(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), config('app.key'));
    }

    public function getEmailAttribute(?string $value): ?string
    {
        if ($value === null || str_contains($value, '@') || !str_starts_with($value, 'eyJpdiI6')) {
            return $value;
        }

        try {
            $email = Crypt::decryptString($value);

            return str_contains($email, '@') ? $email : null;
        } catch (DecryptException) {
            return null;
        }
    }

    public function getWhatsappAttribute(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (str_starts_with($value, 'eyJpdiI6')) {
            try {
                $value = Crypt::decryptString($value);
            } catch (DecryptException) {
                return null;
            }
        }

        $number = trim($value);

        return preg_match('/^\+?[0-9 ().-]+$/D', $number) && preg_match('/[0-9]/', $number)
            ? $number
            : null;
    }

    // public function setWishlistAttribute($value)
    // {
    //     $this->attributes['wishlist'] = !empty($value) ? Crypt::encryptString($value) : null;
    // }

    // 🔧 Fallback para dados não criptografados (evita "The payload is invalid")
    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);

        // Aplica fallback apenas em campos criptografados
        if (in_array($key, ['name', 'wishlist']) && !empty($value)) {
            // Detecta se o valor "parece" criptografado (base64 + prefixo esperado)
            $isEncrypted = is_string($value) && str_starts_with($value, 'eyJpdiI6');

            if ($isEncrypted) {
                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value; // Se falhar, retorna valor bruto
                } catch (\Exception $e) {
                    return $value;
                }
            }

            // Se não parecer criptografado, apenas retorna o valor original
            return $value;
        }

        return $value;
    }


    // 🔹 Relacionamentos
    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function restrictions()
    {
        return $this->hasMany(Restriction::class);
    }

    public function givenAssignments()
    {
        return $this->hasMany(Assignment::class, 'giver_id');
    }

    public function activeAssignments()
    {
        return $this->givenAssignments()->whereHas(
            'draw', fn ($query) => $query->active()->where('group_id', $this->group_id)
        );
    }

    public function inviteScope(?int $identityVersion = null): string
    {
        $scope = $identityVersion === null
            ? $this->pwa_access_hash
            : $this->identity_id.':'.$this->id.':'.$identityVersion;

        return hash_hmac('sha256', $scope, config('app.key'));
    }

    public function receivedAssignments()
    {
        return $this->hasMany(Assignment::class, 'receiver_id');
    }

    // 👁️ Máscaras de exibição
    public function getMaskedNameAttribute(): string
    {
        return str_repeat('*', max(mb_strlen($this->name ?? ''), 5)); 
    }

    public function getMaskedWhatsappAttribute(): string
    {
        $phone = $this->contactWhatsapp();
        if (!$phone) return filled($this->getRawOriginal('whatsapp')) ? 'Número indisponível' : '—';
        return substr($phone, 0, 4) . str_repeat('*', 5) . substr($phone, -2);
    }

    public function getMaskedEmailAttribute(): string
    {
        $email = $this->contactEmail();
        if (!$email || !str_contains($email, '@')) return '—';
        [$user, $domain] = explode('@', $email);
        return substr($user, 0, 2) . '***@' . $domain;
    }

    public function reveal()
    {
        return $this->hasOne(SecretReveal::class);
    }

    public function accessLogs()
    {
        return $this->hasMany(AccessLog::class);
    }

}
