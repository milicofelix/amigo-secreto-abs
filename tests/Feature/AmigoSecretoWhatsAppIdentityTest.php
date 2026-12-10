<?php

namespace Tests\Feature;

use App\Models\AmigoSecreto\ParticipantIdentityLink;
use App\Services\ParticipantInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\HasOrganizerGroups;
use Tests\TestCase;

class AmigoSecretoWhatsAppIdentityTest extends TestCase
{
    use HasOrganizerGroups, RefreshDatabase;

    public function test_organizer_can_share_an_email_verified_invite_manually_with_whatsapp_auth_disabled(): void
    {
        $this->fakeWhatsApp();
        config(['services.whatsapp.auth_enabled' => false]);
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo de teste']);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $member = $group->participants()->create(['name' => 'Ana', 'email' => 'ana@example.test', 'whatsapp' => '(11) 99999-0011']);
        $code = app(ParticipantInvitation::class)->issue($member);

        $this->get(route('participants.qr', [$group, $member]))->assertOk()
            ->assertSee('Compartilhar')
            ->assertViewHas('whatsAppShareUrl', fn ($url) => str_starts_with($url, 'https://wa.me/5511999990011?text=')
                && str_contains(rawurldecode($url), route('participant.identity').'#ingresso='.$code));
        $this->assertNull($member->fresh()->invite_identity_phone_hash);
        $this->post(route('participant.identity.whatsapp'), ['phone' => '11999990011', 'invite' => $code])->assertRedirect();
        $this->assertDatabaseCount('participant_identity_links', 0);
        Http::assertNothingSent();
    }

    public function test_whatsapp_can_verify_and_recover_an_identity_without_email(): void
    {
        $this->fakeWhatsApp();
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo com WhatsApp', 'collective_reveal_at' => now()->addDay()]);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $member = $group->participants()->create(['name' => 'Ana', 'whatsapp' => '(11) 99999-0011']);
        $other = $group->participants()->create(['name' => 'Bia']);
        $invite = app(ParticipantInvitation::class)->issue($member);
        $form = route('participant.identity.whatsapp');
        $verify = route('participant.identity.whatsapp.verify');

        $this->post($form, ['phone' => '11999990022', 'invite' => $invite])->assertRedirect();
        Http::assertNothingSent();
        $this->post(route('pwa.participant.verify'), ['code' => $invite])
            ->assertRedirect(route('participant.identity').'#ingresso='.$invite.'&canal=whatsapp')
            ->assertSessionMissing('participant_identity')->assertSessionMissing('pwa_participant');
        Http::assertNothingSent();
        $this->post($form, ['phone' => '+55 (11) 99999-0011', 'invite' => $invite])->assertRedirect();
        $this->get(route('participant.identity'))->assertSee('Código de 6 dígitos recebido no WhatsApp');
        Http::assertSent(fn (Request $message) => $message->url() === 'https://graph.facebook.com/v27.0/100/messages'
            && $message['to'] === '5511999990011'
            && $message['template']['name'] === 'confirmar_participante'
            && $message['template']['components'][0]['parameters'] === $message['template']['components'][1]['parameters']);

        $code = $this->lastCode();
        $proof = ParticipantIdentityLink::sole();
        $this->assertNotSame($code, $proof->otp_hash);
        $this->assertNotSame('5511999990011', $proof->getRawOriginal('phone'));
        $this->post($verify, ['otp' => $code === '000000' ? '000001' : '000000'])->assertSessionHasErrors('otp');
        $this->assertNull(session()->getOldInput('otp'));
        $this->assertSame(1, $proof->fresh()->otp_attempts);
        $this->post($verify, ['otp' => $code])->assertRedirect(route('pwa.participant'));
        $member = $member->fresh();
        $this->assertNull($member->identity->email);
        $this->assertSame('5511999990011', $member->identity->phone);
        $this->assertNull($member->pwa_access_hash);

        $draw = $group->draws()->create(['drawn_at' => now(), 'status' => 'completed']);
        $draw->assignments()->create(['giver_id' => $member->id, 'receiver_id' => $other->id]);
        $this->get(route('pwa.participant'))->assertSee('Você tirou')->assertSee('Bia');
        $this->post(route('pwa.participant.logout'));
        $this->post($verify, ['otp' => $code])->assertSessionHasErrors('otp');
        $this->post($form, ['phone' => '11999990011'])->assertRedirect();
        $this->post($verify, ['otp' => $this->lastCode()])->assertRedirect(route('pwa.participant'));
        $this->get(route('pwa.participant'))->assertSee('Você tirou');
    }

