<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Jobs\SendDrawWebPush;
use App\Models\AmigoSecreto\Group;
use App\Services\ParticipantInvitation;
use App\Services\ParticipantAccess;
use App\Services\AnonymousDrawChat;
use App\Models\AmigoSecreto\ParticipantPushSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ParticipantPwaController extends Controller
{
    public function show(Request $request, AnonymousDrawChat $chat)
    {
        $participant = $request->attributes->get('pwa.participant');
        [$assignment, $hasActiveDraw, $chatTopics] = $participant?->group?->withDrawLock(function (Group $group) use ($participant, $request, $chat) {
            abort_unless(ParticipantAccess::members($request)->whereKey($participant->id)->exists(), 401);
            $assignment = $participant->activeAssignments()
                ->with(['receiver' => fn ($query) => $query->select('id', 'name', 'wishlist')->where('group_id', $participant->group_id)])
                ->latest('id')->first();

            if ($assignment?->receiver && !$participant->first_revealed_at) {
                ParticipantAccess::members($request)->whereKey($participant->id)->whereNull('first_revealed_at')
                    ->update(['first_revealed_at' => now()]);
            }

            $draw = $group->draws()->active()->latest('id')->first();
            $topics = $draw && $request->attributes->has('participant.identity') ? $chat->topics($draw->setRelation('group', $group), $participant) : [];

            return [$assignment, $draw !== null, $topics];
        }) ?? [null, false, []];

        return view('amigo-secreto.pwa.participant', compact('participant', 'assignment', 'hasActiveDraw', 'chatTopics'));
    }

    public function verify(Request $request, ParticipantInvitation $invitations)
    {
        $data = $request->validate(
            ['code' => ['required', 'string', 'regex:/\A(?:.{24}|[A-Za-z0-9]{48}|'.ParticipantInvitation::REVEAL_CODE_PATTERN.')\z/']],
            ['code.required' => 'Informe seu código privado.', 'code.regex' => 'Código privado inválido.'],
        );
        if (ParticipantInvitation::isRevealCode($data['code'])) {
            return response()->view('amigo-secreto.pwa.one-time-result', $invitations->redeemRevealCode($data['code']));
        }

        $participant = $invitations->redeem($data['code']);

        if (!$participant) {
            if ($invitations->isActiveIngressCode($data['code'])) {
                $channel = $invitations->isPhoneOnlyIngressCode($data['code']) ? '&canal=whatsapp' : '';

                return redirect()->to(route('participant.identity').'#ingresso='.$data['code'].$channel);
            }

            throw ValidationException::withMessages(['code' => 'Código inválido, já utilizado, revogado ou vencido. Se já faz parte do grupo, selecione Entrar por e-mail para solicitar um link de acesso.']);
        }

        if ($request->session()->has('participant_identity') || ($request->session()->has('pwa_participant')
            && $request->session()->get('pwa_participant.id') !== $participant->id)) {
            ParticipantAccess::revokePushDevice($request);
        }
        $request->session()->regenerate(true);
        $request->session()->forget('participant_identity');
        $request->session()->put('pwa_participant', ['id' => $participant->id, 'hash' => $participant->pwa_access_hash]);

        return redirect()->route('pwa.participant');
    }

    public function logout(Request $request)
    {
        $assistedGroup = $request->session()->has('participant_identity.assisted_member')
            ? $request->attributes->get('pwa.participant')?->group_id : null;
        ParticipantAccess::revokePushDevice($request);
        $request->session()->forget(['pwa_participant', 'participant_identity', 'participant_whatsapp']);
        $request->session()->regenerate(true);

        if ($assistedGroup) {
            return redirect()->to(route('participant.identity', ['grupo' => $assistedGroup]).'#whatsapp');
        }

        return redirect()->route('pwa.participant');
    }

    public function emailPreference(Request $request)
    {
        $participant = $request->attributes->get('pwa.participant');
        abort_unless($participant, 401);
        $data = $request->validate(['enabled' => ['required', 'boolean']]);

        $participant->group->withDrawLock(fn () => ParticipantAccess::members($request)->whereKey($participant->id)
            ->update(['draw_email_enabled' => (bool) $data['enabled']]));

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

        $device = ParticipantAccess::pushDeviceHash($request, create: true);
        $participant->group->withDrawLock(function () use ($participant, $subscription, $request, $device) {
            $member = ParticipantAccess::members($request)->lockForUpdate()->find($participant->id);
            abort_unless($member, 401);
            $identity = $request->session()->get('participant_identity');
            $binding = [
                'device_hash' => $device,
                'access_scope' => $member->inviteScope($identity['version'] ?? null),
                'access_expires_at' => $identity ? Carbon::createFromTimestamp($identity['expires'], config('app.timezone')) : $member->invite_expires_at,
            ];
            $record = ParticipantPushSubscription::firstOrCreate(
                ['endpoint_hash' => hash('sha256', $subscription['endpoint'])],
                ['participant_id' => $participant->id, 'subscription' => $subscription, ...$binding],
            );
            abort_unless((int) $record->participant_id === $participant->id && (!$record->device_hash || hash_equals($record->device_hash, $device)), 409);
            $record->update(['subscription' => $subscription, ...$binding]);
        });

        return response()->noContent();
    }

    public function unsubscribe(Request $request)
    {
        $participant = $request->attributes->get('pwa.participant');
        abort_unless($participant, 401);
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2048']]);

        $device = ParticipantAccess::pushDeviceHash($request);
        $participant->group->withDrawLock(function () use ($participant, $data, $request, $device) {
            abort_unless(ParticipantAccess::members($request)->lockForUpdate()->find($participant->id), 401);
            ParticipantPushSubscription::where('participant_id', $participant->id)
                ->where('device_hash', $device)
                ->where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();
        });

        return response()->noContent();
    }

    public function pushStatus(Request $request)
    {
        $participant = $request->attributes->get('pwa.participant');
        abort_unless($participant, 401);
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2048']]);
        $device = ParticipantAccess::pushDeviceHash($request);
        $record = $device ? ParticipantPushSubscription::where('participant_id', $participant->id)->where('device_hash', $device)
            ->where('endpoint_hash', hash('sha256', $data['endpoint']))->first() : null;

        return response()->json(['active' => $record?->matchesAccess($participant) ?? false]);
    }
}
