<?php

namespace Tests\Feature;

use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantIdentity;
use App\Models\User;
use App\Services\VerifiedParticipantIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\HasOrganizerGroups;
use Tests\TestCase;

class AmigoSecretoSuperAdminTest extends TestCase
{
    use HasOrganizerGroups, RefreshDatabase;

    public function test_global_panel_requires_super_admin_and_displays_only_management_metadata(): void
    {
        $panel = route('super-admin.groups');
        $this->get($panel)->assertRedirect(route('login'));

        $organizer = $this->signInOrganizer();
        $owned = $this->ownedGroup(['name' => 'Grupo do organizador', 'event_date' => '2026-12-15']);
        $owned->participants()->forceCreate([
            'name' => 'Nome reservado', 'email' => 'privado@example.test', 'secret_key' => 'CODIGO-RESERVADO',
            'participation_status' => Participant::PARTICIPATION_CONFIRMED,
        ]);
        $unassigned = Group::create(['name' => 'Grupo antigo sem criador', 'event_date' => '2025-12-15']);
        $this->get($panel)->assertForbidden();

        $admin = User::factory()->organizer()->create(['is_super_admin' => true]);
        $this->actingAs($admin);
        $mine = $this->ownedGroup(['name' => 'Grupo criado pelo administrador']);

        $this->get($panel)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee($owned->name)->assertSee($unassigned->name)->assertSee($mine->name)
            ->assertSee('Sem vínculo')->assertDontSee('Nome reservado')
            ->assertDontSee('privado@example.test')->assertDontSee('CODIGO-RESERVADO');

        $this->get(route('groups.index', ['year' => 2026]))->assertOk()
            ->assertSee('Visualizar grupo')->assertSee($owned->name)->assertDontSee('Excluir grupo');
        $this->get(route('dashboard.select', ['year' => 2025]))->assertOk()
            ->assertSee(route('amigo.dashboard', $unassigned))->assertSee('2025')
            ->assertSee(route('amigo.dashboard', $owned))->assertSee('2026')
            ->assertDontSee('Criar novo grupo');
        $this->get(route('groups.show', $owned))->assertOk()->assertSee('Nome reservado')
            ->assertDontSee('privado@example.test')->assertDontSee('CODIGO-RESERVADO');
        $this->get(route('groups.show', $unassigned))->assertOk();
        $this->get(route('amigo.dashboard', $owned))->assertOk()->assertDontSee('Sortear quem começa');
        $this->get(route('amigo.dashboard', $unassigned))->assertOk();
        $this->get(route('dashboard.start-draw', $owned))->assertForbidden();
        $this->get(route('dashboard.start-draw', $mine))->assertForbidden();
        $this->get(route('groups.create'))->assertForbidden();
        $this->post(route('groups.store'), ['name' => 'Novo grupo'])->assertForbidden();
        $this->get(route('groups.edit', $mine))->assertForbidden();
        $this->get(route('groups.edit', $owned))->assertForbidden();
        $this->get(route('dashboard.revealed-friends', $owned))->assertOk();
        $this->post(route('draw.store', $owned))->assertForbidden();
        $this->put(route('groups.update', $mine), ['name' => 'Alterado'])->assertForbidden();
        $this->put(route('groups.update', $owned), ['name' => 'Alterado'])->assertForbidden();
        $this->delete(route('groups.destroy', $owned))->assertForbidden();
        $this->assertEquals($organizer->id, $owned->fresh()->user_id);

        $this->actingAs($organizer)->get(route('amigo.dashboard', $owned))->assertOk()->assertDontSee('Sortear quem começa');
        $this->get(route('dashboard.start-draw', $owned))->assertRedirect(route('amigo.dashboard', $owned));
        $this->get(route('groups.show', $unassigned))->assertForbidden();
    }

