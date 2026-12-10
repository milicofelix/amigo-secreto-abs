<?php

namespace App\Services;

use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantIdentity;
use App\Models\AmigoSecreto\ParticipantIdentityLink;
use App\Models\AmigoSecreto\ParticipantJoinRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VerifiedParticipantIdentity
{
    public function issueLink(string $email, ?string $inviteHash, ?int $identityId, ?int $version): ?string
    {
        $emailHash = Participant::emailLookupHash($email);
        $general = $this->eligibility($emailHash, $inviteHash, $identityId, false);
        if ($general === null) {
            return null;
        }

        ParticipantIdentityLink::where('expires_at', '<=', now())->delete();
        $token = Str::random(48);
        ParticipantIdentityLink::create([
            'email' => $email,
            'token_hash' => hash('sha256', $token),
            'invite_hash' => $inviteHash,
            'identity_id' => $identityId,
            'session_version' => $version,
            'expires_at' => now()->addMinutes(15),
        ]);

        $mode = $general ? '&modo=grupo' : ($inviteHash ? '&modo=convite' : '');

        return route('participant.identity').'#validar='.$token.$mode;
    }

    public function redeem(string $token, ?ParticipantIdentity $sessionIdentity, ?string $name, ?string $whatsapp = null, ?string $confirmationEmail = null): array
    {
        return DB::transaction(function () use ($token, $sessionIdentity, $name, $whatsapp, $confirmationEmail) {
            $link = ParticipantIdentityLink::where('token_hash', hash('sha256', $token))
                ->whereNull('otp_hash')->where('expires_at', '>', now())->lockForUpdate()->first();
            if (!$link) {
                $this->reject('O link expirou ou já foi usado. Solicite outro.');
            }

            return $this->complete($link, $sessionIdentity, $name, $whatsapp, $confirmationEmail);
        }, 3);
    }

    public function issuePhoneCode(string $phone, string $challenge, ?string $inviteHash, ?int $identityId, ?int $version, int $expires, ?Participant $assistedMember = null): ?string
    {
        if ($expires <= now()->timestamp || $this->eligibility(ParticipantPhone::hash($phone), $inviteHash, $identityId, true) === null) {
            return null;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        ParticipantIdentityLink::where('expires_at', '<=', now())->delete();
        $attributes = [
            'phone' => $phone, 'token_hash' => hash('sha256', $challenge),
            'otp_hash' => $this->phoneProof($challenge, $code), 'invite_hash' => $inviteHash,
            'identity_id' => $identityId, 'session_version' => $version, 'expires_at' => Carbon::createFromTimestamp($expires, config('app.timezone')),
        ];
        if ($assistedMember) {
            $attributes += ['assisted_participant_id' => $assistedMember->id, 'assisted_code' => $code];
        }
        ParticipantIdentityLink::create($attributes);

        return $code;
    }

    public function redeemPhone(string $challenge, string $code, ?ParticipantIdentity $sessionIdentity, ?string $name, bool $assisted = false): array
    {
        $result = DB::transaction(function () use ($challenge, $code, $sessionIdentity, $name, $assisted) {
            $link = ParticipantIdentityLink::where('token_hash', hash('sha256', $challenge))->whereNotNull('otp_hash')
                ->where('expires_at', '>', now())->lockForUpdate()->first();

            if (!$link || $link->otp_attempts >= 5 || $assisted !== ($link->assisted_participant_id !== null)) {
                return null;
            }
            if (!hash_equals($link->otp_hash, $this->phoneProof($challenge, $code))) {
                $link->increment('otp_attempts');

                return null;
            }

            return $this->complete($link, $sessionIdentity, $name);
        }, 3);

        if (!$result) {
            throw ValidationException::withMessages(['otp' => 'Código inválido, vencido ou limite de tentativas atingido. Você pode solicitar outro código.']);
        }

        return $result;
    }

    private function phoneProof(string $challenge, string $code): string
    {
        return hash_hmac('sha256', 'participant-whatsapp:'.$challenge.':'.$code, config('app.key'));
    }

    private function eligibility(string $hash, ?string $inviteHash, ?int $identityId, bool $phone): ?bool
    {
        if (!$inviteHash) {
            return $identityId || ParticipantIdentity::where($phone ? 'phone_hash' : 'email_hash', $hash)->exists() ? false : null;
        }

        $general = Group::where('join_invite_hash', $inviteHash)->whereNotNull('participant_identity_required_at')
            ->where('join_invite_expires_at', '>', now())->exists();
        if ($general) {
            return true;
        }

        return Participant::where('pwa_access_hash', $inviteHash)
            ->where($phone ? 'invite_identity_phone_hash' : 'invite_identity_hash', $hash)
            ->whereNull('identity_id')->withActiveInvite()->exists() ? false : null;
    }

    private function complete(ParticipantIdentityLink $link, ?ParticipantIdentity $sessionIdentity, ?string $name, ?string $whatsapp = null, ?string $confirmationEmail = null): array
    {
        $byPhone = $link->phone !== null;
        $contact = $byPhone ? $link->phone : $link->email;
        $field = $byPhone ? 'phone' : 'email';
        $hash = $byPhone ? ParticipantPhone::hash($contact) : Participant::emailLookupHash($contact);
        $column = $field.'_hash';

        if ($link->identity_id) {
            if ($sessionIdentity?->id !== $link->identity_id) {
                $this->reject('Confirme a troca no navegador em que você solicitou a alteração.');
            }
            $identity = ParticipantIdentity::lockForUpdate()->findOrFail($link->identity_id);
            if ($link->session_version !== $identity->session_version
                || ParticipantIdentity::where($column, $hash)->whereKeyNot($identity->id)->exists()) {
                $this->reject('A alteração não está disponível. Use outro contato.');
            }
            $identity->forceFill([
                $field => $contact, $column => $hash, 'verified_at' => now(),
                'session_version' => $identity->session_version + 1,
            ])->save();
            $this->record($byPhone ? 'phone_changed' : 'contact_changed', $identity->id);
        } elseif ($link->invite_hash) {
            $identity = ParticipantIdentity::firstOrCreate([$column => $hash], [
                $field => $contact, 'verified_at' => now(),
            ]);
            $identity = ParticipantIdentity::lockForUpdate()->findOrFail($identity->id);
            if ($identity->{$column} !== $hash) {
                $this->reject('O contato mudou. Solicite outro código.');
            }
        } else {
            $identity = ParticipantIdentity::where($column, $hash)->lockForUpdate()->first();
            if (!$identity) {
                $this->reject('Este acesso não é mais válido. Solicite outro.');
            }
        }

        [$participantId, $outcome] = $link->invite_hash
            ? $this->join($identity, $link->invite_hash, $name, $byPhone, $whatsapp, $confirmationEmail, $link->assisted_participant_id)
            : [null, null];
        if ($link->assisted_participant_id) {
            $member = $identity->participants()->find($link->assisted_participant_id);
            if (!$member || $identity->email_hash || (!$link->invite_hash && $link->session_version !== $identity->session_version)) {
                throw ValidationException::withMessages(['otp' => 'Este acesso assistido está indisponível. Solicite um novo código.']);
            }
            $participantId = $member->id;
            $this->record('assisted_whatsapp_access', $identity->id, $member->group_id, $member->id);
        }
        $link->delete();

        return [$identity, $participantId, $outcome, $link->assisted_participant_id !== null];
    }

    private function join(ParticipantIdentity $identity, string $inviteHash, ?string $name, bool $byPhone, ?string $whatsapp, ?string $confirmationEmail, ?int $assistedMember): array
    {
        $individual = Participant::where('pwa_access_hash', $inviteHash)->first();
        if ($individual) {
            return $individual->group->withDrawLock(function (Group $group) use ($individual, $identity, $inviteHash, $byPhone, $assistedMember) {
                $member = $group->participants()->lockForUpdate()->findOrFail($individual->id);
                $expected = $byPhone ? $member->invite_identity_phone_hash : $member->invite_identity_hash;
                $authenticated = $byPhone ? $identity->phone_hash : $identity->email_hash;

                if (!$expected || !$authenticated || !hash_equals($expected, $authenticated) || $member->identity_id
                    || !$member->hasActiveInvite() || !hash_equals($member->pwa_access_hash, $inviteHash)
                    || $group->participants()->where('identity_id', $identity->id)->exists()
                    || ($assistedMember && ($member->id !== $assistedMember || $member->invite_identity_hash || $identity->email_hash))) {
                    $this->reject('O convite está indisponível para esta conta. Confira o e-mail ou fale com o organizador.');
                }

                if ($member->participation_status === Participant::PARTICIPATION_PENDING && !$group->draws()->active()->exists()) {
                    $member->participation_status = Participant::PARTICIPATION_CONFIRMED;
                }

                $member->forceFill(['identity_id' => $identity->id, 'expected_identity_hash' => null, 'expected_identity_phone_hash' => null, 'last_access_at' => now(),
                    'pwa_access_hash' => null, 'invite_code' => null, 'invite_expires_at' => null, 'invite_identity_hash' => null, 'invite_identity_phone_hash' => null,
                    'invite_recovery_hash' => null, 'invite_recovery_expires_at' => null,
                ])->save();
                $this->record('membership_verified', $identity->id, $group->id, $member->id);

                return [$member->id, 'joined'];
            });
        }

        if ($assistedMember) {
            $this->reject('O convite individual está indisponível. Solicite um novo código.');
        }

        $group = Group::where('join_invite_hash', $inviteHash)->first();
        if (!$group) {
            $this->reject('O convite expirou ou foi revogado.');
        }

        return $group->withDrawLock(function (Group $locked) use ($identity, $inviteHash, $name, $byPhone, $whatsapp, $confirmationEmail) {
            if (!$locked->participant_identity_required_at || $locked->join_invite_hash !== $inviteHash
                || !$locked->join_invite_expires_at?->isFuture()) {
                $this->reject('O convite expirou ou foi revogado.');
            }
            if (!$byPhone && (!$confirmationEmail || !hash_equals($identity->email_hash, Participant::emailLookupHash($confirmationEmail)))) {
                throw ValidationException::withMessages(['confirmation_email' => 'O e-mail informado é diferente do destinatário deste link. Confira o endereço ou abra o link recebido pelo e-mail correto.']);
            }

            $member = $locked->participants()->where('identity_id', $identity->id)->first();
            if ($member) {
                if ($name && Str::lower(Str::squish($name)) !== Str::lower(Str::squish($member->name))) {
                    throw ValidationException::withMessages(['name' => 'Este e-mail já está vinculado a um cadastro com outro nome neste grupo. Para outra pessoa, peça um link pelo e-mail dela. Se o cadastro for seu, peça ao organizador para corrigir o nome.']);
                }

                return [$member->id, 'existing'];
            }
            if ($locked->draws()->where('status', 'completed')->exists()) {
                $this->reject('Solicitações estão disponíveis antes do primeiro sorteio do grupo.');
            }

            if (!ParticipantJoinRequest::isValidName($name)) {
                throw ValidationException::withMessages(['name' => 'Informe seu nome completo no campo de nome.']);
            }

            $phone = ParticipantPhone::normalize($whatsapp);
            if ($whatsapp !== null && $phone === null) {
                throw ValidationException::withMessages(['whatsapp' => 'Informe um celular válido com DDD ou deixe o campo vazio.']);
            }

            $request = $locked->joinRequests()->firstOrNew(['identity_id' => $identity->id]);
            $exists = $request->exists;
            if ($exists && $request->status !== 'pending') {
                $this->reject('Esta solicitação já foi processada. Fale com o organizador para conferir o cadastro.');
            }
            $request->fill(['name' => $name, 'whatsapp' => $phone ? '+'.$phone : null])->save();

            return [null, $exists ? 'updated' : 'submitted'];
        });
    }

    public function record(string $type, ?int $identity, ?int $group = null, ?int $member = null): void
    {
        DB::table('participant_identity_events')->insert([
            'identity_id' => $identity, 'group_id' => $group, 'participant_id' => $member,
            'type' => $type, 'created_at' => now(),
        ]);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['token' => $message]);
    }
}
