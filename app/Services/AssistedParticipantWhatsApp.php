<?php

namespace App\Services;

use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantIdentityLink;

class AssistedParticipantWhatsApp
{
    public function recipient(string $phone, ?string $inviteHash, ?int $groupId): ?Participant
    {
        $phoneHash = ParticipantPhone::hash($phone);
        $participants = Participant::with('identity')->when($groupId, fn ($query) => $query->where('group_id', $groupId));

        if ($inviteHash) {
            return $participants->withActiveInvite()->where('pwa_access_hash', $inviteHash)
                ->whereNull('identity_id')->whereNull('invite_identity_hash')
                ->where('invite_identity_phone_hash', $phoneHash)->first();
        }

        return $participants->whereHas('identity', fn ($query) => $query
            ->where('phone_hash', $phoneHash)->whereNull('email_hash'))->latest('id')->first();
    }

    public function pending(Participant $participant): array
    {
        if (ParticipantWhatsApp::enabled()) {
            return [];
        }

        $inviteHash = $participant->identity_id ? null : $participant->pwa_access_hash;
        $phone = $participant->identity_id ? $participant->identity?->phone : ParticipantPhone::normalize($participant->whatsapp);
        if (!$phone || (!$participant->identity_id && !$inviteHash)
            || $this->recipient($phone, $inviteHash, $participant->group_id)?->id !== $participant->id) {
            return [];
        }

        return ParticipantIdentityLink::where('assisted_participant_id', $participant->id)
            ->where('invite_hash', $inviteHash)->where('session_version', $participant->identity?->session_version)
            ->where('expires_at', '>', now())->where('otp_attempts', '<', 5)->latest('id')->get()
            ->filter(fn (ParticipantIdentityLink $link) => $link->phone === $phone)
            ->map(function (ParticipantIdentityLink $link) use ($phone, $participant) {
                $reference = $link->assistedReference();
                $message = "Seu código de acesso ao Amigo Secreto ({$participant->group->name}) é {$link->assisted_code}.\n"
                    ."Solicitação {$reference}. Digite o código na tela onde você o solicitou.";

                return ['reference' => $reference, 'code' => $link->assisted_code, 'expires' => $link->expires_at,
                    'url' => 'https://wa.me/'.$phone.'?text='.rawurlencode($message)];
            })->all();
    }
}
