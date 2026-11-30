<?php

namespace App\Jobs;

use App\Models\AmigoSecreto\DrawNotification;
use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantPushSubscription;
use App\Services\DrawNotificationDelivery;
use App\Services\ParticipantWebPush;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class SendDrawWebPush implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 180;
    public int $tries = 3;
    public array $backoff = [30, 120];

    public function __construct(public int $drawId) {}

    public function uniqueId(): string
    {
        return (string) $this->drawId;
    }

    public static function enabled(): bool
    {
        return (bool) (config('services.web_push.subject')
            && config('services.web_push.public_key') && config('services.web_push.private_key'));
    }

    public function handle(DrawNotificationDelivery $delivery): void
    {
        $push = null;
        $delivery->process($this->drawId, DrawNotification::PUSH, function (DrawNotification $notice, Participant $participant) use (&$push) {
            $record = ParticipantPushSubscription::where('participant_id', $participant->id)->lockForUpdate()->find($notice->subscription_id);
            if (!$record?->matchesAccess($participant)) {
                return DrawNotification::DISCARDED;
            }
            if (!self::enabled()) {
                return DrawNotification::FAILED;
            }

            $push ??= $this->webPush();
            $report = $push->sendOneNotification(
                Subscription::create($record->subscription + ['contentEncoding' => 'aes128gcm']),
                json_encode(['tag' => 'sorteio-'.$this->drawId], JSON_THROW_ON_ERROR),
            );

            if ($report->isSubscriptionExpired()) {
                $record->delete();

                return 'expired';
            }
            if ($report->isSuccess()) {
                $record->update(['last_notified_draw_id' => $this->drawId]);

                return DrawNotification::ACCEPTED;
            }

            $status = $report->getResponse()?->getStatusCode();

            return $status === null || $status === 429 || $status >= 500
                ? DrawNotificationDelivery::RETRY
                : DrawNotification::FAILED;
        });
    }

    protected function webPush(): WebPush
    {
        return app(ParticipantWebPush::class)->client(3600);
    }
}