    public function test_filters_can_be_combined_and_use_creation_year_for_groups_without_event_date(): void
    {
        $organizer = $this->signInOrganizer();
        $completed = $this->ownedGroup(['name' => 'Evento concluído', 'event_date' => '2025-12-24']);
        $completed->draws()->create(['drawn_at' => now(), 'status' => 'completed']);
        $pending = $this->ownedGroup(['name' => 'Evento anterior pendente', 'event_date' => '2025-12-24']);
        $undated = $this->ownedGroup(['name' => 'Evento atual sem data']);
        $unassigned = Group::create(['name' => 'Evento antigo sem vínculo', 'event_date' => '2025-11-25']);
        $this->actingAs(User::factory()->organizer()->create(['is_super_admin' => true]));

        $this->get(route('super-admin.groups', ['year' => 2025, 'creator' => $organizer->id, 'draw' => 'completed']))
            ->assertOk()->assertSee($completed->name)->assertDontSee($pending->name)
            ->assertDontSee($undated->name)->assertDontSee($unassigned->name);
        $this->get(route('super-admin.groups', ['year' => $undated->eventYear(), 'draw' => 'pending']))
            ->assertOk()->assertSee($undated->name);
        $this->get(route('super-admin.groups', ['creator' => 'unassigned', 'draw' => 'pending']))
            ->assertOk()->assertSee($unassigned->name)->assertDontSee($pending->name);
    }

    public function test_participant_access_preserves_the_organizer_and_distinguishes_namesakes(): void
    {
        $creator = $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Grupo da conta criadora', 'event_date' => '2026-12-24']);
        $admin = User::factory()->organizer()->create(['name' => $creator->name, 'is_super_admin' => true]);
        $identity = ParticipantIdentity::create([
            'email' => $admin->email,
            'email_hash' => Participant::emailLookupHash($admin->email),
            'verified_at' => now(),
        ]);
        $member = $group->participants()->forceCreate(['name' => 'Participante', 'identity_id' => $identity->id]);
        $this->actingAs($admin);

        $path = app(VerifiedParticipantIdentity::class)->issueLink($admin->email, null, null, null);
        parse_str(parse_url($path, PHP_URL_FRAGMENT), $fragment);
        $this->post(route('participant.identity.verify'), ['token' => $fragment['validar']])->assertRedirect();
        $this->assertAuthenticatedAs($admin);
        $this->get(route('pwa.participant'))->assertOk()->assertSee($member->name);
        $this->get(route('groups.index', ['year' => 2026]))->assertOk()
            ->assertSee('Consulta de grupos')->assertSee($group->name);
        $this->get(route('super-admin.groups'))->assertOk()->assertSee($group->name)->assertSee('#'.$creator->id);
        $this->get(route('groups.edit', $group))->assertForbidden();
        $this->actingAs($creator)->get(route('groups.index', ['year' => 2026]))->assertOk()->assertSee($group->name);
        $this->assertEquals($creator->id, $group->fresh()->user_id);
    }

    public function test_super_admin_role_is_managed_through_the_terminal_and_changes_landing(): void
    {
        $account = User::factory()->organizer()->create();
        $disabled = User::factory()->create();
        $this->artisan('amigo-secreto:super-admin', ['email' => $disabled->email])->assertFailed();
        $this->artisan('amigo-secreto:super-admin', ['email' => $account->email])->assertSuccessful();

        $this->post('/login', ['email' => $account->email, 'password' => 'password'])
            ->assertRedirect(route('super-admin.groups', absolute: false));
        $this->get('/')->assertRedirect(route('super-admin.groups'));
        $this->artisan('amigo-secreto:super-admin', ['email' => $account->email, '--revoke' => true])->assertSuccessful();
        $this->actingAs($account->fresh())->get(route('super-admin.groups'))->assertForbidden();
        $this->get(route('groups.index'))->assertOk();
    }

    public function test_creator_confirmation_history_is_recorded_once_and_is_visible_to_super_admin(): void
    {
        $organizer = User::factory()->organizer()->create(['name' => 'Criador confirmado']);
        $group = Group::create(['name' => 'Grupo do histórico']);
        $arguments = ['group' => $group->id, 'email' => $organizer->email, '--confirm-creator' => true];
        $this->artisan('amigo-secreto:vincular-grupo', $arguments)->assertSuccessful();
        $this->artisan('amigo-secreto:vincular-grupo', $arguments)->assertFailed();
        $this->assertDatabaseHas('group_creator_confirmations', ['group_id' => $group->id, 'creator_id' => $organizer->id]);
        $this->assertDatabaseCount('group_creator_confirmations', 1);

        $admin = User::factory()->organizer()->create(['is_super_admin' => true]);
        $this->actingAs($admin)->get(route('super-admin.groups'))
            ->assertOk()->assertSeeInOrder(['Histórico de confirmação de criadores', $group->name, $organizer->name]);
    }
}