    public function test_organizer_can_draw_a_phone_only_participant_before_whatsapp_verification_is_enabled(): void
    {
        $this->fakeWhatsApp();
        config(['services.whatsapp.auth_enabled' => false]);
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo com participantes sem e-mail']);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $member = $group->participants()->create(['name' => 'Ana', 'whatsapp' => '(11) 99999-0011']);
        $other = $group->participants()->create(['name' => 'Bia', 'email' => 'bia@example.test']);

        $this->patchJson(route('participants.respond', [$group, $member]), ['response' => 'confirmed'])->assertOk();
        $this->patchJson(route('participants.respond', [$group, $other]), ['response' => 'confirmed'])
            ->assertOk()->assertJsonPath('draw_blocked', false);
        $this->get(route('groups.edit', $group))->assertOk()->assertSee('Quem só tem celular pode participar do sorteio.');
        $this->post(route('participants.invite.store', [$group, $member]), ['reveal_only' => '1'])->assertSessionHasErrors('invite');
        $this->postJson(route('draw.check', $group))->assertOk();
        $this->post(route('draw.store', $group))->assertRedirect(route('draw.show', $group));
        $this->assertNull($member->fresh()->identity_id);
        $this->assertNotNull($member->fresh()->expected_identity_phone_hash);
        Http::assertNothingSent();

        config(['services.whatsapp.auth_enabled' => true]);
        $invite = app(ParticipantInvitation::class)->issue($member);
        $this->assertNotNull($invite);
        $this->post(route('participant.identity.whatsapp'), ['phone' => '11999990022', 'invite' => $invite])->assertRedirect();
        Http::assertNothingSent();
        $this->post(route('participant.identity.whatsapp'), ['phone' => '11999990011', 'invite' => $invite])->assertRedirect();
        $this->post(route('participant.identity.whatsapp.verify'), ['otp' => $this->lastCode()])->assertRedirect(route('pwa.participant'));
        $this->get(route('pwa.participant'))->assertSee('Você tirou')->assertSee('Bia');
    }

    public function test_manual_code_reveals_only_once_and_does_not_open_a_participant_session(): void
    {
        config(['services.whatsapp.auth_enabled' => false]);
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo com código de revelação']);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $member = $group->participants()->create(['name' => 'Ana', 'whatsapp' => '(11) 99999-0011']);
        $other = $group->participants()->create(['name' => 'Bia', 'email' => 'bia@example.test']);
        $this->patchJson(route('participants.respond', [$group, $member]), ['response' => 'confirmed'])->assertOk();
        $this->patchJson(route('participants.respond', [$group, $other]), ['response' => 'confirmed'])->assertOk();
        $this->post(route('draw.store', $group))->assertRedirect(route('draw.show', $group));

        $inviteRoute = route('participants.invite.store', [$group, $member]);
        $this->post($inviteRoute, ['reveal_only' => '1'])->assertSessionHas('invite_status');
        $code = $member->fresh()->invite_code;
        $this->get(route('participants.qr', [$group, $member]))->assertSee('#convite='.$code);
        $this->assertNull($member->fresh()->first_revealed_at);

        $verify = route('pwa.participant.verify');
        $this->post($verify, ['code' => $code])->assertOk()->assertSee('Você tirou Bia!')
            ->assertSessionMissing('pwa_participant')->assertSessionMissing('participant_identity');
        $this->assertNotNull($member->fresh()->first_revealed_at);
        $this->get(route('draw.show', $group))->assertSee('Consultou em');
        $this->post($verify, ['code' => $code])->assertSessionHasErrors('code');
        $this->post($inviteRoute, ['reveal_only' => '1'])->assertSessionHasErrors('invite');
    }

