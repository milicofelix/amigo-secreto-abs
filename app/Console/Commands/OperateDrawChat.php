<?php

namespace App\Console\Commands;

use App\Jobs\SendChatWebPush;
use App\Jobs\SendDrawWebPush;
use App\Models\AmigoSecreto\DrawConversation;
use App\Models\AmigoSecreto\Group;
use Illuminate\Console\Command;

class OperateDrawChat extends Command
{
    protected $signature = 'amigo-secreto:chat {action : avisos ou limpar}';

    protected $description = 'Encaminha avisos do chat ou aplica o prazo de retenção';

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'avisos' => $this->dispatchNotices(),
            'limpar' => $this->purgeMessages(),
            default => self::INVALID,
        };
    }

    private function dispatchNotices(): int
    {
        if (!config('features.chat_enabled') || !config('features.chat_push') || !SendDrawWebPush::enabled()) {
            return self::SUCCESS;
        }

        foreach (DrawConversation::SIDES as $side) {
            $ids = DrawConversation::where($side.'_notify_at', '<=', now())->orderBy($side.'_notify_at')->limit(100)->pluck('id');
            foreach ($ids as $id) {
                SendChatWebPush::dispatch($id, $side);
            }
        }

        return self::SUCCESS;
    }

    private function purgeMessages(): int
    {
        $cutoff = now()->subDays(max(1, config('features.chat_retention_days')));
        foreach (DrawConversation::has('messages')->with('assignment.draw.group')->lazyById() as $conversation) {
            $draw = $conversation->assignment->draw;
            $closedAt = $draw->cancelled_at ?? $draw->collectiveRevealAt();
            if (!$closedAt || $closedAt->isAfter($cutoff)) {
                continue;
            }

            $draw->group->withDrawLock(function (Group $group) use ($draw, $conversation, $cutoff) {
                $current = $group->draws()->find($draw->id)?->setRelation('group', $group);
                $closedAt = $current?->cancelled_at ?? $current?->collectiveRevealAt();
                if ($closedAt && !$closedAt->isAfter($cutoff)) {
                    $conversation->messages()->delete();
                }
            });
        }

        return self::SUCCESS;
    }
}
