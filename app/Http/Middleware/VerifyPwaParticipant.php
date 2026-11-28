<?php

namespace App\Http\Middleware;

use App\Services\ParticipantAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPwaParticipant
{
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();
        if ($session->has('participant_identity')) {
            $identity = ParticipantAccess::identity($request);
            if ($identity) {
                $request->attributes->set('participant.identity', $identity);
                $member = $session->get('participant_identity.member');
                if ($member) {
                    $participant = ParticipantAccess::members($request)->find($member);
                }
            } else {
                $session->forget('participant_identity');
            }
        } elseif ($session->has('pwa_participant')) {
            $participant = ParticipantAccess::members($request)->first();
            if (!$participant) {
                $session->forget('pwa_participant');
            }
        }

        if (isset($participant)) {
            $request->attributes->set('pwa.participant', $participant);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
