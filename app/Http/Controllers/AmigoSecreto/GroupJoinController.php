<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantJoinRequest;
use App\Services\ParticipantPhone;
use App\Services\VerifiedParticipantIdentity;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GroupJoinController extends Controller
{
    public function store(Group $group)
    {
        $group->modifyRoster(function (Group $locked) {
            abort_unless($locked->participant_identity_required_at && !$locked->draws()->where('status', 'completed')->exists(), 403);
            $code = Str::random(24);
            $locked->forceFill([
                'join_invite_code' => $code, 'join_invite_hash' => hash('sha256', $code),
                'join_invite_expires_at' => $locked->inviteExpiration(),
            ])->save();
        });

        return $this->backToJoin($group, 'Link geral gerado. Você pode compartilhá-lo com os participantes.');
    }

    public function destroy(Group $group)
    {
        $group->withDrawLock(fn (Group $locked) => $locked->forceFill([
            'join_invite_code' => null, 'join_invite_hash' => null, 'join_invite_expires_at' => null,
        ])->save());

        return $this->backToJoin($group, 'Link geral revogado. Solicitações já registradas continuam disponíveis.');
    }

    public function approve(Group $group, ParticipantJoinRequest $joinRequest, VerifiedParticipantIdentity $identities)
    {
        $status = $group->modifyRoster(function (Group $locked) use ($joinRequest, $identities) {
            abort_unless($locked->participant_identity_required_at && !$locked->draws()->where('status', 'completed')->exists(), 403);
            $request = $locked->joinRequests()->lockForUpdate()->findOrFail($joinRequest->id);
            if ($request->status !== 'pending') {
                return 'Esta solicitação já foi processada.';
            }
            if (!ParticipantJoinRequest::isValidName($request->name)) {
                throw ValidationException::withMessages(['roster' => 'Peça ao participante para abrir o link geral novamente e informar o nome completo.']);
            }

            $identity = $request->identity;
            $unlinked = $locked->participants()->whereNull('identity_id');
            $emailExists = $identity->email_hash && (clone $unlinked)->where('email_lookup_hash', $identity->email_hash)->exists();
            $phoneExists = $identity->phone_hash && $unlinked->whereNotNull('whatsapp')->select('id', 'whatsapp')->lazyById()
                ->contains(fn ($participant) => ParticipantPhone::lookupHash($participant->whatsapp) === $identity->phone_hash);

            if ($emailExists || $phoneExists) {
                throw ValidationException::withMessages(['roster' => 'Já existe um cadastro com este contato. Use o convite individual para confirmar o cadastro existente.']);
            }

            $member = $locked->participants()->firstOrNew(['identity_id' => $identity->id]);
            if (!$member->exists) {
                $member->forceFill([
                    'identity_id' => $identity->id, 'name' => $request->name,
                    'email' => $identity->email, 'whatsapp' => $identity->phone ? '+'.$identity->phone : $request->whatsapp,
                    'participation_status' => Participant::PARTICIPATION_CONFIRMED,
                ])->save();
                $identities->record('membership_verified', $identity->id, $locked->id, $member->id);
            }
            $request->update(['status' => 'approved', 'whatsapp' => null]);

            return 'Ingresso aprovado para '.$member->name.'.';
        });

        return $this->backToJoin($group, $status);
    }

    private function backToJoin(Group $group, string $status)
    {
        return redirect()->to(route('groups.edit', $group).'#ingresso-no-grupo')->with('join_status', $status);
    }
}
