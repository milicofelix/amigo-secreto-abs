<?php

namespace App\Services;

use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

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
                ->whereHas('identity', fn ($identity) => $identity->where('session_version', $session['version']));
        }

        $legacy = $request->session()->get('pwa_participant');

        return Participant::allowsLegacyAccess()->withActiveInvite()
            ->whereKey($legacy['id'] ?? 0)->where('pwa_access_hash', $legacy['hash'] ?? '');
    }

    public static function authenticate(Request $request, ParticipantIdentity $identity, ?int $participantId): void
    {
        $request->session()->regenerate(true);
        $request->session()->forget('pwa_participant');
        $request->session()->put('participant_identity', [
            'id' => $identity->id,
            'version' => $identity->session_version,
            'expires' => now()->addDays(30)->timestamp,
            'member' => $participantId,
        ]);
    }
}
