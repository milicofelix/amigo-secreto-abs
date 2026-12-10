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

    public static function mailTransport(): ?string
    {
        $mailer = config('mail.default');

        return config("mail.mailers.{$mailer}.transport");
    }

    public static function mailIsAvailable(): bool
    {
        return !app()->isProduction() || !in_array(self::mailTransport(), ['log', 'array', null], true);
    }

    public function handle(VerifiedParticipantIdentity $identities): void
    {
        if (!self::mailIsAvailable()) {
            throw new RuntimeException('Configure um transporte real para os links de identidade em produção.');
        }

        $url = $identities->issueLink($this->email, $this->inviteHash, $this->identityId, $this->version);
        if (!$url) {
            return;
        }

        $instruction = $this->inviteHash
            ? 'Abra o link para confirmar o convite do Amigo Secreto. O código de confirmação já vem preenchido.'
            : 'Abra o link e confirme na página para acessar o Amigo Secreto.';
        $subject = $this->inviteHash ? 'Confirme seu convite do Amigo Secreto' : 'Confirme seu acesso ao Amigo Secreto';
        $expiry = 'O link vale por 15 minutos e pode ser usado uma vez.';
        try {
            Mail::send(['html' => 'emails.participant_identity_link', 'raw' => $instruction.' '.$expiry."\n\n".$url],
                compact('instruction', 'expiry', 'url'),
                fn ($message) => $message->to($this->email)->subject($subject));
        } catch (\Throwable) {
            throw new RuntimeException('Falha ao enviar o link de identidade do participante.');
        }
    }
}
