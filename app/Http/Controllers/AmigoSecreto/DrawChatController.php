<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Models\AmigoSecreto\DrawConversation;
use App\Models\AmigoSecreto\DrawMessage;
use App\Models\AmigoSecreto\Participant;
use App\Services\AnonymousDrawChat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class DrawChatController extends Controller
{
    private const PAGE_SIZE = 30;

    public function show(Request $request, string $conversation, AnonymousDrawChat $chat)
    {
        try {
            return $chat->withConversation($request, $conversation, function (DrawConversation $current, string $side) use ($chat) {
                return view('amigo-secreto.pwa.chat', [
                    'conversation' => $current->public_id,
                    'title' => $chat->title($side),
                    'muted' => $current->{$side.'_muted'},
                    ...$this->page($chat, $current, $side),
                ]);
            });
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() !== 410) {
                throw $exception;
            }

            return response()->view('amigo-secreto.pwa.chat-closed', [], 410);
        }
    }

    public function messages(Request $request, string $conversation, AnonymousDrawChat $chat)
    {
        return $chat->withConversation($request, $conversation, function (DrawConversation $current, string $side) use ($request, $chat) {
            $cursor = $request->validate([
                'before' => ['nullable', 'integer', 'min:1', 'max:4294967295', 'prohibits:after'],
                'after' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            ]);

            return response()->json($this->page($chat, $current, $side, $cursor));
        });
    }

    public function send(Request $request, string $conversation, AnonymousDrawChat $chat)
    {
        $chat->withConversation($request, $conversation, function (DrawConversation $current, string $side, Participant $member) use ($request) {
            $data = $request->validate([
                'body' => ['required', 'string', 'max:1000'],
                'request_id' => ['required', 'uuid'],
            ], ['body.required' => 'Escreva uma mensagem.', 'body.max' => 'Use até 1.000 caracteres.']);
            $requestId = strtolower($data['request_id']);
            $existing = $current->messages()->where('sender_side', $side)->where('request_id', $requestId)->first();
            if ($existing) {
                if ($existing->body !== $data['body']) {
                    throw ValidationException::withMessages(['body' => 'A mensagem anterior já foi recebida. Aguarde a atualização da conversa.']);
                }

                return;
            }

            $key = hash_hmac('sha256', 'draw-chat-send:'.$member->identity_id, config('app.key'));
            abort_if(RateLimiter::hit($key, 60) > 10, 429, 'Aguarde um minuto antes de enviar mais mensagens.');

            $sequence = $current->last_sequence + 1;
            $current->messages()->create(['sequence' => $sequence, 'sender_side' => $side, 'request_id' => $requestId, 'body' => $data['body']]);
            $current->last_sequence = $sequence;
            $recipient = $side === 'giver' ? 'receiver' : 'giver';
            if (config('features.chat_push') && !$current->{$recipient.'_muted'} && !$current->{$recipient.'_notify_at'}) {
                $current->{$recipient.'_notify_at'} = now()->addMinute();
            }
            $current->save();
        });

        return $request->expectsJson() ? response()->noContent() : redirect()->route('pwa.chat.show', $conversation);
    }

    public function read(Request $request, string $conversation, AnonymousDrawChat $chat)
    {
        $chat->withConversation($request, $conversation, function (DrawConversation $current, string $side) use ($request) {
            $data = $request->validate(['through' => ['required', 'integer', 'min:0', 'max:'.$current->last_sequence]]);
            $current->{$side.'_read'} = max($current->{$side.'_read'}, (int) $data['through']);
            if (!$current->unread($side)->exists()) {
                $current->{$side.'_notify_at'} = null;
            }
            $current->save();
        });

        return response()->noContent();
    }

    public function mute(Request $request, string $conversation, AnonymousDrawChat $chat)
    {
        $chat->withConversation($request, $conversation, function (DrawConversation $current, string $side) use ($request) {
            $data = $request->validate(['muted' => ['required', 'boolean']]);
            $current->{$side.'_muted'} = (bool) $data['muted'];
            if ($current->{$side.'_muted'}) {
                $current->{$side.'_notify_at'} = null;
            }
            $current->save();
        });

        return $request->expectsJson() ? response()->noContent() : redirect()->route('pwa.chat.show', $conversation);
    }

    private function page(AnonymousDrawChat $chat, DrawConversation $conversation, string $side, array $cursor = []): array
    {
        $query = $conversation->messages();
        $forward = isset($cursor['after']);
        if ($forward) {
            $query->where('sequence', '>', $cursor['after'])->orderBy('sequence');
        } else {
            if (isset($cursor['before'])) {
                $query->where('sequence', '<', $cursor['before']);
            }
            $query->orderByDesc('sequence');
        }
        $rows = $query->limit(self::PAGE_SIZE + 1)->get();

        return ['messages' => $rows->take(self::PAGE_SIZE)->sortBy('sequence')
            ->map(fn (DrawMessage $message) => $chat->message($message, $side))->values()->all(),
            'more' => $rows->count() > self::PAGE_SIZE];
    }
}
