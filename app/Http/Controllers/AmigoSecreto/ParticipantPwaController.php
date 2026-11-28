<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Jobs\SendDrawWebPush;
use App\Models\AmigoSecreto\Group;
use App\Services\ParticipantInvitation;
use App\Services\ParticipantAccess;
use App\Models\AmigoSecreto\ParticipantPushSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParticipantPwaController extends Controller
{
    public function show(Request $request)
    {
        $participant = $request->attributes->get('pwa.participant');
        [$assignment, $hasActiveDraw] = $participant?->group?->withDrawLock(function (Group $group) use ($participant, $request) {
            abort_unless(ParticipantAccess::members($request)->whereKey($participant->id)->exists(), 401);
            $assignment = $participant->activeAssignments()
                ->with(['receiver' => fn ($query) => $query->select('id', 'name', 'wishlist')->where('group_id', $participant->group_id)])
                ->latest('id')->first();

            if ($assignment?->receiver && !$participant->first_revealed_at) {
                ParticipantAccess::members($request)->whereKey($participant->id)->whereNull('first_revealed_at')
                    ->update(['first_revealed_at' => now()]);
            }

            return [$assignment, $assignment !== null || $group->draws()->active()->exists()];
        }) ?? [null, false];

        return view('amigo-secreto.pwa.participant', compact('participant', 'assignment', 'hasActiveDraw'));
    }

    public function verify(Request $request, ParticipantInvitation $invitations)
    {
        $data = $request->validate(
            ['code' => ['required', 'string', 'regex:/\A(?:.{24}|[A-Za-z0-9]{48})\z/']],
            ['code.required' => 'Informe seu código privado.', 'code.regex' => 'Código privado inválido.'],
        );
        $participant = $invitations->redeem($data['code']);

        if (!$participant) {
            if ($invitations->isActiveIngressCode($data['code'])) {
                return redirect()->to(route('participant.identity').'#ingresso='.$data['code']);
            }

            throw ValidationException::withMessages(['code' => 'Código inválido, já utilizado, revogado ou vencido. Se você já confirmou sua conta, entre com seu contato verificado. Para um novo convite, fale com o organizador.']);
        }

        $request->session()->regenerate(true);
        $request->session()->forget('participant_identity');
        $request->session()->put('pwa_participant', ['id' => $participant->id, 'hash' => $participant->pwa_access_hash]);

        return redirect()->route('pwa.participant');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['pwa_participant', 'participant_identity', 'participant_whatsapp']);
        $request->session()->regenerate(true);

        return redirect()->route('pwa.participant');
    }

    public function emailPreference(Request $request)
    {
        $participant = $request->attributes->get('pwa.participant');
        abort_unless($participant, 401);
        $data = $request->validate(['enabled' => ['required', 'boolean']]);

        ParticipantAccess::members($request)->whereKey($participant->id)
            ->update(['draw_email_enabled' => (bool) $data['enabled']]);

        return redirect()->route('pwa.participant')->with('notification_status', 'Preferência de e-mail atualizada.');
    }

    public function subscribe(Request $request)
    {
        $participant = $request->attributes->get('pwa.participant');
        abort_unless($participant, 401);
        abort_unless(SendDrawWebPush::enabled(), 503);

        $subscription = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:2048'],
            'keys' => ['required', 'array:p256dh,auth'],
            'keys.p256dh' => ['required', 'regex:/^[A-Za-z0-9_-]{87}$/D'],
            'keys.auth' => ['required', 'regex:/^[A-Za-z0-9_-]{22}$/D'],
        ]);

        $endpoint = parse_url($subscription['endpoint']);
        $host = strtolower($endpoint['host'] ?? '');
        $trustedHost = in_array($host, ['fcm.googleapis.com', 'updates.push.services.mozilla.com'], true)
            || str_ends_with($host, '.push.apple.com') || str_ends_with($host, '.notify.windows.com');

        if (!$trustedHost || isset($endpoint['user']) || isset($endpoint['fragment'])
            || ($endpoint['port'] ?? 443) !== 443) {
            throw ValidationException::withMessages(['endpoint' => 'Serviço de notificações incompatível.']);
        }

        DB::transaction(function () use ($participant, $subscription, $request) {
            abort_unless(ParticipantAccess::members($request)->lockForUpdate()->find($participant->id), 401);
            $record = ParticipantPushSubscription::firstOrCreate(
                ['endpoint_hash' => hash('sha256', $subscription['endpoint'])],
                ['participant_id' => $participant->id, 'subscription' => $subscription],
            );
            abort_unless($record->participant_id === $participant->id, 409);
            $record->update(['subscription' => $subscription]);
        });

        return response()->noContent();
    }

    public function unsubscribe(Request $request)
    {
        $participant = $request->attributes->get('pwa.participant');
        abort_unless($participant, 401);
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2048']]);

        DB::transaction(function () use ($participant, $data, $request) {
            abort_unless(ParticipantAccess::members($request)->lockForUpdate()->find($participant->id), 401);
            ParticipantPushSubscription::where('participant_id', $participant->id)
                ->where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();
        });

        return response()->noContent();
    }
}
