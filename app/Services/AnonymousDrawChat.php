<?php

namespace App\Services;

use App\Models\AmigoSecreto\AsDraw;
use App\Models\AmigoSecreto\Assignment;
use App\Models\AmigoSecreto\DrawConversation;
use App\Models\AmigoSecreto\DrawMessage;
use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AnonymousDrawChat
{
    public const CLOSED_MESSAGE = 'Esta conversa foi encerrada.';

    public function isOpen(AsDraw $draw): bool
    {
        $pilot = config('features.chat_group_id');
        $release = $draw->collectiveRevealAt();

        return config('features.chat_enabled') && (!$pilot || (int) $pilot === (int) $draw->group_id)
            && $draw->status === 'completed' && !$draw->cancelled_at && $release?->isFuture();
    }

    public function topics(AsDraw $draw, Participant $member): array
    {
        if (!$member->identity_id || !$this->isOpen($draw)) {
            return [];
        }

        $topics = [];
        $assignments = $draw->assignments()
            ->where(fn ($pairs) => $pairs->where('giver_id', $member->id)->orWhere('receiver_id', $member->id))
            ->with(['giver.identity', 'receiver.identity', 'conversation'])->get();
        foreach ($assignments as $assignment) {
            if (!$this->hasVerifiedPair($assignment, $draw->group_id)) {
                continue;
            }

            $side = (int) $assignment->giver_id === $member->id ? 'giver' : 'receiver';
            $conversation = $assignment->conversation ?? $assignment->conversation()->create(['public_id' => (string) Str::uuid()]);
            $topics[] = ['title' => $this->title($side), 'id' => $conversation->public_id, 'unread' => $conversation->unread($side)->count()];
        }

        return $topics;
    }

    public function withConversation(Request $request, string $id, Closure $action): mixed
    {
        abort_unless(ParticipantAccess::identity($request)?->verified_at, 401);
        $conversation = DrawConversation::with('assignment.draw.group')->where('public_id', $id)->firstOrFail();
        $draw = $conversation->assignment->draw;

        return $draw->group->withDrawLock(function (Group $group) use ($request, $conversation, $draw, $action) {
            $current = DrawConversation::lockForUpdate()->findOrFail($conversation->id);
            $assignment = $current->assignment()->with(['giver.identity', 'receiver.identity'])->firstOrFail();
            $participants = ParticipantAccess::members($request)->whereNotNull('identity_id')->where('group_id', $group->id);
            $member = $participants->whereKey([$assignment->giver_id, $assignment->receiver_id])->first();
            abort_unless($member && $this->hasVerifiedPair($assignment, $group->id), 404);
            $lockedDraw = $group->draws()->findOrFail($draw->id)->setRelation('group', $group);
            abort_unless($this->isOpen($lockedDraw), 410, self::CLOSED_MESSAGE);
            $side = $member->id === (int) $assignment->giver_id ? 'giver' : 'receiver';

            return $action($current, $side, $member);
        });
    }

    public function title(string $side): string
    {
        return $side === 'giver' ? 'Quem eu tirei' : 'Quem me tirou';
    }

    public function message(DrawMessage $message, string $side): array
    {
        return ['sequence' => $message->sequence, 'mine' => $message->sender_side === $side,
            'body' => $message->body, 'time' => $message->created_at->format('d/m H:i')];
    }

    public function hasVerifiedPair(Assignment $assignment, int $groupId): bool
    {
        return $assignment->giver?->identity?->verified_at && $assignment->receiver?->identity?->verified_at
            && (int) $assignment->giver->identity_id !== (int) $assignment->receiver->identity_id
            && (int) $assignment->giver->group_id === $groupId && (int) $assignment->receiver->group_id === $groupId;
    }
}
