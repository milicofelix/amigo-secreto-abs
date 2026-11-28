<?php

namespace App\Console\Commands;

use App\Models\AmigoSecreto\Participant;
use App\Services\ParticipantInvitation;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class IssueParticipantPwaCode extends Command
{
    protected $signature = 'amigo-secreto:codigo-pwa {participant : ID do participante} {--rotate : Substitui o convite anterior}';

    protected $description = 'Gera um código privado de acesso ao portal para um participante';

    public function handle(ParticipantInvitation $invitations): int
    {
        $participant = Participant::find($this->argument('participant'));
        try {
            $code = $participant ? $invitations->issue($participant, $this->option('rotate')) : null;
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());

            return self::FAILURE;
        }

        if (!$code) {
            $this->error('Participante inexistente, conta já vinculada ou convite ativo. Use --rotate para substituir um convite ativo.');

            return self::FAILURE;
        }

        $this->line($code);
        $this->info('Entregue este código em particular ao participante. A validade está na tela de convite do organizador.');
        if ($participant->requiresVerifiedIdentity()) {
            $this->line(route('participant.identity').'#ingresso='.$code);
        }

        return self::SUCCESS;
    }
}
