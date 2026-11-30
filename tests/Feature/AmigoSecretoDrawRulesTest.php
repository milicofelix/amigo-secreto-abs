<?php

namespace Tests\Feature;

use App\Jobs\SendDrawEmail;
use App\Models\AmigoSecreto\DrawNotification;
use App\Models\User;
use App\Services\ParticipantInvitation;
use App\Services\DrawNotificationDelivery;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\HasOrganizerGroups;
use Tests\TestCase;

class AmigoSecretoDrawRulesTest extends TestCase
{
    use HasOrganizerGroups, RefreshDatabase;

    public function test_impossible_restrictions_leave_no_draw_then_a_feasible_configuration_is_saved(): void
    {
        $this->signInOrganizer();
        Queue::fake();
        $group = $this->ownedGroup([
            'name' => 'Família', 'collective_reveal_at' => now()->addDay(),
            'collective_reveal_timezone' => config('app.timezone'),
        ]);
        [$ana, $bia, $caio] = collect(['Ana', 'Bia', 'Caio'])
            ->map(fn ($name) => $group->participants()->forceCreate(['name' => $name, 'email' => $name.'@example.test', 'participation_status' => 'confirmed']));
        $group->restrictions()->create(['participant_id' => $ana->id, 'cannot_draw_id' => $bia->id]);
        $restriction = $group->restrictions()->create(['participant_id' => $bia->id, 'cannot_draw_id' => $ana->id]);

        $this->post(route('draw.check', $group))->assertSessionHas('draw_check_error', fn ($error) => str_contains($error, 'mesmos destinatários'));
        $this->postJson(route('draw.check', $group))->assertUnprocessable()->assertJsonValidationErrors('draw');
        $this->post(route('draw.store', $group))->assertSessionHas('error', fn ($error) => str_contains($error, 'mesmos destinatários'));
        $this->assertDatabaseCount('as_draws', 0);
        $this->assertDatabaseCount('assignments', 0);
        Queue::assertNothingPushed();

        $this->delete(route('restrictions.destroy', [$group, $restriction]))->assertRedirect();
        $this->post(route('draw.check', $group))->assertSessionHas('draw_check_status');
        $this->postJson(route('draw.check', $group))->assertOk()
            ->assertExactJson(['message' => 'As restrições permitem sortear 3 participantes confirmados no momento da verificação.']);
        $this->assertDatabaseCount('assignments', 0);
        Queue::assertNothingPushed();
        $this->post(route('draw.store', $group))->assertRedirect(route('draw.show', $group));
        $draw = $group->draws()->active()->sole();
        $this->assertSame([$ana->id => $caio->id, $bia->id => $ana->id, $caio->id => $bia->id],
            $draw->assignments()->orderBy('giver_id')->pluck('receiver_id', 'giver_id')->all());
        $this->assertDatabaseHas('draw_events', ['draw_id' => $draw->id, 'type' => 'confirmed']);
        Queue::assertPushed(SendDrawEmail::class, 1);

        $this->get(route('groups.edit', $group))->assertOk()->assertSee('Histórico do sorteio')
            ->assertDontSee(route('participants.store', $group))->assertDontSee(route('restrictions.store', $group));
        $this->post(route('participants.store', $group), ['name' => 'Outro'])->assertSessionHasErrors('roster');
        $this->put(route('participants.update', [$group, $ana]), ['name' => 'Mudou'])->assertSessionHasErrors('roster');
        $this->delete(route('participants.destroy', [$group, $ana]))->assertSessionHasErrors('roster');
        $this->post(route('restrictions.store', $group), [
            'participant_id' => $ana->id, 'cannot_draw_id' => $caio->id,
        ])->assertSessionHasErrors('roster');
        $this->delete(route('restrictions.destroy', [$group, $group->restrictions()->sole()]))->assertSessionHasErrors('roster');
        $list = route('groups.index', ['year' => $group->eventYear()]);
        $this->get($list)->assertOk()->assertSee('Excluir grupo')->assertSee(route('groups.destroy', $group));
        $this->delete(route('groups.destroy', $group))->assertRedirect($list);
        $this->assertModelMissing($group);
        $this->assertDatabaseMissing('as_draws', ['id' => $draw->id]);
        $this->assertDatabaseMissing('participants', ['group_id' => $group->id]);
        $this->assertDatabaseMissing('restrictions', ['group_id' => $group->id]);
        $this->assertDatabaseMissing('assignments', ['draw_id' => $draw->id]);
        $this->assertDatabaseMissing('draw_pair_snapshots', ['draw_id' => $draw->id]);
    }

