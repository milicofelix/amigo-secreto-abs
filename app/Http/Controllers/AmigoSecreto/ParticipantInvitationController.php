<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Services\AssistedParticipantWhatsApp;
use App\Services\ParticipantInvitation;
use App\Services\ParticipantPhone;
use App\Services\ParticipantWhatsApp;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;

class ParticipantInvitationController extends Controller
{
    public function show(Request $request, Group $group, Participant $participant, ParticipantInvitation $invitations, AssistedParticipantWhatsApp $assistance)
    {
        $origin = $this->getOrigin($request);
        $verified = $participant->requiresVerifiedIdentity();
        $requiresEmail = $verified && !$participant->identity_id && !$participant->drawVerificationPhoneHash();
        $revealOnly = $invitations->usesOneTimeReveal($participant);
        $assistedPhone = !ParticipantWhatsApp::enabled() && $verified
            && ($participant->identity_id
                ? $participant->identity?->phone_hash && !$participant->identity->email_hash
                : $participant->drawVerificationPhoneHash() && !$participant->drawVerificationEmailHash());
        $assistedRequests = $assistedPhone ? $assistance->pending($participant) : [];
        if ($request->boolean('atualizar_codigos') && $request->ajax()) {
            abort_unless($assistedPhone, 403);

            return response()->view('amigo-secreto.participants.whatsapp-requests', compact('assistedRequests'))
                ->header('Cache-Control', 'private, no-store')
                ->header('Referrer-Policy', 'no-referrer');
        }

        $assistedAccessUrl = $assistedPhone && $participant->identity_id
            ? route('participant.identity', ['grupo' => $group->id]).'#whatsapp' : null;
        $revealCode = ParticipantInvitation::isRevealCode($participant->invite_code);
        $revealDrawId = ($revealOnly || $revealCode || ($assistedPhone && !$participant->identity_id))
            ? $participant->activeAssignments()->latest('id')->value('draw_id') : null;
        $canIssueReveal = $revealDrawId && !$participant->first_revealed_at;
        $activeRevealCode = $revealCode && $canIssueReveal && str_ends_with($participant->invite_code, '-'.$revealDrawId)
            && $participant->hasActiveInvite() && !$participant->identity_id;
        $needsReplacement = $verified && !$participant->identity_id && $participant->hasActiveInvite()
            && !$activeRevealCode && !$participant->invite_identity_hash && ($requiresEmail || !$participant->invite_identity_phone_hash);
        $code = !$participant->identity_id && !$needsReplacement && $participant->hasActiveInvite() ? $participant->invite_code : null;
        $phoneInvite = $code && !$activeRevealCode && !$participant->invite_identity_hash && $participant->invite_identity_phone_hash;
        $url = $code ? ($verified && !$activeRevealCode ? route('participant.identity').'#ingresso=' : route('pwa.participant').'#convite=').$code
            .($phoneInvite ? '&canal=whatsapp' : '') : null;
        $qr = $url ? (new PngWriter())->write(QrCode::create($url)->setSize(430)->setMargin(20))->getDataUri() : null;
        $phone = $url && $verified ? ParticipantPhone::normalize($participant->whatsapp) : null;
        $verificationContact = $participant->invite_identity_hash ? 'seu e-mail cadastrado' : 'seu celular cadastrado';
        $shareText = $activeRevealCode
            ? "Abra o link e confirme a consulta quando estiver pronto. O resultado pode ser consultado uma única vez.\n{$url}"
            : "Abra o link e confirme {$verificationContact} para acessar o grupo. Código de ingresso: {$code}\n{$url}";
        $whatsAppShareUrl = $phone ? 'https://wa.me/'.$phone.'?text='.rawurlencode(
            "Olá, {$participant->name}! Você recebeu um convite para o Amigo Secreto do grupo {$group->name}.\n\n".$shareText
        ) : null;

        return response()->view('amigo-secreto.participants.qr-premium', compact(
            'group', 'participant', 'verified', 'requiresEmail', 'revealOnly', 'canIssueReveal', 'activeRevealCode', 'needsReplacement',
            'code', 'url', 'qr', 'whatsAppShareUrl', 'origin', 'assistedPhone', 'assistedRequests', 'assistedAccessUrl'
        ))->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function store(Request $request, Group $group, Participant $participant, ParticipantInvitation $invitations)
    {
        $parameters = [$group, $participant, 'origem' => $this->getOrigin($request)];
        if (!$invitations->issue($participant, replace: true, revealOnly: $request->boolean('reveal_only'))) {
            return redirect()->route('participants.qr', $parameters)
                ->with('invite_status', 'A conta desta participação já foi confirmada.');
        }

        return redirect()->route('participants.qr', $parameters)
            ->with('invite_status', 'Convite pronto. Você pode voltar a esta tela para copiar o link.');
    }

    public function destroy(Request $request, Group $group, Participant $participant, ParticipantInvitation $invitations)
    {
        $invitations->revoke($participant);

        return redirect()->route('participants.qr', [$group, $participant, 'origem' => $this->getOrigin($request)])
            ->with('invite_status', 'Convite revogado. As sessões que usavam esse convite foram encerradas.');
    }

    private function getOrigin(Request $request): ?string
    {
        return $request->query('origem') === 'sorteio' ? 'sorteio' : null;
    }
}
