<?php

namespace App\Jobs;

use App\Services\VerifiedParticipantIdentity;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class SendParticipantIdentityLink implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public function __construct(
        private string $email,
        private ?string $inviteHash = null,
        private ?int $identityId = null,
        private ?int $version = null,
    ) {
        $this->onQueue('emails');
    }

    public function handle(VerifiedParticipantIdentity $identities): void
    {
        $mailer = config('mail.default');
        if (app()->isProduction() && in_array(config("mail.mailers.{$mailer}.transport"), ['log', 'array', null], true)) {
            throw new RuntimeException('Configure um transporte real para os links de identidade em produção.');
        }

        $url = $identities->issueLink($this->email, $this->inviteHash, $this->identityId, $this->version);
        if (!$url) {
            return;
        }

        try {
            Mail::raw("Abra o link para confirmar o acesso ao Amigo Secreto. Ele vale por 15 minutos e pode ser usado uma vez.\n\n".$url,
                fn ($message) => $message->to($this->email)->subject('Confirme seu acesso ao Amigo Secreto'));
        } catch (\Throwable) {
            throw new RuntimeException('Falha ao enviar o link de identidade do participante.');
        }
    }
}