    public function test_management_paginates_participants_only_while_the_draw_is_active(): void
    {
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo com seis participantes', 'event_date' => now()->addWeek()->toDateString()]);
        for ($number = 1; $number <= 6; $number++) {
            $group->participants()->create(['name' => 'Pessoa da lista '.$number]);
        }

        $edit = route('groups.edit', $group);
        $this->get($edit)->assertOk()->assertSee('Pessoa da lista 1')->assertSee('Pessoa da lista 6');

        $group->draws()->create(['drawn_at' => now(), 'status' => 'completed']);
        $this->get($edit)->assertOk()->assertSee('Mostrando 1–5 de 6 participantes')
            ->assertSee('Pessoa da lista 1')->assertDontSee('Pessoa da lista 6');
        $this->get(route('groups.edit', [$group, 'participantes' => 2]))
            ->assertOk()->assertSee('Mostrando 6 de 6 participantes')
            ->assertSee('Pessoa da lista 6')->assertDontSee('Pessoa da lista 1');
    }

    public function test_draw_can_run_without_a_schedule_and_reveals_collectively_after_the_event_day(): void
    {
        Queue::fake();
        $this->signInOrganizer();
        $this->travelTo(now()->startOfDay()->addHours(12));
        $event = now()->addDay();
        $group = $this->ownedGroup(['name' => 'Família', 'event_date' => $event->toDateString()]);
        foreach (['Ana', 'Bia'] as $name) {
            $group->participants()->forceCreate(['name' => $name, 'participation_status' => 'confirmed']);
        }
        $result = route('draw.show', $group);
        $collective = route('dashboard.revealed-friends', $group);

        $this->post(route('draw.store', $group))->assertRedirect($result);
        $draw = $group->draws()->active()->sole();
        $this->assertSame(2, $draw->assignments()->count());
        $this->assertSame($event->copy()->addDay()->startOfDay()->timestamp, $draw->collectiveRevealAt()->timestamp);

        $this->travelTo($event->copy()->endOfDay()->startOfSecond());
        $this->get($collective)->assertRedirect($result);
        $this->travel(1)->second();
        $this->get($collective)->assertOk()->assertSee('Ana')->assertSee('Bia');
    }

    public function test_collective_release_uses_the_scheduled_time_and_ignores_cancelled_pairs(): void
    {
        $owner = $this->signInOrganizer();
        $this->travelTo(now()->startOfMinute());
        $group = $this->ownedGroup(['name' => 'Família', 'event_date' => now()->subDay()->toDateString()]);
        $ana = $group->participants()->create(['name' => 'Ana']);
        $bea = $group->participants()->create(['name' => 'Bea']);
        $old = $group->participants()->create(['name' => 'Antigo participante']);
        $release = now()->addHour()->format('Y-m-d\TH:i');
        $this->patch(route('draw.schedule', $group), ['collective_reveal_at' => $release, 'collective_reveal_timezone' => config('app.timezone')])->assertSessionHasNoErrors();

        $cancelled = $group->draws()->create(['status' => 'completed', 'drawn_at' => now()->subDay()]);
        $cancelled->assignments()->create(['giver_id' => $ana->id, 'receiver_id' => $old->id]);
        $code = app(ParticipantInvitation::class)->issue($ana);
        $this->post(route('pwa.participant.verify'), ['code' => $code])->assertRedirect();
        $collective = route('dashboard.revealed-friends', $group);
        $this->get($collective)->assertRedirect(route('draw.show', $group));
        $cancel = route('draw.cancel', $group);
        $this->actingAs(User::factory()->organizer()->create())->post($cancel, ['reason' => 'Motivo'])->assertForbidden();
        $this->actingAs($owner)->post($cancel, ['reason' => 'Lista incorreta'])->assertSessionHasNoErrors();
        $this->assertNotNull($cancelled->fresh()->cancelled_at);
        $this->assertDatabaseHas('draw_events', ['draw_id' => $cancelled->id, 'type' => 'cancelled', 'actor_id' => $owner->id]);
        $this->get(route('pwa.participant'))->assertDontSee($old->name);

        $active = $group->draws()->create(['status' => 'completed', 'drawn_at' => now()]);
        $assignment = $active->assignments()->create(['giver_id' => $ana->id, 'receiver_id' => $bea->id]);
        $active->snapshotPair($assignment, $ana->name, $bea->name);
        $this->postJson(route('participant.status.update'), [
            'participant_id' => $ana->id, 'draw_id' => $cancelled->id, 'field' => 'bought_gift', 'value' => 1,
        ])->assertConflict();
        $this->get(route('pwa.participant'))->assertSee($bea->name);
        $this->patch(route('draw.schedule', $group), [
            'collective_reveal_at' => now()->addHours(2)->format('Y-m-d\TH:i'),
            'collective_reveal_timezone' => config('app.timezone'),
        ])
            ->assertSessionHasErrors('collective_reveal_at');
        $this->travel(1)->hour();
        $this->get($collective)->assertOk()->assertSee('Ana')->assertSee('Bea')->assertDontSee($old->name);
        $this->post($cancel, ['reason' => 'Tarde demais'])->assertSessionHasErrors('reason');
    }

