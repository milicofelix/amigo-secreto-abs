<?php

namespace App\Jobs;

use App\Models\AmigoSecreto\ParticipantIdentityLink;
use App\Services\ParticipantWhatsApp;
use App\Services\VerifiedParticipantIdentity;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendParticipantWhatsAppCode implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        private string $phone,
        private string $challenge,
        private ?string $inviteHash,
        private ?int $identityId,
        private ?int $version,
        private int $expires,
    ) {}

    public function handle(VerifiedParticipantIdentity $identities, ParticipantWhatsApp $whatsApp): void
    {
        if (!ParticipantWhatsApp::enabled()) {
            return;
        }

        $code = $identities->issuePhoneCode($this->phone, $this->challenge, $this->inviteHash, $this->identityId, $this->version, $this->expires);
        if (!$code) {
            return;
        }

        try {
            $whatsApp->sendCode($this->phone, $code);
        } catch (\Throwable $error) {
            ParticipantIdentityLink::where('token_hash', hash('sha256', $this->challenge))->delete();
            throw $error;
        }
    }
}
