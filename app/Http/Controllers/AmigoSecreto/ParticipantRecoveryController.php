<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Jobs\SendParticipantRecovery;
use App\Jobs\SendParticipantIdentityLink;
use App\Models\AmigoSecreto\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class ParticipantRecoveryController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = trim($data['email']);
        $response = redirect()->route('pwa.participant')->withInput(['email' => $email]);
        if (!SendParticipantIdentityLink::mailIsAvailable()) {
            return $response->withErrors(['email' => 'O envio de e-mail está indisponível. Tente novamente mais tarde.']);
        }

        $result = RateLimiter::attempt('participant-recovery:'.Participant::emailLookupHash($email), 3, function () use ($email) {
            try {
                SendParticipantRecovery::dispatch($email);
            } catch (\Throwable) {
                Log::warning('Falha ao iniciar a recuperação de acesso do participante.');

                return 'failed';
            }
        }, 900);
        if ($result === false) {
            return $response->withErrors(['email' => 'O limite de solicitações foi atingido. Aguarde até 15 minutos e tente novamente.']);
        }
        if ($result === 'failed') {
            return $response->withErrors(['email' => 'Não foi possível solicitar o link de acesso. Tente novamente em instantes.']);
        }

        $status = 'Link de acesso solicitado. Se houver acesso associado a esse e-mail, você receberá a mensagem «Recupere seu acesso ao Amigo Secreto». Confira a caixa de entrada e o spam.';
        if (app()->isLocal() && SendParticipantIdentityLink::mailTransport() === 'log') {
            $status = 'Neste ambiente local, o link elegível fica em storage/logs/laravel.log. Procure por «Recupere seu acesso ao Amigo Secreto» e confira o destinatário.';
        }

        return $response->with('recovery_status', $status);
    }
}