    public function test_cancelled_snapshots_survive_participant_removal_and_remain_private_after_a_new_draw(): void
    {
        Queue::fake();
        $owner = $this->signInOrganizer();
        $this->travelTo(now()->startOfMinute());
        $group = $this->ownedGroup(['name' => 'Novo sorteio']);
        $removed = $group->participants()->forceCreate(['name' => 'Pessoa removida', 'email' => 'reservado@example.test', 'participation_status' => 'confirmed']);
        $group->participants()->forceCreate(['name' => 'Ana', 'participation_status' => 'confirmed']);
        $group->participants()->forceCreate(['name' => 'Bia', 'participation_status' => 'confirmed']);
        $edit = route('groups.edit', $group);
        $store = route('draw.store', $group);
        $schedule = route('draw.schedule', $group);
        $collective = route('dashboard.revealed-friends', $group);
        $firstRelease = now()->addHour();
        $zone = 'America/Manaus';
        $data = ['collective_reveal_at' => $firstRelease->copy()->setTimezone($zone)->format('Y-m-d\TH:i')];

        $this->from($edit)->patch($schedule, $data)->assertSessionHasErrors('collective_reveal_timezone');
        $this->patch($schedule, $data + ['collective_reveal_timezone' => $zone])->assertSessionHasNoErrors();
        $this->post($store)->assertRedirect(route('draw.show', $group));
        $first = $group->draws()->active()->sole();
        $this->assertEquals($firstRelease->timestamp, $first->collectiveRevealAt()->timestamp);
        $this->assertSame($zone, $first->collectiveRevealAt()->getTimezone()->getName());
        $this->assertSame(3, $first->pairSnapshots()->count());
        $snapshot = $first->pairSnapshots()->get()->firstWhere('giver_name', $removed->name);
        $this->assertNotEquals($removed->name, $snapshot->getRawOriginal('giver_name'));

        $this->get($collective)->assertRedirect(route('draw.show', $group));
        $this->post(route('draw.cancel', $group), ['reason' => 'Mudança na lista'])->assertRedirect();
        $this->delete(route('participants.destroy', [$group, $removed]))->assertRedirect();
        $this->assertSame(1, $first->assignments()->count());
        $this->assertSame(3, $first->pairSnapshots()->count());
        $this->assertSame('Pessoa removida', $snapshot->fresh()->giver_name);

        $this->patch($schedule, [
            'collective_reveal_at' => now()->addHours(2)->format('Y-m-d\TH:i'),
            'collective_reveal_timezone' => config('app.timezone'),
        ])->assertSessionHasNoErrors();
        $this->post($store)->assertRedirect(route('draw.show', $group));
        $this->get($edit)->assertSee('3 pares preservados')->assertSee('2 pares preservados')
            ->assertDontSee('Pessoa removida')->assertDontSee('reservado@example.test');
        $this->assertSame($firstRelease->timestamp, $first->fresh()->collectiveRevealAt()->timestamp);
        $this->travel(1)->hour();
        $this->get($collective)->assertRedirect(route('draw.show', $group));
        $this->travel(1)->hour();
        $this->get($collective)->assertOk()->assertSee('Ana')->assertSee('Bia')->assertDontSee('Pessoa removida');
        $this->actingAs(User::factory()->organizer()->create())->get($collective)->assertForbidden();
        $this->actingAs($owner)->get($edit)->assertOk()->assertSee('Cancelado');
    }

