<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Jobs\SendDrawEmail;
use App\Jobs\SendDrawWebPush;
use App\Models\AmigoSecreto\AsDraw;
use App\Models\AmigoSecreto\Group;
use App\Services\DrawMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AsDrawController extends Controller
{
    public function check(Group $group, DrawMatcher $matcher)
    {
        try {
            $count = $group->withDrawLock(function (Group $locked) use ($matcher) {
                $this->ensureNoActiveDraw($locked);
                $participants = $locked->eligibleParticipants()->orderBy('id')->get(['id', 'name']);
                $matcher->check($participants, $locked->restrictions()->get());

                return $participants->count();
            });
        } catch (ValidationException $exception) {
            return redirect()->route('groups.edit', $group)->with('draw_check_error', $exception->validator->errors()->first());
        }

        return redirect()->route('groups.edit', $group)
            ->with('draw_check_status', "As restrições permitem sortear {$count} participantes confirmados no momento da verificação.");
    }

    public function store(Request $request, Group $group, DrawMatcher $matcher)
    {
        try {
            $draw = $group->withDrawLock(function (Group $locked) use ($request, $matcher) {
                $this->ensureNoActiveDraw($locked);
                $participants = $locked->eligibleParticipants()->get(['id', 'name'])->keyBy('id');
                $pairs = $matcher->match($participants, $locked->restrictions()->get());

                $release = $locked->collectiveRevealAt();
                if (!$locked->collective_reveal_timezone || !$locked->collective_reveal_at || !$release?->isFuture()) {
                    throw ValidationException::withMessages(['draw' => 'Agende uma data, hora e fuso futuros para a revelação coletiva antes de sortear.']);
                }

                $draw = $locked->draws()->create([
                    'drawn_at' => now(), 'status' => 'completed',
                    'collective_reveal_at' => $locked->collective_reveal_at,
                    'collective_reveal_timezone' => $locked->collective_reveal_timezone,
                ]);
                foreach ($pairs as $giver => $receiver) {
                    $assignment = $draw->assignments()->create(['giver_id' => $giver, 'receiver_id' => $receiver]);
                    $draw->snapshotPair($assignment, $participants[$giver]->name, $participants[$receiver]->name);
                }
                $draw->events()->create(['actor_id' => $request->user()->id, 'type' => 'confirmed']);

                DB::afterCommit(fn () => $this->notifyParticipants($draw));

                return $draw;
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

    private function ensureNoActiveDraw(Group $group): void
    {
        if ($group->draws()->active()->exists()) {
            throw ValidationException::withMessages(['draw' => 'Este grupo já realizou o sorteio.']);
        }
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

    private function notifyParticipants(AsDraw $draw): void
    {
        $jobs = ['email' => new SendDrawEmail($draw->id)];
        if (SendDrawWebPush::enabled()) {
            $jobs['push'] = new SendDrawWebPush($draw->id);
        }

        foreach ($jobs as $channel => $job) {
            try {
                dispatch($job);
            } catch (\Throwable) {
                $draw->events()->create(['type' => 'notification_dispatch_failed', 'details' => ['channel' => $channel]]);
                Log::warning('Falha ao iniciar os avisos do sorteio.', ['draw_id' => $draw->id, 'channel' => $channel]);
            }
        }
    }
}
