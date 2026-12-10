<?php

namespace App\Services;

use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ParticipantInvitation
{
    public const CODE_LENGTH = 24;

    public const RECOVERY_LENGTH = 48;

    private const CLEAR_RECOVERY = ['invite_recovery_hash' => null, 'invite_recovery_expires_at' => null];

    public function issue(Participant $participant, bool $replace = false): ?string
    {
        return $participant->group->withDrawLock(function () use ($participant, $replace) {
            $current = $participant->newQuery()->lockForUpdate()->findOrFail($participant->id);
            if ($current->identity_id) {
                return null;
            }
            if ($current->hasActiveInvite() && !$replace) {
                return null;
            }

            return $this->writeInvite($current);
        });
    }

    public function revoke(Participant $participant): void
    {
        $participant->group->withDrawLock(fn () => $participant->newQuery()->whereKey($participant->id)->whereNull('identity_id')->update([
            'pwa_access_hash' => null, 'invite_code' => null, 'invite_expires_at' => null, 'invite_identity_hash' => null, 'invite_identity_phone_hash' => null,
            ...self::CLEAR_RECOVERY,
        ]));
    }

    public function recoveryLinks(string $email): array
    {
        $lookup = Participant::emailLookupHash($email);
        $links = [];

        $participants = Participant::allowsLegacyAccess()->with('group:id,name')
            ->where('email_lookup_hash', $lookup)->whereNotNull('pwa_access_hash');

        foreach ($participants->lazyById() as $participant) {
            $code = Str::random(self::RECOVERY_LENGTH);
            $updated = Participant::allowsLegacyAccess()->whereKey($participant->id)->where('email_lookup_hash', $lookup)
                ->where('pwa_access_hash', $participant->pwa_access_hash)
                ->update([
                    'invite_recovery_hash' => hash('sha256', $code),
                    'invite_recovery_expires_at' => now()->addMinutes(15),
                ]);

            if ($updated) {
                $links[] = ['label' => $participant->name.' · '.$participant->group->name, 'url' => route('pwa.participant').'#convite='.$code];
            }
        }

        return $links;
    }

    public function redeem(string $code): ?Participant
    {
        $hash = hash('sha256', $code);

        return DB::transaction(function () use ($code, $hash) {
            if (strlen($code) === self::RECOVERY_LENGTH) {
                $participant = Participant::allowsLegacyAccess()->whereNotNull('pwa_access_hash')->where('invite_recovery_hash', $hash)
                    ->where('invite_recovery_expires_at', '>', now())->lockForUpdate()->first();

                if ($participant && !$participant->hasActiveInvite()) {
                    $this->writeInvite($participant);
                } elseif ($participant) {
                    $participant->forceFill(self::CLEAR_RECOVERY)->save();
                }
            } else {
                $participant = Participant::allowsLegacyAccess()->withActiveInvite()->where('pwa_access_hash', $hash)->lockForUpdate()->first();
            }

            $participant?->update(['last_access_at' => now()]);

            return $participant;
        });
    }

    public function isActiveIngressCode(string $code): bool
    {
        if (!preg_match('/\A[A-Za-z0-9]{24}\z/', $code)) {
            return false;
        }

        $hash = hash('sha256', $code);

        return Participant::withActiveInvite()->where('pwa_access_hash', $hash)->whereNull('identity_id')
            ->where(function ($query) {
                $query->whereNotNull('invite_identity_hash');
                if (ParticipantWhatsApp::enabled()) {
                    $query->orWhereNotNull('invite_identity_phone_hash');
                }
            })
            ->exists()
            || Group::where('join_invite_hash', $hash)->whereNotNull('participant_identity_required_at')
                ->where('join_invite_expires_at', '>', now())->exists();
    }

    private function writeInvite(Participant $participant): string
    {
        $verified = $participant->requiresVerifiedIdentity();
        $whatsAppEnabled = ParticipantWhatsApp::enabled();
        $expected = $participant->expected_identity_hash;
        $expectedPhone = $participant->expected_identity_phone_hash;
        if ($verified && !$expected && !$expectedPhone && !$participant->givenAssignments()->exists() && !$participant->receivedAssignments()->exists()) {
            $expected = $participant->email_lookup_hash;
            $expectedPhone = ParticipantPhone::lookupHash($participant->whatsapp);
        }
        if ($verified && !$expected && !$whatsAppEnabled) {
            if ($expectedPhone) {
                throw ValidationException::withMessages(['invite' => 'A confirmação pelo WhatsApp está desativada. Quem só tem celular pode participar do sorteio, mas precisa da confirmação por WhatsApp para consultar o resultado pelo app.']);
            }
            throw ValidationException::withMessages(['invite' => 'Cadastre ou autorize um e-mail do participante para emitir o convite. A confirmação é feita pelo e-mail.']);
        }

        if ($verified && !$expected && !$expectedPhone) {
            throw ValidationException::withMessages(['invite' => 'Cadastre um e-mail ou celular válido, ou autorize o contato legado pelo terminal.']);
        }

        $code = Str::random(self::CODE_LENGTH);
        $participant->forceFill([
            'pwa_access_hash' => hash('sha256', $code),
            'invite_code' => $code,
            'invite_identity_hash' => $expected,
            'invite_identity_phone_hash' => $whatsAppEnabled ? $expectedPhone : null,
            'invite_expires_at' => $verified ? $participant->group->inviteExpiration() : now()->addDays(30),
            ...self::CLEAR_RECOVERY,
        ])->save();

        return $code;
    }
}