    public function test_group_updates_validate_budget_and_event_against_the_reveal_date(): void
    {
        $this->signInOrganizer();
        $this->travelTo(now()->startOfMinute());
        $group = $this->ownedGroup(['name' => 'Evento de teste', 'event_date' => now()->addDays(2)->toDateString(), 'budget_max' => 100]);
        $edit = route('groups.edit', $group);

        $this->from($edit)->put(route('groups.update', $group), ['name' => $group->name, 'budget_min' => '-1.00'])
            ->assertSessionHasErrorsIn('groupDetails', 'budget_min');
        $this->from($edit)->put(route('groups.update', $group), ['name' => $group->name, 'budget_min' => '200,00'])
            ->assertSessionHasErrorsIn('groupDetails', 'budget_max');

        foreach ([1 => false, 2 => true] as $days => $valid) {
            $response = $this->from($edit)->patch(route('draw.schedule', $group), [
                'collective_reveal_at' => now()->addDays($days)->format('Y-m-d\TH:i'),
                'collective_reveal_timezone' => config('app.timezone'),
            ]);
            $valid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('collective_reveal_at');
        }
        $this->from($edit)->put(route('groups.update', $group), [
            'name' => $group->name, 'event_date' => now()->addDays(3)->toDateString(),
        ])->assertSessionHasErrorsIn('groupDetails', 'event_date');
        $this->assertSame(now()->addDays(2)->toDateString(), $group->fresh()->event_date);
    }

    public function test_database_forbids_reusing_a_giver_or_receiver_and_cancelled_draw_jobs_do_not_send(): void
    {
        Mail::fake();
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Família']);
        [$a, $b, $c] = collect(['A', 'B', 'C'])->map(fn ($name) =>
            $group->participants()->create(['name' => $name, 'email' => $name.'@example.test'])
        );
        $draw = $group->draws()->create(['status' => 'completed', 'drawn_at' => now(), 'cancelled_at' => now()]);
        $draw->assignments()->create(['giver_id' => $a->id, 'receiver_id' => $b->id]);
        foreach ([[$a->id, $c->id], [$c->id, $b->id]] as [$giver, $receiver]) {
            try {
                DB::transaction(fn () => $draw->assignments()->create(['giver_id' => $giver, 'receiver_id' => $receiver]));
                $this->fail('O banco aceitou um par duplicado neste sorteio.');
            } catch (UniqueConstraintViolationException) {
                $this->assertDatabaseCount('assignments', 1);
            }
        }

        $delivery = app(DrawNotificationDelivery::class);
        $delivery->register($draw);
        (new SendDrawEmail($draw->id))->handle($delivery);
        Mail::assertNothingSent();
        $this->assertSame(DrawNotification::DISCARDED, $draw->notifications()->sole()->status);
    }

    public function test_failed_notifications_can_be_reopened_without_dispatching_accepted_notices_again(): void
    {
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo de avisos']);
        $draw = $group->draws()->create(['status' => 'completed', 'drawn_at' => now()]);
        $participants = [];
        foreach (['Falhou', 'Aceito'] as $name) {
            $participants[] = $group->participants()->create(['name' => $name, 'email' => $name.'@example.test']);
        }
        [$first, $second] = $participants;
        $draw->assignments()->create(['giver_id' => $first->id, 'receiver_id' => $second->id]);
        $draw->assignments()->create(['giver_id' => $second->id, 'receiver_id' => $first->id]);
        $delivery = app(DrawNotificationDelivery::class);
        $delivery->register($draw);
        $delivery->process($draw->id, DrawNotification::EMAIL, fn ($notice) => $notice->participant_id === $first->id
            ? DrawNotification::FAILED : DrawNotification::ACCEPTED);

        Mail::fake();
        $this->artisan('amigo-secreto:notificacoes', ['--draw' => $draw->id, '--retry-failed' => true])->assertSuccessful();
        (new SendDrawEmail($draw->id))->handle($delivery);
        $this->assertSame(2, $draw->notifications()->where('status', DrawNotification::ACCEPTED)->count());
        Mail::assertSentCount(1);
    }
}