    public function test_assisted_whatsapp_can_join_and_recover_only_the_requested_group(): void
    {
        $this->fakeWhatsApp();
        config(['services.whatsapp.auth_enabled' => false]);
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo com acesso assistido']);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $otherGroup = $this->ownedGroup(['name' => 'Outro grupo']);
        $member = $group->participants()->create(['name' => 'Ana', 'whatsapp' => '11999990011']);
        $qr = route('participants.qr', [$group, $member]);
        $form = route('participant.identity.whatsapp');
        $verify = route('participant.identity.whatsapp.verify');
        $invite = app(ParticipantInvitation::class)->issue($member);

        $inviteUrl = route('participant.identity').'#ingresso='.$invite.'&canal=whatsapp';
        $this->post($form, ['phone' => '11999990011'])
            ->assertRedirect(route('participant.identity').'#whatsapp')
            ->assertSessionHasErrors('phone')
            ->assertSessionMissing('participant_whatsapp');
        $this->get(route('participant.identity'))->assertDontSee('Referência da solicitação');
        $this->post($form, ['phone' => '1199990011', 'invite' => $invite])
            ->assertRedirect($inviteUrl)->assertSessionHasErrors('phone');
        $this->post($form, ['phone' => '11999990022', 'invite' => $invite])
            ->assertRedirect($inviteUrl)->assertSessionHasErrors('phone')->assertSessionMissing('participant_whatsapp');
        $this->assertDatabaseCount('participant_identity_links', 0);
        $refresh = $qr.'?atualizar_codigos=1';
        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];
        $this->get($refresh, $ajax)->assertOk()->assertSee('Nenhum código pendente');
        $this->post($form, ['phone' => '11999990011', 'invite' => $invite])
            ->assertRedirect($inviteUrl)->assertSessionHas('identity_status');
        $proof = ParticipantIdentityLink::sole();
        $pending = session('participant_whatsapp');
        $this->get(route('participant.identity'))->assertSee($proof->assistedReference())->assertSee($invite);
        $this->get($qr)->assertSee($proof->assistedReference())->assertSee('Código de 6 dígitos')
            ->assertViewHas('assistedRequests', fn ($requests) => str_starts_with($requests[0]['url'], 'https://wa.me/5511999990011?text='));
        $this->get($refresh, $ajax)->assertOk()->assertViewIs('amigo-secreto.participants.whatsapp-requests')
            ->assertSee($proof->assistedReference())->assertDontSee('QR Code do convite');
        $this->withSession(['participant_whatsapp' => null])->post($verify, ['otp' => $proof->assisted_code])
            ->assertSessionHasErrors('otp');
        $this->withSession(['participant_whatsapp' => $pending])->post($verify, ['otp' => $proof->assisted_code])
            ->assertRedirect(route('pwa.participant'))->assertSessionHas('participant_identity.assisted_member', $member->id);
        $this->assertDatabaseCount('participant_identity_links', 0);
        $this->get($refresh, $ajax)->assertOk()->assertSee('Nenhum código pendente');
        $this->assertDatabaseHas('participant_identity_events', ['participant_id' => $member->id, 'type' => 'assisted_whatsapp_access']);

