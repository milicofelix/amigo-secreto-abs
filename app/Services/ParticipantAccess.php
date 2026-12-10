<?php

namespace App\Services;

use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantIdentity;
use App\Models\AmigoSecreto\ParticipantPushSubscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ParticipantAccess
{
    public static function identity(Request $request): ?ParticipantIdentity
    {
        $session = $request->session()->get('participant_identity');
        if (!$session || ($session['expires'] ?? 0) <= now()->timestamp) {
            return null;
        }

        return ParticipantIdentity::whereKey($session['id'])->where('session_version', $session['version'])->first();
    }

    public static function members(Request $request): Builder
    {
        $session = $request->session()->get('participant_identity');
        if ($session && ($session['expires'] ?? 0) > now()->timestamp) {
            return Participant::where('identity_id', $session['id'])
                ->whereHas('identity', fn ($identity) => $identity->where('session_version', $session['version']))
                ->when(isset($session['assisted_member']), fn ($query) => $query->whereKey($session['assisted_member']));
        }

        $legacy = $request->session()->get('pwa_participant');

        return Participant::allowsLegacyAccess()->withActiveInvite()
            ->whereKey($legacy['id'] ?? 0)->where('pwa_access_hash', $legacy['hash'] ?? '');
    }

    public static function authenticate(Request $request, ParticipantIdentity $identity, ?int $participantId, bool $assisted = false): void
    {
        if ($request->session()->has('pwa_participant') || ($request->session()->has('participant_identity')
            && ($request->session()->get('participant_identity.id') !== $identity->id
                || $request->session()->get('participant_identity.assisted_member') !== ($assisted ? $participantId : null)))) {
            self::revokePushDevice($request);
        }
        $request->session()->regenerate(true);
        $request->session()->forget('pwa_participant');
        $request->session()->put('participant_identity', [
            'id' => $identity->id,
            'version' => $identity->session_version,
            'expires' => now()->addDays(30)->timestamp,
            'member' => $participantId,
            'assisted_member' => $assisted ? $participantId : null,
        ]);
    }

    public static function pushDeviceHash(Request $request, bool $create = false): ?string
    {
        $device = $request->session()->get('participant_push_device');
        if (!$device && $create) {
            $device = Str::random(48);
            $request->session()->put('participant_push_device', $device);
        }

        return $device ? hash('sha256', $device) : null;
    }

    public static function revokePushDevice(Request $request): void
    {
        $device = self::pushDeviceHash($request);
        if (!$device) {
            return;
        }

        $subscriptions = ParticipantPushSubscription::where('device_hash', $device);
        $groups = Group::whereHas('participants', fn ($participants) => $participants->whereIn(
            'id', (clone $subscriptions)->select('participant_id')
        ));
        foreach ($groups->lazyById() as $group) {
            $group->withDrawLock(fn (Group $locked) => (clone $subscriptions)
                ->whereIn('participant_id', $locked->participants()->select('id'))->delete());
        }
    }
}
