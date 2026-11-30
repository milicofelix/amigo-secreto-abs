<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveSecretSantaGroup;
use App\Models\AmigoSecreto\DrawEvent;
use App\Models\AmigoSecreto\DrawNotification;
use App\Models\AmigoSecreto\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class GroupController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $selectedYear = Group::selectedYear($request->query('year'));
        $canConsultAllGroups = $request->user()->can('access-super-admin');
        $groups = Group::viewableBy($request->user())->forYear($selectedYear)
            ->withExists(['draws as has_active_draw' => fn ($query) => $query->active()])
            ->latest()->get();

        return view('amigo-secreto.groups.index', compact('groups', 'selectedYear', 'canConsultAllGroups'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('amigo-secreto.groups.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SaveSecretSantaGroup $request)
    {
        $validated = $request->validated();

        $group = new Group($validated);
        $group->user()->associate($request->user());
        if (config('features.verified_participants')) {
            $group->participant_identity_required_at = now();
        }
        $group->save();

        return redirect()->route('groups.index', ['year' => $group->eventYear()])->with('success', 'Grupo criado com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Group $group)
    {
        if ($request->user()->can('manage', $group)) {
            return redirect()->route('groups.edit', $group);
        }

        $participants = $group->participants()->orderBy('name')->get(['name', 'participation_status']);
        $hasActiveDraw = $group->draws()->active()->exists();

        return view('amigo-secreto.groups.show', compact('group', 'participants', 'hasActiveDraw'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Group $group)
    {
        $activeDraw = $group->draws()->active()->latest('id')->first();
        $hasCompletedDraw = $activeDraw !== null;
        $participantQuery = $group->participants()->with('identity:id,email,phone')->orderBy('id');
        if ($hasCompletedDraw) {
            $participantRows = $participantQuery->paginate(5, pageName: 'participantes')
                ->withQueryString()->fragment('group-participants');
            $participantCount = $participantRows->total();
        } else {
            $participantRows = $participantQuery->get();
            $participantCount = $participantRows->count();
            $group->setRelation('participants', $participantRows);
        }
        $drawHistory = $group->draws()->where('status', 'completed')->withCount('pairSnapshots')
            ->latest('id')->simplePaginate(8, pageName: 'sorteios');
        $notificationCounts = DrawNotification::whereIn('draw_id', $drawHistory->getCollection()->modelKeys())
            ->selectRaw('draw_id, channel, status, count(*) as total')->groupBy('draw_id', 'channel', 'status')->get()
            ->groupBy('draw_id');
        $history = DrawEvent::whereIn('draw_id', $group->draws()->select('id'))->with('actor:id,name')
            ->latest('created_at')->latest('id')->simplePaginate(10, pageName: 'historico');

        $joinRequests = $group->participant_identity_required_at && !$group->draws()->where('status', 'completed')->exists()
            ? $group->joinRequests()->where('status', 'pending')->with('identity:id,email,phone')->get()
            : null;

        return view('amigo-secreto.groups.edit', compact(
            'group', 'activeDraw', 'hasCompletedDraw', 'history', 'drawHistory', 'joinRequests', 'notificationCounts',
            'participantRows', 'participantCount',
        ) + $group->drawReadiness());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SaveSecretSantaGroup $request, Group $group)
    {
        $validated = $request->validated();

        $group->withDrawLock(function (Group $locked) use ($validated) {
            if (array_key_exists('event_date', $validated) && $validated['event_date'] !== $locked->event_date
                && $locked->draws()->active()->exists()) {
                throw ValidationException::withMessages(['event_date' => 'A data do evento fica bloqueada após o sorteio.'])
                    ->errorBag('groupDetails');
            }

            $minimum = array_key_exists('budget_min', $validated) ? $validated['budget_min'] : $locked->budget_min;
            $maximum = array_key_exists('budget_max', $validated) ? $validated['budget_max'] : $locked->budget_max;
            if ($minimum !== null && $maximum !== null && (float) $minimum > (float) $maximum) {
                throw ValidationException::withMessages(['budget_max' => 'O valor máximo deve ser igual ou maior que o mínimo.'])
                    ->errorBag('groupDetails');
            }

            if (array_key_exists('event_date', $validated) && $locked->collective_reveal_timezone
                && $locked->collectiveRevealAt() && $validated['event_date']
                && $locked->collectiveRevealAt()->toDateString() < $validated['event_date']) {
                throw ValidationException::withMessages(['event_date' => 'A data do evento não pode ser posterior à da revelação coletiva.'])
                    ->errorBag('groupDetails');
            }

            $locked->update($validated);
        });
        $group->refresh();

        return redirect()->route('groups.edit', $group)->with('success', 'Dados do grupo atualizados.');
    }

    public function scheduleReveal(Request $request, Group $group)
    {
        $data = $request->validate([
            'collective_reveal_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'collective_reveal_timezone' => ['required', 'timezone:all', 'max:64'],
        ], [
            'collective_reveal_at.required' => 'Informe a data e a hora da revelação coletiva.',
            'collective_reveal_at.date_format' => 'Informe uma data e hora válidas.',
            'collective_reveal_timezone.required' => 'Selecione o fuso horário da revelação.',
            'collective_reveal_timezone.timezone' => 'Selecione um fuso horário válido.',
        ]);

        $local = Carbon::createFromFormat('!Y-m-d\TH:i', $data['collective_reveal_at'], $data['collective_reveal_timezone']);
        if ($local->format('Y-m-d\TH:i') !== $data['collective_reveal_at']) {
            throw ValidationException::withMessages(['collective_reveal_at' => 'Esse horário não existe no fuso selecionado. Escolha outro horário.']);
        }

        $transitions = $local->getTimezone()->getTransitions($local->timestamp - 86400, $local->timestamp + 86400);
        foreach ($transitions ?: [] as $transition) {
            $difference = $local->offset - $transition['offset'];
            if ($difference && $local->copy()->setTimestamp($local->timestamp + $difference)->format('Y-m-d\TH:i') === $data['collective_reveal_at']) {
                throw ValidationException::withMessages(['collective_reveal_at' => 'Esse horário ocorre duas vezes no fuso selecionado. Escolha outro horário.']);
            }
        }

        $group->withDrawLock(function (Group $locked) use ($local, $data) {
            $draw = $locked->draws()->active()->latest('id')->first();
            if ($draw?->collectiveRevealAt()) {
                throw ValidationException::withMessages(['collective_reveal_at' => 'A revelação já está agendada para este sorteio.']);
            }
            if (!$local->isFuture() || ($locked->event_date && $local->toDateString() < $locked->event_date)) {
                throw ValidationException::withMessages(['collective_reveal_at' => 'Escolha um horário futuro, na data do evento ou depois.']);
            }

            $schedule = [
                'collective_reveal_at' => $local->copy()->setTimezone(config('app.timezone')),
                'collective_reveal_timezone' => $data['collective_reveal_timezone'],
            ];
            $locked->update($schedule);
            $draw?->update($schedule);
        });

        return redirect()->route('groups.edit', $group)->with('success', 'Revelação coletiva agendada.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Group $group)
    {
        $year = $group->withDrawLock(function (Group $locked) {
            $year = $locked->eventYear();
            $locked->delete();

            return $year;
        });

        return redirect()->route('groups.index', ['year' => $year])->with('success', 'Grupo excluído com sucesso!');
    }

}
