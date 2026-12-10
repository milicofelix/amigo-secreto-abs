<?php

namespace Tests\Feature;

use App\Jobs\SendParticipantIdentityLink;
use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantIdentity;
use App\Services\ParticipantInvitation;
use App\Services\VerifiedParticipantIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\HasOrganizerGroups;
use Tests\TestCase;

class AmigoSecretoVerifiedIdentityTest extends TestCase
{
    use HasOrganizerGroups, RefreshDatabase;

    public function test_invite_and_organizer_session_cannot_reveal_a_verified_members_result(): void
    {
        $organizer = $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo protegido', 'collective_reveal_at' => now()->addDays(2), 'collective_reveal_timezone' => config('app.timezone')]);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $member = $group->participants()->create(['name' => 'Ana', 'email' => 'ana@example.test']);
        $other = $group->participants()->create(['name' => 'Bia', 'email' => 'bia@example.test']);
        $invite = app(ParticipantInvitation::class)->issue($member);
        $otherInvite = app(ParticipantInvitation::class)->issue($other);

        $this->post(route('draw.store', $group))->assertSessionHas('error');
        $this->get(route('participants.qr', [$group, $member]))->assertOk()->assertSee('#ingresso='.$invite);
        $this->put(route('participants.update', [$group, $member]), ['name' => 'Ana', 'email' => $organizer->email])
            ->assertSessionHasErrors('email');
        $this->from(route('pwa.participant'))->post(route('pwa.participant.verify'), ['code' => $invite])
            ->assertRedirect(route('participant.identity').'#ingresso='.$invite);
        $this->assertGuestIdentity();
        $this->assertNull($member->fresh()->last_access_at);
        $this->assertNull(app(VerifiedParticipantIdentity::class)->issueLink($organizer->email, hash('sha256', $invite), null, null));
        $this->assertGuestIdentity();

        $this->verifyLink($this->token('ana@example.test', $invite))->assertRedirect(route('pwa.participant'));
        $this->assertNotNull($member->fresh()->identity_id);
        $this->assertNull($member->fresh()->pwa_access_hash);
        $this->post(route('pwa.participant.logout'));
        $this->from(route('pwa.participant'))->post(route('pwa.participant.verify'), ['code' => $invite])->assertSessionHasErrors('code');
        $this->assertGuestIdentity();
        $this->verifyLink($this->token('bia@example.test', $otherInvite))->assertRedirect(route('pwa.participant'));
        $this->post(route('pwa.participant.logout'));
        Queue::fake();
        $this->post(route('draw.store', $group))->assertRedirect(route('draw.show', $group));
        $draw = $group->draws()->active()->sole();

        $this->get(route('pwa.participant'))->assertOk()->assertDontSee('Você tirou');
        $this->get(route('dashboard.revealed-friends', $group))->assertRedirect(route('draw.show', $group));
        Auth::logout();
        $token = $this->token('ana@example.test');
        $this->verifyLink($token)->assertRedirect(route('pwa.participant'));
        $this->get(route('pwa.participant'))->assertOk()->assertSee('Você tirou')->assertSee('Bia');
        $this->get(route('amigo.dashboard', $group))->assertOk();
        $this->postJson(route('participant.status.update'), [
            'participant_id' => $member->id, 'draw_id' => $draw->id, 'field' => 'bought_gift', 'value' => 1,
        ])->assertNoContent();
        $this->post(route('pwa.participant.logout'));
        $this->verifyLink($token)->assertSessionHasErrors('token');
        $this->assertGuestIdentity();
    }