        $recovery = route('participant.identity', ['grupo' => $group->id]).'#whatsapp';
        $this->post(route('pwa.participant.logout'))->assertRedirect($recovery)->assertSessionMissing('participant_identity');
        $other = $otherGroup->participants()->create(['name' => 'Outra participação']);
        $other->forceFill(['identity_id' => $member->fresh()->identity_id])->save();
        $this->post($form, ['phone' => '11999990011', 'group_id' => $group->id])->assertRedirect($recovery);
        $proof = ParticipantIdentityLink::sole();
        $this->assertSame($member->id, $proof->assisted_participant_id);

        Auth::logout();
        $this->get($qr)->assertRedirect(route('login'));
        $this->get($refresh, $ajax)->assertRedirect(route('login'));
        $this->post($verify, ['otp' => $proof->assisted_code])->assertRedirect(route('pwa.participant'));
        $this->get(route('participant.identity'))->assertSee($group->name)->assertDontSee($otherGroup->name);
        $this->post(route('participant.identity.select'), ['participant_id' => $other->id])->assertNotFound();
        $this->post(route('participant.identity.email'), ['new_email' => 'outra@example.test'])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_expired_challenges_and_a_sixth_attempt_cannot_authenticate(): void
    {
        $this->fakeWhatsApp();
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo com convite']);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $member = $group->participants()->create(['name' => 'Ana', 'whatsapp' => '11999990011']);
        $invite = app(ParticipantInvitation::class)->issue($member);

        $form = route('participant.identity.whatsapp');
        $verify = route('participant.identity.whatsapp.verify');
        $this->post($form, ['phone' => '11999990011', 'invite' => $invite]);
        $code = $this->lastCode();
        $wrong = $code === '000000' ? '000001' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post($verify, ['otp' => $wrong])->assertSessionHasErrors('otp');
        }
        $this->post($verify, ['otp' => $code])->assertSessionHasErrors('otp');

        $this->post($form, ['phone' => '11999990011', 'invite' => $invite]);
        $this->travel(5)->minutes();
        $this->post($verify, ['otp' => $this->lastCode()])->assertSessionHasErrors('otp');
        $this->assertNull($member->fresh()->identity_id);
    }

    public function test_general_invite_can_approve_a_phone_only_account_and_its_holder_can_change_number(): void
    {
        $this->fakeWhatsApp();
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo com link geral']);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $group->participants()->create(['name' => 'Sem contato']);
        $this->post(route('groups.join.store', $group))->assertRedirect();
        $this->post(route('participant.identity.whatsapp'), [
            'phone' => '11999990011', 'invite' => $group->fresh()->join_invite_code,
        ])->assertRedirect();

        $verify = route('participant.identity.whatsapp.verify');
        $this->post($verify, ['otp' => $this->lastCode(), 'name' => 'Ana'])
            ->assertRedirect(route('participant.identity'));
        $join = $group->joinRequests()->sole();
        $this->post(route('groups.join.approve', [$group, $join]))->assertRedirect()->assertSessionHasNoErrors();
        $member = $group->participants()->where('identity_id', $join->identity_id)->sole();

        $this->post(route('participant.identity.phone'), ['phone' => '11999990044'])->assertRedirect();
        $this->post($verify, ['otp' => $this->lastCode()])->assertRedirect(route('pwa.participant'));
        $this->assertSame('5511999990044', $member->fresh()->identity->phone);
        $this->assertDatabaseHas('participant_identity_events', ['identity_id' => $join->identity_id, 'type' => 'phone_changed']);
    }

    private function fakeWhatsApp(): void
    {
        config([
            'services.whatsapp.auth_enabled' => true,
            'services.whatsapp.auth_api_url' => 'https://graph.facebook.com/v27.0',
            'services.whatsapp.token' => 'segredo-ficticio',
            'services.whatsapp.phone_id' => '100',
            'services.whatsapp.auth_template' => 'confirmar_participante',
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]])]);
    }

    private function lastCode(): string
    {
        return Http::recorded()->last()[0]['template']['components'][0]['parameters'][0]['text'];
    }
}
