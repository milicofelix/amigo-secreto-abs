<?php

namespace App\Jobs;

use App\Models\OrganizerRequest;
use App\Services\OrganizerEnrollment;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class SendOrganizerRequestNotice implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 180;

    public function __construct(public int $applicationId, private string $version)
    {
        $this->onQueue('emails');
    }

    public function uniqueId(): string
    {
        return $this->applicationId.':'.$this->version;
    }

    public function handle(OrganizerEnrollment $enrollment): void
    {
        DB::transaction(function () use ($enrollment) {
            $current = OrganizerRequest::lockForUpdate()->find($this->applicationId);
            if (!$current || $current->notice_version !== $this->version
                || !$current->pending_notice || !$current->notice_due_at || $current->notice_due_at->isFuture()) {
                return;
            }

            $kind = $current->pending_notice;
            if ($kind !== 'reject' && !$current->link_expires_at?->isFuture()) {
                $current->forceFill(['notice_due_at' => null])->save();

                return;
            }

            try {
                if (!SendParticipantIdentityLink::mailIsAvailable()) {
                    throw new RuntimeException('Transporte de e-mail indisponível.');
                }

                [$subject, $body] = match ($kind) {
                    'confirm' => ['Confirme seu e-mail de organizador', 'Confirme seu e-mail para enviar a solicitação ao Super Admin. O link vale por 24 horas.'],
                    'activate' => ['Ative sua conta de organizador', 'Sua solicitação foi aprovada. Use o link abaixo para ativar sua conta em até 48 horas.'],
                    'reject' => ['Resultado da solicitação de organizador', 'Sua solicitação para organizar um Amigo Secreto foi recusada.'],
                };
                if ($kind !== 'reject') {
                    $body .= "\n\n".route('organizer-request.link', ['stage' => $kind, 'id' => $current->id])
                        .'#token='.$enrollment->token($current, $kind);
                }

                Mail::raw($body, fn ($message) => $message->to($current->email)->subject($subject));
            } catch (\Throwable) {
                $attempts = $current->notice_attempts + 1;
                $current->forceFill([
                    'notice_attempts' => $attempts,
                    'notice_due_at' => match ($attempts) {
                        1 => now()->addMinute(), 2 => now()->addMinutes(5), default => null,
                    },
                ])->save();
                Log::warning('Falha ao enviar um aviso de solicitação de organizador.');

                return;
            }

            $current->forceFill(['pending_notice' => null, 'notice_due_at' => null])->save();
        });
    }
}
