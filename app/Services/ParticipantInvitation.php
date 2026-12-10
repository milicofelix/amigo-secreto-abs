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

    public const REVEAL_CODE_PATTERN = 'R[A-Za-z0-9]{24}-[1-9][0-9]{0,19}';

    private const CLEAR_RECOVERY = ['invite_recovery_hash' => null, 'invite_recovery_expires_at' => null];

    public function usesOneTimeReveal(Participant $participant): bool
    {
        return $participant->requiresVerifiedIdentity()
            && !$participant->identity_id
            && !$participant->drawVerificationEmailHash()
            && !$participant->drawVerificationPhoneHash();
    }

    public static function isRevealCode(?string $code): bool
    {
        return $code !== null && preg_match('/\A'.self::REVEAL_CODE_PATTERN.'\z/', $code) === 1;
    }

    public function issue(Participant $participant, bool $replace = false, bool $revealOnly = false): ?string
    {
        return $participant->group->withDrawLock(function () use ($participant, $replace, $revealOnly) {
            $current = $participant->newQuery()->lockForUpdate()->findOrFail($participant->id);
            if ($current->identity_id) {
                return null;
            }
            if ($current->hasActiveInvite() && !$replace) {
                return null;
            }

            return $this->writeInvite($current, $revealOnly);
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

    public function isActiveIngressCode(string $code, bool $forEmail = false): bool
    {
        if (!preg_match('/\A[A-Za-z0-9]{24}\z/', $code)) {
            return false;
        }

        $hash = hash('sha256', $code);

        return Participant::withActiveInvite()->where('pwa_access_hash', $hash)->whereNull('identity_id')
            ->where(function ($query) use ($forEmail) {
                $query->whereNotNull('invite_identity_hash');
                if (!$forEmail) {
                    $query->orWhereNotNull('invite_identity_phone_hash');
                }
            })
            ->exists()
            || Group::where('join_invite_hash', $hash)->whereNotNull('participant_identity_required_at')
                ->where('join_invite_expires_at', '>', now())->exists();
    }

    public function isPhoneOnlyIngressCode(string $code): bool
    {
        return Participant::withActiveInvite()->where('pwa_access_hash', hash('sha256', $code))
            ->whereNull('identity_id')->whereNull('invite_identity_hash')->whereNotNull('invite_identity_phone_hash')->exists();
    }

    public function redeemRevealCode(string $code): array
    {
        $hash = hash('sha256', $code);
        $participant = Participant::where('pwa_access_hash', $hash)->first();
        $result = $participant?->group->withDrawLock(function (Group $group) use ($participant, $code, $hash) {
            $current = $group->participants()->lockForUpdate()->find($participant->id);
            if (!$current || $current->identity_id || !$current->requiresVerifiedIdentity()
                || $current->first_revealed_at || !$current->hasActiveInvite()
                || !hash_equals($current->pwa_access_hash, $hash)) {
                return null;
            }

            $assignment = $current->activeAssignments()->with(['receiver' => fn ($query) => $query
                ->select('id', 'name')->where('group_id', $group->id)])->latest('id')->first();
            if (!$assignment?->receiver || !str_ends_with($code, '-'.$assignment->draw_id)) {
                return null;
            }

            $current->forceFill([
                'first_revealed_at' => now(),
                'last_access_at' => now(),
                'pwa_access_hash' => null,
                'invite_code' => null,
                'invite_expires_at' => null,
            ])->save();

            return ['groupName' => $group->name, 'receiverName' => $assignment->receiver->name];
        });

        return $result ?? throw ValidationException::withMessages([
            'code' => 'Este código pode ter sido usado, vencido ou revogado. Confira com o organizador se a consulta já foi registrada.',
        ]);
    }

    private function writeInvite(Participant $participant, bool $revealOnly = false): string
    {
        if ($revealOnly && (!$participant->requiresVerifiedIdentity() || $participant->drawVerificationEmailHash())) {
            throw ValidationException::withMessages(['invite' => 'Use o convite com confirmação pelo e-mail autorizado.']);
        }
        if ($revealOnly || $this->usesOneTimeReveal($participant)) {
            $drawId = $participant->activeAssignments()->latest('id')->value('draw_id');
            if (!$drawId || $participant->first_revealed_at) {
                throw ValidationException::withMessages(['invite' => $participant->first_revealed_at
                    ? 'A consulta deste resultado já foi registrada.'
                    : 'O código de revelação fica disponível após o sorteio, para quem tem um resultado individual.']);
            }

            $code = 'R'.Str::random(self::CODE_LENGTH).'-'.$drawId;
            $participant->forceFill([
                'pwa_access_hash' => hash('sha256', $code),
                'invite_code' => $code,
                'invite_identity_hash' => null,
                'invite_identity_phone_hash' => null,
                'invite_expires_at' => $participant->group->inviteExpiration(),
                ...self::CLEAR_RECOVERY,
            ])->save();

            return $code;
        }

        $verified = $participant->requiresVerifiedIdentity();
        $whatsAppEnabled = ParticipantWhatsApp::enabled();
        $expected = $participant->expected_identity_hash;
        $expectedPhone = $participant->expected_identity_phone_hash;
        if ($verified && !$expected && !$expectedPhone && !$participant->givenAssignments()->exists() && !$participant->receivedAssignments()->exists()) {
            $expected = $participant->email_lookup_hash;
            $expectedPhone = ParticipantPhone::lookupHash($participant->whatsapp);
        }
        if ($verified && !$expected && !$expectedPhone) {
            throw ValidationException::withMessages(['invite' => 'Cadastre um e-mail ou celular válido, ou autorize o contato legado pelo terminal.']);
        }

        $code = Str::random(self::CODE_LENGTH);
        $participant->forceFill([
            'pwa_access_hash' => hash('sha256', $code),
            'invite_code' => $code,
            'invite_identity_hash' => $expected,
            'invite_identity_phone_hash' => $whatsAppEnabled || !$expected ? $expectedPhone : null,
            'invite_expires_at' => $verified ? $participant->group->inviteExpiration() : now()->addDays(30),
            ...self::CLEAR_RECOVERY,
        ])->save();

        return $code;
    }
}
