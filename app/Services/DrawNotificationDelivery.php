<?php

namespace App\Services;

use App\Jobs\SendDrawEmail;
use App\Jobs\SendDrawWebPush;
use App\Models\AmigoSecreto\AsDraw;
use App\Models\AmigoSecreto\DrawNotification;
use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantPushSubscription;
use Closure;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class DrawNotificationDelivery
{
    public const RETRY = 'retry';

    public function register(AsDraw $draw): void
    {
        $givers = $draw->assignments()->select('giver_id');
        $emails = Participant::where('group_id', $draw->group_id)->whereIn('id', $givers)->where('draw_email_enabled', true)
            ->where(fn ($query) => $query->whereNotNull('identity_id')->orWhereNotNull('email'));
        foreach ($emails->lazyById(100, 'id') as $participant) {
            $draw->notifications()->create([
                'channel' => DrawNotification::EMAIL, 'recipient_key' => $participant->id, 'participant_id' => $participant->id,
            ]);
        }

        if (SendDrawWebPush::enabled()) {
            $devices = ParticipantPushSubscription::whereIn('participant_id', $givers)
                ->whereNotNull('device_hash')->where('access_expires_at', '>', now());
            foreach ($devices->lazyById() as $device) {
                $draw->notifications()->create([
                    'channel' => DrawNotification::PUSH, 'recipient_key' => $device->id,
                    'participant_id' => $device->participant_id, 'subscription_id' => $device->id,
                ]);
            }
        }
    }

    public function dispatch(AsDraw $draw, string $channel): void
    {
        try {
            dispatch($channel === DrawNotification::EMAIL ? new SendDrawEmail($draw->id) : new SendDrawWebPush($draw->id));
        } catch (\Throwable) {
            $draw->events()->create(['type' => 'notification_dispatch_failed', 'details' => ['channel' => $channel]]);
            Log::warning('Falha ao iniciar os avisos do sorteio.', ['draw_id' => $draw->id, 'channel' => $channel]);
        }
    }

    public function process(int $drawId, string $channel, Closure $deliver): void
    {
        $draw = AsDraw::with('group')->find($drawId);
        if (!$draw) {
            return;
        }

        $retry = false;
        foreach ($draw->notifications()->where('channel', $channel)->ready()->lazyById() as $queued) {
            $shouldRetry = $draw->group->withDrawLock(function (Group $group) use ($draw, $queued, $deliver) {
                $notice = $draw->notifications()->ready()->lockForUpdate()->find($queued->id);
                if (!$notice) {
                    return false;
                }

                $participant = $group->participants()->with('identity')->find($notice->participant_id);
                $eligible = $participant && $draw->assignments()->where('giver_id', $participant->id)->exists()
                    && $group->draws()->active()->whereKey($draw->id)->exists();
                try {
                    $result = $eligible ? $deliver($notice, $participant) : DrawNotification::DISCARDED;
                } catch (\Throwable) {
                    $result = self::RETRY;
                }

                $attempts = $notice->attempts + 1;
                $retryAt = $result === self::RETRY && $attempts < DrawNotification::MAX_ATTEMPTS
                    ? now()->addSeconds($attempts === 1 ? 30 : 120) : null;
                $status = match ($result) {
                    self::RETRY => DrawNotification::FAILED,
                    'expired' => DrawNotification::DISCARDED,
                    default => $result,
                };
                $notice->update(['status' => $status, 'attempts' => $attempts, 'retry_at' => $retryAt]);

                $event = match ($result) {
                    DrawNotification::ACCEPTED => $notice->channel.'_sent',
                    DrawNotification::FAILED, self::RETRY => $notice->channel.'_failed',
                    'expired' => 'push_expired',
                    default => null,
                };
                if ($event) {
                    $draw->events()->create(['type' => $event, 'details' => ['participant_id' => $notice->participant_id]]);
                }

                return $retryAt !== null;
            });
            $retry = $retry || $shouldRetry;
        }

        if ($retry) {
            throw new RuntimeException('Há avisos pendentes de retentativa.');
        }
    }
}