    public function test_historical_cutover_is_independent_of_editable_contact_and_preserves_pairs(): void
    {
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Edição antiga', 'event_date' => now()->addMonth()->toDateString()]);
        $member = $group->participants()->create(['name' => 'Ana', 'email' => 'editavel@example.test']);
        $other = $group->participants()->create(['name' => 'Bia']);
        $draw = $group->draws()->create(['drawn_at' => now(), 'status' => 'completed']);
        $assignment = $draw->assignments()->create(['giver_id' => $member->id, 'receiver_id' => $other->id]);
        $invitations = app(ParticipantInvitation::class);
        $old = $invitations->issue($member);
        $this->post(route('pwa.participant.verify'), ['code' => $old])->assertRedirect(route('pwa.participant'));
        $this->get(route('pwa.participant'))->assertSee('Você tirou');

        $this->artisan('amigo-secreto:identidade-grupo', ['group' => $group->id, '--activate' => true])->assertFailed();
        foreach ([[$member, 'ana@example.test'], [$other, 'bia@example.test']] as [$person, $email]) {
            $this->artisan('amigo-secreto:identidade-grupo', ['group' => $group->id, 'participant' => $person->id, 'contact' => $email])
                ->assertSuccessful();
        }

        $this->get(route('pwa.participant'))->assertDontSee('Você tirou');
        $this->get(route('participants.qr', [$group, $member]))->assertOk()
            ->assertSee('Substitua o convite anterior')->assertDontSee($old);
        $join = $invitations->issue($member, replace: true);
        $this->assertNull(app(VerifiedParticipantIdentity::class)->issueLink('editavel@example.test', hash('sha256', $join), null, null));
        $this->verifyLink($this->token('ana@example.test', $join))->assertRedirect(route('pwa.participant'));
        $this->verifyLink($this->token('bia@example.test', $invitations->issue($other, replace: true)));
        $this->artisan('amigo-secreto:identidade-grupo', ['group' => $group->id, '--activate' => true])->assertSuccessful();
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id, 'receiver_id' => $other->id]);
        $this->post(route('pwa.participant.logout'));
        $this->from(route('pwa.participant'))->post(route('pwa.participant.verify'), ['code' => $old])->assertSessionHasErrors('code');
    }

    public function test_general_invite_requires_approval_and_contact_change_requires_the_holder_and_new_inbox(): void
    {
        $organizer = $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Novo grupo']);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $this->post(route('groups.join.store', $group))->assertRedirect();
        $invite = $group->fresh()->join_invite_code;

        $this->post(route('pwa.participant.verify'), ['code' => $invite])
            ->assertRedirect(route('participant.identity').'#ingresso='.$invite);
        $this->assertGuestIdentity();

        Queue::fake();
        $this->post(route('participant.identity.link'), ['email' => 'pessoa@example.test', 'invite' => $invite])->assertRedirect();
        Queue::assertPushed(SendParticipantIdentityLink::class);
        $confirmation = ['token' => $this->token('pessoa@example.test', $invite), 'whatsapp' => '(11) 98899-8877',
            'confirmation_email' => 'pessoa@example.test'];
        $verify = route('participant.identity.verify');
        $this->post($verify, ['name' => 'Pessoa de teste', 'confirmation_email' => 'outro@example.test'] + $confirmation)
            ->assertSessionHasErrors('confirmation_email');
        $this->post($verify, $confirmation + ['name' => 'pessoa@example.test'])
            ->assertRedirect(route('participant.identity').'#validar='.$confirmation['token'].'&modo=grupo')
            ->assertSessionHasErrors('name');
        $this->assertDatabaseCount('participant_join_requests', 0);
        $this->post($verify, $confirmation + ['name' => 'Pessoa de teste'])->assertRedirect(route('participant.identity'));
        $this->assertDatabaseCount('participants', 0);
        $this->get(route('participant.identity'))->assertSee('Aguardando aprovação')->assertDontSee('Nenhum grupo vinculado.');
        $this->actingAs($organizer)->post(route('groups.join.approve', [$group, $group->joinRequests()->sole()]))->assertRedirect();
        $member = $group->participants()->sole();
        $identity = ParticipantIdentity::findOrFail($member->identity_id);
        $this->assertSame('Pessoa de teste', $member->name);
        $this->assertSame('pessoa@example.test', $member->email);
        $this->assertSame('+5511988998877', $member->whatsapp);
        $this->assertNull($identity->phone);
        $member->update(['email' => null]); // Simula cadastro aprovado antes da correção.
        $this->get(route('groups.edit', $group))->assertSee('pe***@example.test')->assertDontSee('pessoa@example.test');
        $this->put(route('participants.update', [$group, $member]), ['name' => 'Pessoa de teste', 'whatsapp' => '(11) 98765-4321'])
            ->assertSessionHasNoErrors();
        $this->assertSame('(11) 98765-4321', $member->fresh()->whatsapp);
        $this->post(route('participant.identity.select'), ['participant_id' => $member->id])->assertRedirect(route('pwa.participant'));

        $existing = ['token' => $this->token('pessoa@example.test', $invite), 'confirmation_email' => 'pessoa@example.test'];
        $this->post($verify, ['name' => 'Outra pessoa'] + $existing)->assertSessionHasErrors('name');
        $this->assertSame('Pessoa de teste', $member->fresh()->name);
        $this->post($verify, ['name' => 'Pessoa de teste'] + $existing)->assertRedirect(route('pwa.participant'))
            ->assertSessionHas('identity_status', 'Este contato já está cadastrado no grupo. Você entrou na participação existente.');
        $this->assertDatabaseCount('participants', 1);

        $newEmail = 'novo@example.test';
        $service = app(VerifiedParticipantIdentity::class);
        $url = $service->issueLink($newEmail, null, $identity->id, $identity->session_version);
        $token = $this->fragment($url);
        $oldSession = session()->get('participant_identity');
        $this->post(route('pwa.participant.logout'));
        $this->verifyLink($token)->assertSessionHasErrors('token');
        $this->verifyLink($this->token('pessoa@example.test'))->assertRedirect(route('pwa.participant'));
        $this->verifyLink($token)->assertRedirect(route('pwa.participant'));
        $this->assertSame($newEmail, $identity->fresh()->email);
        $this->assertDatabaseHas('participant_identity_events', ['identity_id' => $identity->id, 'type' => 'contact_changed']);
        $this->assertSame($identity->id, $member->fresh()->identity_id);
        $this->withSession(['participant_identity' => $oldSession])->get(route('pwa.participant'))->assertOk()->assertDontSee('Pessoa de teste');
    }

    public function test_email_delivery_only_uses_the_expected_inbox_and_links_expire(): void
    {
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo com convite']);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $member = $group->participants()->create(['name' => 'Ana', 'email' => 'exato@example.test']);
        $invite = app(ParticipantInvitation::class)->issue($member);

        $this->post(route('participant.identity.link'), ['email' => 'outro@example.test', 'invite' => $invite])
            ->assertRedirect()->assertSessionHas('identity_status');
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $this->assertCount(0, $transport->messages());
        $this->post(route('participant.identity.link'), ['email' => 'exato@example.test', 'invite' => $invite])
            ->assertRedirect(route('participant.identity').'#ingresso='.$invite)->assertSessionHas('identity_status');
        $this->assertGuestIdentity();
        $this->assertNull($member->fresh()->identity_id);
        $message = $transport->messages()->sole()->getOriginalMessage();
        $this->assertSame('exato@example.test', $message->getTo()[0]->getAddress());
        $this->assertMatchesRegularExpression('/#validar=([A-Za-z0-9]{48})&modo=convite/', $message->getTextBody());
        preg_match('/#validar=([A-Za-z0-9]{48})/', $message->getTextBody(), $matches);

        $this->travel(15)->minutes();
        $this->verifyLink($matches[1])->assertSessionHasErrors('token');
        $this->assertNull($member->fresh()->identity_id);

        $this->verifyLink($this->token('exato@example.test', $invite))->assertRedirect(route('pwa.participant'));
        $this->assertNotNull($member->fresh()->identity_id);
        $this->get(route('pwa.participant'))->assertSee('Acesso ao grupo confirmado.');

        $this->post(route('pwa.participant.logout'));
        $this->assertGuestIdentity();
        $this->post(route('pwa.participant.recover'), ['email' => 'exato@example.test'])
            ->assertRedirect(route('pwa.participant'))->assertSessionHas('recovery_status');
        $recovery = $transport->messages()->last()->getOriginalMessage();
        $this->assertSame('exato@example.test', $recovery->getTo()[0]->getAddress());
        $this->assertMatchesRegularExpression('/#validar=[A-Za-z0-9]{48}/', $recovery->getHtmlBody());
        preg_match('/#validar=([A-Za-z0-9]{48})/', $recovery->getHtmlBody(), $matches);
        $this->verifyLink($matches[1])->assertRedirect(route('pwa.participant'));
        $this->assertEquals($member->id, session('participant_identity.member'));
    }

    public function test_draw_waits_for_participation_decisions_and_only_the_holder_can_edit_wishes(): void
    {
        $organizer = $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo com adesão', 'collective_reveal_at' => now()->addDay(),
            'collective_reveal_timezone' => config('app.timezone')]);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $members = [];
        foreach (['Ana', 'Bia', 'Caio'] as $name) {
            $email = strtolower($name).'@example.test';
            $member = $group->participants()->create(['name' => $name, 'email' => $email]);
            $this->verifyLink($this->token($email, app(ParticipantInvitation::class)->issue($member)))
                ->assertRedirect(route('pwa.participant'));
            $members[] = $member;
        }
        [$ana, $bia, $caio] = $members;
        $pending = $group->participants()->create(['name' => 'Dani', 'email' => 'dani@example.test']);
        $lateInvite = app(ParticipantInvitation::class)->issue($pending);
        $group->restrictions()->create(['participant_id' => $ana->id, 'cannot_draw_id' => $caio->id]);

        $respond = route('pwa.participant.respond');
        $this->patch($respond, ['participant_id' => $caio->id, 'response' => 'declined'])->assertRedirect();
        $this->assertSame(Participant::PARTICIPATION_DECLINED, $caio->fresh()->participation_status);
        $this->actingAs($organizer)->get(route('groups.edit', $group))
            ->assertSee('Participação recusada')->assertSee('Participação pendente')->assertSee('2 participantes elegíveis');

        Queue::fake();
        $decision = route('participants.respond', [$group, $pending]);
        $this->postJson(route('draw.check', $group))->assertUnprocessable()
            ->assertJsonPath('errors.draw.0', 'Há participações pendentes. Marque quem vai participar ou quem não vai participar na lista de participantes.');
        $this->postJson(route('draw.store', $group))->assertUnprocessable()->assertJsonValidationErrors('draw');
        $this->patch($decision, ['response' => 'declined'])->assertSessionHas('organizer_participation_status');
        $this->patchJson($decision, ['response' => 'confirmed'])->assertConflict()->assertJsonPath('status', 'declined');
        $this->get(route('groups.edit', $group))->assertOk()->assertSee('Resposta registrada pelo organizador.')
            ->assertDontSee(route('participants.respond', [$group, $pending], absolute: false));

        $this->post(route('draw.check', $group))->assertSessionHas('draw_check_status');
        $this->assertDatabaseCount('as_draws', 0);
        $this->assertDatabaseCount('assignments', 0);
        Queue::assertNothingPushed();
        $this->post(route('draw.store', $group))->assertRedirect(route('draw.show', $group));
        $draw = $group->draws()->active()->sole();
        $pairs = $draw->assignments()->orderBy('giver_id')->pluck('receiver_id', 'giver_id')->all();
        $this->assertSame([$ana->id => $bia->id, $bia->id => $ana->id], $pairs);
        $this->assertSame(Participant::PARTICIPATION_DECLINED, $pending->fresh()->participation_status);
        $this->patchJson($decision, ['response' => 'confirmed'])->assertUnprocessable()->assertJsonValidationErrors('roster');
        $this->get(route('pwa.participant'))->assertSee('Você não está entre os participantes deste sorteio.');
        $this->patch($respond, ['participant_id' => $caio->id, 'response' => 'confirmed'])->assertSessionHasErrors('response');

        $this->verifyLink($this->token('bia@example.test'))->assertRedirect(route('pwa.participant'));
        $wishlist = route('pwa.participant.wishlist');
        $data = ['participant_id' => $bia->id, 'draw_id' => $draw->id, 'wishlist' => 'Um livro de receitas'];
        $this->patchJson($wishlist, ['participant_id' => $ana->id] + $data)->assertForbidden();
        $this->patchJson($wishlist, ['draw_id' => $draw->id + 1] + $data)->assertConflict();
        $this->patch($wishlist, $data)->assertRedirect(route('pwa.participant'));

        $this->verifyLink($this->token('ana@example.test'))->assertRedirect(route('pwa.participant'));
        $this->get(route('pwa.participant'))->assertSee('Um livro de receitas');
        $this->assertSame($pairs, $draw->assignments()->orderBy('giver_id')->pluck('receiver_id', 'giver_id')->all());

        $this->verifyLink($this->token('dani@example.test', $lateInvite))->assertRedirect(route('pwa.participant'));
        $this->get(route('pwa.participant'))->assertSee('Você não está entre os participantes deste sorteio.');
        $this->assertSame(Participant::PARTICIPATION_DECLINED, $pending->fresh()->participation_status);
    }

    public function test_organizer_can_record_confirmation_once_without_verifying_the_members_identity(): void
    {
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo protegido']);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $member = $group->participants()->create(['name' => 'Ana']);
        $decision = route('participants.respond', [$group, $member]);

        $this->patchJson($decision, ['response' => 'confirmed'])->assertOk()->assertJsonPath('status', 'confirmed');
        $this->assertNotNull($member->fresh()->organizer_response_at);
        $this->patchJson($decision, ['response' => 'declined'])->assertConflict()->assertJsonPath('status', 'confirmed');
        $this->postJson(route('draw.check', $group))->assertUnprocessable()
            ->assertJsonValidationErrors('draw');
    }

    public function test_organizer_can_draw_members_with_distinct_emails_before_they_verify(): void
    {
        Queue::fake();
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo protegido']);
        $group->forceFill(['participant_identity_required_at' => now()])->save();
        $ana = $group->participants()->create(['name' => 'Ana', 'email' => 'ana@example.test']);
        $bia = $group->participants()->create(['name' => 'Bia', 'email' => 'ana@example.test']);

        foreach ([$ana, $bia] as $member) {
            $this->patchJson(route('participants.respond', [$group, $member]), ['response' => 'confirmed'])
                ->assertOk()->assertJsonPath('draw_blocked', true);
        }
        $this->postJson(route('draw.check', $group))->assertUnprocessable()->assertJsonValidationErrors('draw');
        $bia->update(['email' => 'bia@example.test']);
        $this->postJson(route('draw.check', $group))->assertOk();
        $this->assertNull($ana->fresh()->expected_identity_hash);
        $this->post(route('draw.store', $group))->assertRedirect(route('draw.show', $group));

        $this->assertSame(2, $group->draws()->active()->sole()->assignments()->count());
        $this->assertNull($ana->fresh()->identity_id);
        $this->assertSame(Participant::emailLookupHash('ana@example.test'), $ana->fresh()->expected_identity_hash);
        $code = app(ParticipantInvitation::class)->issue($ana);
        $this->assertNotNull($code);
        $this->assertNull(app(VerifiedParticipantIdentity::class)->issueLink('outro@example.test', hash('sha256', $code), null, null));
        $this->post(route('pwa.participant.verify'), ['code' => $code])
            ->assertRedirect(route('participant.identity').'#ingresso='.$code);
        $this->verifyLink($this->token('ana@example.test', $code))->assertRedirect(route('pwa.participant'));
        $this->get(route('pwa.participant'))->assertSee('Você tirou')->assertSee('Bia');
    }

    private function verifyLink(string $token, ?string $name = null)
    {
        return $this->from(route('participant.identity'))->post(route('participant.identity.verify'), ['token' => $token, 'name' => $name]);
    }

    private function token(string $email, ?string $invite = null): string
    {
        return $this->fragment(app(VerifiedParticipantIdentity::class)->issueLink(
            $email, $invite ? hash('sha256', $invite) : null, null, null
        ));
    }

    private function fragment(string $url): string
    {
        parse_str(parse_url($url, PHP_URL_FRAGMENT), $parameters);

        return $parameters['validar'];
    }

    private function assertGuestIdentity(): void
    {
        $this->assertFalse(session()->has('participant_identity'));
        $this->assertFalse(session()->has('pwa_participant'));
    }
}
