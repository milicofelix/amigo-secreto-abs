<?php

namespace Tests\Feature;

use App\Models\Rifas\Rifa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\HasOrganizerGroups;
use Tests\TestCase;

class AmigoSecretoBackNavigationTest extends TestCase
{
    use HasOrganizerGroups, RefreshDatabase;

    public function test_back_links_always_point_to_their_parent_page(): void
    {
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo atual', 'event_date' => now()->addWeek()->toDateString()]);
        $olderGroup = $this->ownedGroup(['name' => 'Grupo anterior', 'event_date' => now()->subYear()->toDateString()]);
        $participant = $group->participants()->forceCreate(['name' => 'Participante', 'secret_key' => 'CODIGOTESTE', 'participation_status' => 'confirmed']);

        $dashboard = route('amigo.dashboard', $group, absolute: false);
        $groups = route('groups.index', ['year' => $group->eventYear()], absolute: false);
        $draw = route('draw.show', $group, absolute: false);
        $script = url('/service-worker.js');

        $pages = [
            [route('reveal.list', $group), $dashboard],
            [route('participants.qr', ['group' => $group, 'participant' => $participant->id]), route('groups.edit', $group, absolute: false)],
            [$draw, $groups],
            [route('participants.edit', [$group, $participant]), route('groups.edit', $group, absolute: false)],
            [route('participants.create', $group), route('groups.edit', $group, absolute: false)],
            [route('participants.import', $group), route('groups.edit', $group, absolute: false)],
            [route('dashboard.revealed-friends', $olderGroup), route('amigo.dashboard', $olderGroup, absolute: false)],
        ];

        foreach ($pages as [$page, $destination]) {
            $this->withHeader('Referer', $script)->get($page)
                ->assertOk()
                ->assertSee('href="'.$destination.'"', false)
                ->assertDontSee('href="'.$script.'"', false);
            $this->get($destination)->assertOk();
        }
    }

    public function test_invitation_opened_from_draw_result_keeps_the_return_link_after_changes(): void
    {
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo', 'event_date' => now()->addWeek()->toDateString()]);
        $member = $group->participants()->create(['name' => 'Participante']);
        $receiver = $group->participants()->create(['name' => 'Outra pessoa']);
        $draw = $group->draws()->create(['drawn_at' => now(), 'status' => 'completed']);
        $draw->assignments()->create(['giver_id' => $member->id, 'receiver_id' => $receiver->id]);

        $parameters = [$group, $member, 'origem' => 'sorteio'];
        $invite = route('participants.qr', $parameters);
        $result = route('draw.show', $group, absolute: false);
        $backLink = 'class="invite-back" href="'.$result.'">← Voltar</a>';
        $this->get($result)->assertOk()->assertSee($invite);
        $this->get($invite)->assertOk()->assertSee($backLink, false);
        $this->post(route('participants.invite.store', $parameters))->assertRedirect($invite);
        $this->get($invite)->assertOk()->assertSee($backLink, false)->assertSee('Revogar convite');
        $this->delete(route('participants.invite.destroy', $parameters))->assertRedirect($invite);
        $this->get($invite)->assertOk()->assertSee($backLink, false);
    }

    public function test_starter_wheel_opens_after_every_drawn_participant_has_checked_their_result(): void
    {
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo da roleta']);
        $first = $group->participants()->forceCreate(['name' => 'Primeira pessoa', 'first_revealed_at' => now()]);
        $second = $group->participants()->create(['name' => 'Segunda pessoa']);
        $group->participants()->forceCreate(['name' => 'Pessoa que recusou', 'participation_status' => 'declined']);

        $dashboard = route('amigo.dashboard', $group);
        $wheel = route('dashboard.start-draw', $group);
        $this->get($dashboard)->assertOk()->assertDontSee('Sortear quem começa');
        $this->get($wheel)->assertRedirect($dashboard);

        $draw = $group->draws()->create(['status' => 'completed', 'drawn_at' => now()]);
        $draw->assignments()->create(['giver_id' => $first->id, 'receiver_id' => $second->id]);
        $draw->assignments()->create(['giver_id' => $second->id, 'receiver_id' => $first->id]);
        $this->get($dashboard)->assertOk()->assertDontSee('Sortear quem começa');
        $this->get($wheel)->assertRedirect($dashboard);

        $second->forceFill(['first_revealed_at' => now()])->save();
        $this->get($dashboard)->assertOk()->assertSee('Sortear quem começa');
        $this->withHeader('Referer', url('/service-worker.js'))->get($wheel)->assertOk()
            ->assertSee('href="'.route('amigo.dashboard', $group, absolute: false).'"', false)
            ->assertDontSee('Pessoa que recusou');
    }

    public function test_pix_back_link_returns_to_its_raffle_when_the_legacy_module_is_enabled(): void
    {
        config(['features.raffles' => true]);
        $rifa = Rifa::create(['titulo' => 'Rifa de teste', 'valor' => 10]);
        $nome = $rifa->nomes()->create(['nome' => 'Número de teste']);
        $destination = route('rifas.show', $rifa, absolute: false);
        $script = url('/service-worker.js');

        $this->withHeader('Referer', $script)->get(route('rifas.pix', $nome))->assertOk()
            ->assertSee('href="'.$destination.'"', false)
            ->assertDontSee('href="'.$script.'"', false);
        $this->get($destination)->assertOk();
    }
}
