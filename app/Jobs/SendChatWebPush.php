<?php

namespace App\Jobs;

use App\Models\AmigoSecreto\DrawConversation;
use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\ParticipantPushSubscription;
use App\Services\AnonymousDrawChat;
use App\Services\ParticipantWebPush;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;

class SendChatWebPush implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 180;

    public function __construct(public int $conversationId, public string $side) {}

    public function uniqueId(): string
    {
        return $this->conversationId.':'.$this->side;
    }

    public function handle(AnonymousDrawChat $chat, ParticipantWebPush $transport): void
    {
        if (!config('features.chat_push') || !SendDrawWebPush::enabled() || !in_array($this->side, DrawConversation::SIDES, true)) {
            return;
        }

        $conversation = DrawConversation::with('assignment.draw.group')->find($this->conversationId);
        $conversation?->assignment?->draw?->group?->withDrawLock(function (Group $group) use ($chat, $transport) {
            $current = DrawConversation::lockForUpdate()->find($this->conversationId);
            $field = $this->side.'_notify_at';
            if (!$current || !$current->{$field} || $current->{$field}->isFuture()) {
                return;
            }

            $assignment = $current->assignment()->with(['giver.identity', 'receiver.identity'])->firstOrFail();
            $draw = $group->draws()->find($assignment->draw_id)?->setRelation('group', $group);
            $current->{$field} = null;
            $current->save();
            if (!$draw || !$chat->isOpen($draw) || !$chat->hasVerifiedPair($assignment, $group->id)
                || $current->{$this->side.'_muted'} || !$current->unread($this->side)->exists()) {
                return;
            }

            $member = $assignment->{$this->side};
            $push = null;
            $devices = ParticipantPushSubscription::where('participant_id', $member->id)->lockForUpdate()->get();
            foreach ($devices as $device) {
                if (!$device->matchesAccess($member)) {
                    continue;
                }

                try {
                    $push ??= $transport->client(300);
                    $report = $push->sendOneNotification(
                        Subscription::create($device->subscription + ['contentEncoding' => 'aes128gcm']),
                        '{"type":"chat"}',
                    );
                    if ($report->isSubscriptionExpired()) {
                        $device->delete();
                    } elseif (!$report->isSuccess()) {
                        Log::warning('O transporte recusou um aviso do chat.');
                    }
                } catch (\Throwable) {
                    Log::warning('Falha ao enviar um aviso do chat.');
                }
            }
        });
    }
}
