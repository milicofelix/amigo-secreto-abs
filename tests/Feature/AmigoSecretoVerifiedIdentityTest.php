<?php

namespace Tests\Feature;

use App\Jobs\SendParticipantIdentityLink;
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
        $this->verifyLink($this->token('pessoa@example.test', $invite), 'Pessoa de teste')->assertRedirect(route('participant.identity'));
        $this->assertDatabaseCount('participants', 0);
        $this->get(route('participant.identity'))->assertSee('Aguardando aprovação');
        $this->actingAs($organizer)->post(route('groups.join.approve', [$group, $group->joinRequests()->sole()]))->assertRedirect();
        $member = $group->participants()->sole();
        $identity = ParticipantIdentity::findOrFail($member->identity_id);
        $this->post(route('participant.identity.select'), ['participant_id' => $member->id])->assertRedirect(route('pwa.participant'));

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
            ->assertRedirect()->assertSessionHas('identity_status');
        $message = $transport->messages()->sole()->getOriginalMessage();
        $this->assertSame('exato@example.test', $message->getTo()[0]->getAddress());
        $this->assertMatchesRegularExpression('/#validar=([A-Za-z0-9]{48})/', $message->getTextBody());
        preg_match('/#validar=([A-Za-z0-9]{48})/', $message->getTextBody(), $matches);

        $this->travel(15)->minutes();
        $this->verifyLink($matches[1])->assertSessionHasErrors('token');
        $this->assertNull($member->fresh()->identity_id);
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
