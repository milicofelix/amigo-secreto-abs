<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Services\ParticipantAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ParticipantStatusController extends Controller
{
    public function manageResponse(Request $request, Group $group, Participant $participant)
    {
        $data = $request->validate([
            'response' => ['required', Rule::in([Participant::PARTICIPATION_CONFIRMED, Participant::PARTICIPATION_DECLINED])],
        ], ['response.required' => 'Escolha se a pessoa vai participar.', 'response.in' => 'Escolha uma resposta de participação válida.']);

        $result = $group->modifyRoster(function (Group $locked) use ($participant, $data, $request) {
            $member = $locked->participants()->findOrFail($participant->id);
            $alreadySaved = $member->organizer_response_at !== null;
            if (!$alreadySaved) {
                $member->forceFill([
                    'participation_status' => $data['response'],
                    'organizer_response_at' => now(),
                ])->save();
            } elseif (!$request->expectsJson()) {
                throw ValidationException::withMessages(['response' => 'O organizador já registrou uma resposta para este participante.']);
            }

            return $request->expectsJson() ? [
                'already_saved' => $alreadySaved,
                'status' => $member->participation_status,
                'label' => $member->participationLabel(),
                'readiness' => $locked->drawReadiness(),
            ] : null;
        });

        if ($result !== null) {
            return response()->json([
                'status' => $result['status'],
                'label' => $result['label'],
                'draw_blocked' => $result['readiness']['drawBlocked'],
                'draw_summary' => view('amigo-secreto.draws.readiness', $result['readiness'])->render(),
            ], $result['already_saved'] ? 409 : 200);
        }

        return redirect()->to(route('groups.edit', $group).'#group-participants')
            ->with('organizer_participation_status', "Participação de {$participant->name} atualizada.");
    }

    public function respond(Request $request)
    {
        $participant = $request->attributes->get('pwa.participant');
        abort_unless($participant, 401);
        $data = $request->validate([
            'participant_id' => ['required', 'integer'],
            'response' => ['required', Rule::in([Participant::PARTICIPATION_CONFIRMED, Participant::PARTICIPATION_DECLINED])],
        ]);
        abort_unless((int) $data['participant_id'] === $participant->id, 403);

        $participant->group->withDrawLock(function (Group $group) use ($request, $participant, $data) {
            $member = ParticipantAccess::members($request)->whereKey($participant->id)->lockForUpdate()->first();
            abort_unless($member, 401);
            if ($group->draws()->active()->exists()) {
                throw ValidationException::withMessages(['response' => 'A participação fica bloqueada enquanto o sorteio estiver ativo.']);
            }

            $member->forceFill(['participation_status' => $data['response']])->save();
        });

        return redirect()->route('pwa.participant')->with('participation_status', 'Sua resposta foi registrada.');
    }

    public function wishlist(Request $request)
    {
        $participant = $request->attributes->get('pwa.participant');
        abort_unless($participant, 401);
        $data = $request->validate([
            'participant_id' => ['required', 'integer'],
            'draw_id' => ['required', 'integer'],
            'wishlist' => ['present', 'nullable', 'string', 'max:1000'],
        ], ['wishlist.max' => 'A lista de desejos pode ter até 1.000 caracteres.']);
        abort_unless((int) $data['participant_id'] === $participant->id, 403);

        $participant->group->withDrawLock(function () use ($request, $participant, $data) {
            $member = ParticipantAccess::members($request)->whereKey($participant->id)->lockForUpdate()->first();
            abort_unless($member, 401);
            abort_unless($member->activeAssignments()->where('draw_id', $data['draw_id'])->exists(), 409);
            $member->update(['wishlist' => $data['wishlist']]);
        });

        return redirect()->route('pwa.participant')->with('wishlist_status', 'Sua lista de desejos foi atualizada.');
    }

    public function update(Request $request)
    {
        $participant = $request->attributes->get('pwa.participant');
        abort_unless($participant, 401);
        $data = $request->validate([
            'participant_id' => ['required', 'integer'],
            'draw_id' => ['required', 'integer'],
            'field' => ['required', 'in:bought_gift,shared_gift_idea'],
            'value' => ['required', 'in:1'],
        ]);
        abort_unless((int) $data['participant_id'] === $participant->id, 403);

        $participant->group->withDrawLock(function () use ($participant, $data, $request) {
            abort_unless($participant->activeAssignments()->where('draw_id', $data['draw_id'])->exists(), 409);

            $field = $data['field'];
            $access = ParticipantAccess::members($request)->whereKey($participant->id);
            (clone $access)
                ->where($field, false)
                ->update([$field => true, $field.'_at' => now()]);
            $current = $access->first();
            abort_unless($current, 401);
            abort_unless($current->{$field}, 409);
        });

        return response()->noContent();
    }
}
