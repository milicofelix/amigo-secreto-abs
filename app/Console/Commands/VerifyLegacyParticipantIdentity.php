<?php

namespace App\Console\Commands;

use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Services\ParticipantPhone;
use App\Services\ParticipantWhatsApp;
use App\Services\VerifiedParticipantIdentity;
use Illuminate\Console\Command;

class VerifyLegacyParticipantIdentity extends Command
{
    protected $signature = 'amigo-secreto:identidade-grupo {group} {participant?} {contact?}
        {--activate : Finaliza a transição do grupo após todas as vinculações}';

    protected $description = 'Autoriza um contato conferido para vinculação de uma participação antiga';

    public function handle(VerifiedParticipantIdentity $identities): int
    {
        $group = Group::find($this->argument('group'));
        if (!$group) {
            $this->error('Grupo inexistente.');

            return self::FAILURE;
        }

        $message = $group->withDrawLock(function (Group $locked) use ($identities) {
            if ($this->option('activate')) {
                if ($locked->participants()->whereNull('identity_id')->exists()) {
                    return 'O grupo ainda tem participações sem conta vinculada.';
                }

                if (!$locked->participant_identity_required_at) {
                    $locked->forceFill(['participant_identity_required_at' => now()])->save();
                    $identities->record('group_migrated', null, $locked->id);
                }

                return null;
            }

            $contact = trim((string) $this->argument('contact'));
            $emailHash = strlen($contact) <= 255 && filter_var($contact, FILTER_VALIDATE_EMAIL) ? Participant::emailLookupHash($contact) : null;
            $phoneHash = !$emailHash ? ParticipantPhone::lookupHash($contact) : null;
            $participant = $locked->participants()->find($this->argument('participant'));
            if (!$participant || $participant->identity_id || (!$emailHash && !$phoneHash)) {
                return 'Informe uma participação sem vínculo deste grupo e um e-mail ou celular válido conferido com o titular.';
            }

            if ($phoneHash && !ParticipantWhatsApp::enabled()) {
                return 'Configure o modelo de autenticação do WhatsApp antes de autorizar a transição pelo celular.';
            }

            $participant->forceFill(['expected_identity_hash' => $emailHash, 'expected_identity_phone_hash' => $phoneHash,
                'invite_identity_hash' => null, 'invite_identity_phone_hash' => null])->save();
            $identities->record('legacy_contact_confirmed', null, $locked->id, $participant->id);

            return null;
        });

        if ($message) {
            $this->error($message);

            return self::FAILURE;
        }

        $this->info($this->option('activate') ? 'Grupo com identidade verificada ativada.' : 'Contato autorizado. Emita o convite individual pelo painel.');

        return self::SUCCESS;
    }
}
