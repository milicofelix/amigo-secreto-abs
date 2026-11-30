<?php

namespace App\Jobs;

use App\Mail\SecretFriendNotification;
use App\Models\AmigoSecreto\DrawNotification;
use App\Models\AmigoSecreto\Participant;
use App\Services\DrawNotificationDelivery;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendDrawEmail implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public int $uniqueFor = 180;

    public function __construct(public int $drawId)
    {
        $this->onQueue('emails');
    }

    public function uniqueId(): string
    {
        return (string) $this->drawId;
    }

    public function handle(DrawNotificationDelivery $delivery): void
    {
        $delivery->process($this->drawId, DrawNotification::EMAIL, function (DrawNotification $notice, Participant $participant) {
            $email = $participant->identity_id ? $participant->identity?->email : $participant->email;
            if (!$participant->draw_email_enabled || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return DrawNotification::DISCARDED;
            }
            if (!SendParticipantIdentityLink::mailIsAvailable()) {
                return DrawNotification::FAILED;
            }

            Mail::to($email)->send(new SecretFriendNotification);

            return DrawNotification::ACCEPTED;
        });
    }
}
