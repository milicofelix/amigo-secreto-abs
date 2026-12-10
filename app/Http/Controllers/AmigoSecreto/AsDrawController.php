<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Models\AmigoSecreto\AsDraw;
use App\Models\AmigoSecreto\DrawNotification;
use App\Models\AmigoSecreto\Group;
use App\Services\DrawMatcher;
use App\Services\DrawNotificationDelivery;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AsDrawController extends Controller
{
    public function check(Request $request, Group $group, DrawMatcher $matcher)
    {
        try {
            $count = $group->withDrawLock(function (Group $locked) use ($matcher) {
                $participants = $this->participantsReadyForDraw($locked);
                $matcher->check($participants, $locked->restrictions()->get());

                return $participants->count();
            });
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return redirect()->to(route('groups.edit', $group).'#realizar-sorteio')
                ->with('draw_check_error', $exception->validator->errors()->first());
        }

        $message = "As restrições permitem sortear {$count} participantes confirmados no momento da verificação.";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->to(route('groups.edit', $group).'#realizar-sorteio')->with('draw_check_status', $message);
    }

    public function store(Request $request, Group $group, DrawMatcher $matcher, DrawNotificationDelivery $delivery)
    {
        try {
            $group->withDrawLock(function (Group $locked) use ($request, $matcher, $delivery) {
                $participants = $this->participantsReadyForDraw($locked)->keyBy('id');
                $pairs = $matcher->match($participants, $locked->restrictions()->get());

                // O convite emitido depois do sorteio deve exigir o mesmo contato autorizado aqui.
                foreach ($participants as $participant) {
                    if (!$participant->identity_id && $participant->requiresVerifiedIdentity()) {
                        $participant->forceFill([
                            'expected_identity_hash' => $participant->drawVerificationEmailHash(),
                            'expected_identity_phone_hash' => $participant->drawVerificationPhoneHash(),
                        ])->save();
                    }
                }

                $release = $locked->collective_reveal_at ? $locked->collectiveRevealAt() : $locked->eventDayEndsAt();

                $draw = $locked->draws()->create([
                    'drawn_at' => now(), 'status' => 'completed',
                    'collective_reveal_at' => $release?->copy()->setTimezone(config('app.timezone')),
                    'collective_reveal_timezone' => $release?->getTimezone()->getName(),
                ]);
                foreach ($pairs as $giver => $receiver) {
                    $assignment = $draw->assignments()->create(['giver_id' => $giver, 'receiver_id' => $receiver]);
                    $draw->snapshotPair($assignment, $participants[$giver]->name, $participants[$receiver]->name);
                }
                $draw->events()->create(['actor_id' => $request->user()->id, 'type' => 'confirmed']);

                $delivery->register($draw);
                $channels = $draw->notifications()->distinct()->pluck('channel');
                DB::afterCommit(function () use ($draw, $channels, $delivery) {
                    foreach ($channels as $channel) {
                        $delivery->dispatch($draw, $channel);
                    }
                });
            });
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }
            return redirect()->route('groups.edit', $group)->with('error', $exception->validator->errors()->first());
        }

        if ($request->expectsJson()) {
            $request->session()->flash('completed_draw_group_id', $group->id);

            return response()->json(['result_url' => route('draw.show', $group, absolute: false)]);
        }

        return redirect()
            ->route('draw.show', $group)
            ->with('completed_draw_group_id', $group->id);
    }

    private function participantsReadyForDraw(Group $group): Collection
    {
        if ($group->draws()->active()->exists()) {
            throw ValidationException::withMessages(['draw' => 'Este grupo já realizou o sorteio.']);
        }

        if ($group->pendingParticipants()->exists()) {
            throw ValidationException::withMessages(['draw' => 'Há participações pendentes. Marque quem vai participar ou quem não vai participar na lista de participantes.']);
        }

        $participants = $group->eligibleParticipants();
        if ($participants->count() < $group->confirmedParticipants()->count()) {
            throw ValidationException::withMessages(['draw' => 'Há participantes confirmados sem conta verificada ou sem um contato individual válido. Confira o e-mail ou celular cadastrado e a confirmação feita pelo organizador.']);
        }

        return $participants;
    }

    public function show(Group $group)
    {
        $draw = $group->draws()->active()
            ->latest('id')
            ->with('assignments.giver:id,name,gender,first_revealed_at,shared_gift_idea,bought_gift,identity_id')
            ->first();

        if ($draw?->canRevealCollectively()) {
            if (session('completed_draw_group_id') === $group->id) {
                session()->keep('completed_draw_group_id');
            }
            return redirect()->route('dashboard.revealed-friends', $group);
        }

        return view('amigo-secreto.draws.show', compact('group', 'draw'));
    }

    public function cancel(Request $request, Group $group)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $group->withDrawLock(function (Group $locked) use ($request, $data) {
            $draw = $locked->draws()->active()->latest('id')->first();
            if (!$draw || $draw->canRevealCollectively()) {
                throw ValidationException::withMessages(['reason' => 'Só é possível cancelar um sorteio ativo antes da revelação coletiva.']);
            }

            $draw->update(['cancelled_at' => now()]);
            $draw->notifications()->whereIn('status', [DrawNotification::PENDING, DrawNotification::FAILED])
                ->update(['status' => DrawNotification::DISCARDED, 'retry_at' => null]);
            $draw->events()->create([
                'actor_id' => $request->user()->id,
                'type' => 'cancelled',
                'details' => ['reason' => $data['reason']],
            ]);
            $locked->participants()->update([
                'first_revealed_at' => null,
                'bought_gift' => false, 'bought_gift_at' => null,
                'shared_gift_idea' => false, 'shared_gift_idea_at' => null,
            ]);
        });

        return redirect()->route('groups.edit', $group)->with('success', 'Sorteio cancelado. A lista e as restrições podem ser ajustadas.');
    }
}
