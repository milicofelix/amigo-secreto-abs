<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Jobs\SendParticipantIdentityLink;
use App\Jobs\SendParticipantWhatsAppCode;
use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantJoinRequest;
use App\Models\AmigoSecreto\ParticipantIdentityLink;
use App\Services\ParticipantAccess;
use App\Services\ParticipantInvitation;
use App\Services\ParticipantPhone;
use App\Services\ParticipantWhatsApp;
use App\Services\VerifiedParticipantIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ParticipantIdentityController extends Controller
{
    public function show(Request $request)
    {
        $identity = $request->attributes->get('participant.identity');
        $members = $identity?->participants()->with('group:id,name')->orderBy('id')->get() ?? collect();

        $pending = $identity ? ParticipantJoinRequest::with('group:id,name')
            ->where('identity_id', $identity->id)->where('status', 'pending')->get() : collect();

        $whatsAppEnabled = ParticipantWhatsApp::enabled();
        $whatsAppPending = $whatsAppEnabled && $request->session()->get('participant_whatsapp.expires', 0) > now()->timestamp;

        return view('amigo-secreto.pwa.identity', compact('identity', 'members', 'pending', 'whatsAppEnabled', 'whatsAppPending'));
    }

    public function requestLink(Request $request, ParticipantInvitation $invitations)
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'invite' => ['nullable', 'string', 'regex:/\A[A-Za-z0-9]{24}\z/'],
        ], ['email.email' => 'Informe um e-mail válido.']);
        $invite = $data['invite'] ?? null;
        $group = $invite ? Group::where('join_invite_hash', hash('sha256', $invite))->first() : null;
        if ($group && $group->draws()->where('status', 'completed')->exists()) {
            throw ValidationException::withMessages(['invite' => 'Este grupo já realizou o primeiro sorteio. As solicitações de ingresso estão encerradas.']);
        }
        if ($invite && !$invitations->isActiveIngressCode($invite)) {
            throw ValidationException::withMessages(['invite' => 'O convite pode ter sido usado, vencido ou revogado. Se já entrou no grupo, selecione Entrar por e-mail para receber um novo link.']);
        }

        return $this->sendLink($data['email'], $invite);
    }

    public function verify(Request $request, VerifiedParticipantIdentity $identities)
    {
        $token = $request->validate(['token' => ['required', 'string', 'regex:/\A[A-Za-z0-9]{48}\z/']])['token'];
        try {
            $data = $request->validate([
                'name' => ['nullable', 'string', 'max:255'],
                'whatsapp' => ['nullable', 'string', 'max:32'],
                'confirmation_email' => ['nullable', 'email:rfc', 'max:255'],
            ]);
            $result = $identities->redeem(
                $token, $request->attributes->get('participant.identity'), $data['name'] ?? null,
                $data['whatsapp'] ?? null, $data['confirmation_email'] ?? null
            );
        } catch (ValidationException $exception) {
            if ($request->expectsJson() || !$exception->validator->errors()->hasAny(['name', 'whatsapp', 'confirmation_email'])) {
                throw $exception;
            }

            return redirect()->to(route('participant.identity').'#validar='.$token.'&modo=grupo')
                ->withErrors($exception->validator)
                ->withInput(array_filter($request->only(['name', 'whatsapp', 'confirmation_email']), 'is_string'));
        }

        return $this->complete($request, $result);
    }

    public function requestPhone(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'invite' => ['nullable', 'string', 'regex:/\A[A-Za-z0-9]{24}\z/'],
        ]);

        return $this->sendPhoneCode($request, $data['phone'], $data['invite'] ?? null);
    }

    public function changePhone(Request $request)
    {
        $identity = $request->attributes->get('participant.identity');
        abort_unless($identity, 401);
        $data = $request->validate(['phone' => ['required', 'string', 'max:32']]);

        return $this->sendPhoneCode($request, $data['phone'], null, $identity->id, $identity->session_version);
    }

    public function verifyPhone(Request $request, VerifiedParticipantIdentity $identities)
    {
        abort_unless(ParticipantWhatsApp::enabled(), 503);
        $data = $request->validate([
            'otp' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);
        $pending = $request->session()->get('participant_whatsapp');
        if (!$pending || $pending['expires'] <= now()->timestamp) {
            throw ValidationException::withMessages(['otp' => 'Solicite um novo código neste navegador.']);
        }

        return $this->complete($request, $identities->redeemPhone(
            $pending['challenge'], $data['otp'], $request->attributes->get('participant.identity'), $data['name'] ?? null
        ));
    }

    private function complete(Request $request, array $result)
    {
        [$identity, $member, $outcome] = $result;
        $request->session()->forget('participant_whatsapp');
        if ($member === null) {
            $members = $identity->participants()->orderBy('id')->limit(2)->pluck('id');
            $member = $members->count() === 1 ? $members->first() : null;
        }
        ParticipantAccess::authenticate($request, $identity, $member);

        if (in_array($outcome, ['submitted', 'updated'], true)) {
            return redirect()->route('participant.identity')->with('identity_status', $outcome === 'updated'
                ? 'Dados da solicitação atualizados. O ingresso segue aguardando a aprovação do organizador.'
                : 'Solicitação enviada ao organizador. Acompanhe o status em Meus grupos.');
        }

        return redirect()->route($request->session()->has('participant_identity.member') ? 'pwa.participant' : 'participant.identity')
            ->with('identity_status', match ($outcome) {
                'existing' => 'Este contato já está cadastrado no grupo. Você entrou na participação existente.',
                'joined' => 'Acesso ao grupo confirmado.',
                default => 'Acesso confirmado.',
            });
    }

    private function sendPhoneCode(Request $request, string $number, ?string $invite, ?int $identityId = null, ?int $version = null)
    {
        abort_unless(ParticipantWhatsApp::enabled(), 503);
        $phone = ParticipantPhone::normalize($number);
        if (!$phone) {
            throw ValidationException::withMessages(['phone' => 'Informe um celular com DDD ou um número internacional com + e o código do país.']);
        }

        $contactKey = 'verified-participant-whatsapp:'.ParticipantPhone::hash($phone);
        RateLimiter::attempt($contactKey, 3, function () use ($request, $phone, $invite, $identityId, $version) {
            $old = $request->session()->get('participant_whatsapp.challenge');
            if ($old) {
                ParticipantIdentityLink::where('token_hash', hash('sha256', $old))->delete();
            }
            $challenge = Str::random(48);
            $expires = now()->addMinutes(5)->timestamp;
            $request->session()->put('participant_whatsapp', ['challenge' => $challenge, 'expires' => $expires, 'joining' => $invite !== null]);

            try {
                SendParticipantWhatsAppCode::dispatch($phone, $challenge, $invite ? hash('sha256', $invite) : null, $identityId, $version, $expires);
            } catch (\Throwable) {
                Log::warning('Falha ao iniciar a confirmação de identidade por WhatsApp.');
            }
        }, 900);

        return redirect()->route('participant.identity')->with('identity_status', 'Se o celular for elegível, você receberá um código pelo WhatsApp.');
    }

    public function select(Request $request)
    {
        abort_unless($request->attributes->has('participant.identity'), 401);
        $data = $request->validate(['participant_id' => ['required', 'integer']]);
        $member = ParticipantAccess::members($request)->findOrFail($data['participant_id']);
        $request->session()->put('participant_identity.member', $member->id);

        return redirect()->route('pwa.participant');
    }

    public function changeEmail(Request $request)
    {
        $identity = $request->attributes->get('participant.identity');
        abort_unless($identity, 401);
        $data = $request->validate(['new_email' => ['required', 'email:rfc', 'max:255']]);

        return $this->sendLink($data['new_email'], null, $identity->id, $identity->session_version);
    }

    private function sendLink(string $email, ?string $invite, ?int $identityId = null, ?int $version = null)
    {
        $url = route('participant.identity').($invite ? '#ingresso='.$invite : '');
        $response = redirect()->to($url);
        if ($invite) {
            $response->withInput(['email' => $email]);
        }

        if (!SendParticipantIdentityLink::mailIsAvailable()) {
            return $response->withErrors(['email' => 'O envio de e-mail está indisponível. Peça ao organizador para conferir a configuração do site e tente novamente.']);
        }

        $inviteHash = $invite ? hash('sha256', $invite) : null;
        $result = RateLimiter::attempt('verified-participant-email:'.Participant::emailLookupHash($email), 4, function () use ($email, $inviteHash, $identityId, $version) {
            try {
                SendParticipantIdentityLink::dispatch($email, $inviteHash, $identityId, $version);
            } catch (\Throwable) {
                Log::warning('Falha ao iniciar o envio do link de identidade do participante.');

                return 'failed';
            }
        }, 900);
        if ($result === false) {
            return $response->withErrors(['email' => 'O limite de solicitações foi atingido. Aguarde até 15 minutos antes de tentar novamente.']);
        }
        if ($result === 'failed') {
            return $response->withErrors(['email' => 'Não foi possível solicitar o e-mail de confirmação. Tente novamente em instantes.']);
        }

        $status = $invite
            ? 'Link de confirmação solicitado. Se o e-mail corresponder ao convite, a mensagem chegará nesse endereço. Confira a caixa de entrada e o spam e abra o link para entrar no grupo.'
            : 'Link de acesso solicitado. Se o e-mail estiver cadastrado, a mensagem chegará nesse endereço. Confira a caixa de entrada e o spam.';
        if (app()->isLocal() && SendParticipantIdentityLink::mailTransport() === 'log') {
            $status = 'Neste ambiente local, procure a mensagem mais recente destinada ao e-mail informado em storage/logs/laravel.log. Use o link dessa mensagem em até 15 minutos.';
        }

        if ($invite && $result === true) {
            $response->with('invite_link_requested', true);
        }

        return $response->with('identity_status', $status);
    }
}
