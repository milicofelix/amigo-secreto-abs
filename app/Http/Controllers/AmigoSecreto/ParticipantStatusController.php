<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Services\ParticipantAccess;
use Illuminate\Http\Request;

class ParticipantStatusController extends Controller
{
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
