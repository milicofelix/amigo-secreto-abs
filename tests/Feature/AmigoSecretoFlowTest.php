<?php

namespace Tests\Feature;

use App\Models\AmigoSecreto\Group;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\HasOrganizerGroups;
use Tests\TestCase;

class AmigoSecretoFlowTest extends TestCase
{
    use HasOrganizerGroups, RefreshDatabase;

    public function test_group_lists_default_to_current_year_and_allow_viewing_past_years(): void
    {
        $this->signInOrganizer();
        $this->travelTo(now()->setDate(2026, 11, 26));
        $this->ownedGroup(['name' => 'Grupo de 2025', 'event_date' => '2025-12-24']);
        $this->ownedGroup(['name' => 'Grupo de 2026', 'event_date' => '2026-12-24']);
        $this->ownedGroup(['name' => 'Grupo sem data']);

        $this->withSession(['last_group_dashboard' => 1])->get('/')
            ->assertRedirect(route('dashboard.select', ['year' => 2026]));

        foreach (['/dashboard/select-group', '/groups'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('Grupo de 2026')
                ->assertSee('Grupo sem data')
                ->assertDontSee('Grupo de 2025')
                ->assertDontSee('Sorteio realizado!');

            $this->get($path.'?year=2025')
                ->assertOk()
                ->assertSee('Grupo de 2025')
                ->assertDontSee('Grupo de 2026')
                ->assertDontSee('Grupo sem data');
        }
    }

    public function test_result_shows_an_empty_state_for_an_existing_group_without_a_completed_draw(): void
    {
        $this->signInOrganizer();
        foreach ([now()->subDay(), now()->addDay()] as $date) {
            $group = $this->ownedGroup(['name' => 'Grupo sem sorteio', 'event_date' => $date->toDateString()]);

            $this->get(route('draw.show', $group))
                ->assertOk()
                ->assertSee('Nenhum sorteio foi realizado neste grupo.')
                ->assertSee(route('groups.edit', $group))
                ->assertDontSee('Sorteio realizado!');
        }

        $this->get(route('draw.show', 999999))->assertNotFound();
    }

    public function test_group_forms_save_brl_and_decimal_budget_values(): void
    {
        $this->signInOrganizer();
        $this->get(route('groups.create'))->assertOk()->assertSee('Orçamento do presente');

        $this->post(route('groups.store'), [
            'name' => 'Grupo com orçamento',
            'budget_min' => 'R$ 1.234,56',
            'budget_max' => '2000.10',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $group = Group::sole();
        $this->assertEquals(1234.56, $group->budget_min);
        $this->assertEquals(2000.10, $group->budget_max);

        $edit = route('groups.edit', $group);
        $this->from($edit)->put(route('groups.update', $group), [
            'name' => $group->name, 'budget_min' => 'R$ 300,00', 'budget_max' => 'R$ 100,00',
        ])->assertRedirect($edit)->assertSessionHasErrorsIn('groupDetails', 'budget_max');
        $this->get($edit)->assertSee('O valor máximo deve ser igual ou maior que o mínimo.');
        $this->assertEquals(2000.10, $group->fresh()->budget_max);

        $this->put(route('groups.update', $group), [
            'name' => $group->name, 'budget_min' => '150,50', 'budget_max' => '300',
        ])->assertRedirect($edit)->assertSessionHasNoErrors();
        $this->assertEquals(150.50, $group->fresh()->budget_min);
        $this->assertEquals(300, $group->fresh()->budget_max);
    }

    public function test_confirmation_appears_once_after_a_successful_draw(): void
    {
        $this->signInOrganizer();
        $group = $this->ownedGroup(['name' => 'Presente', 'event_date' => now()->addDays(2)->toDateString(), 'collective_reveal_at' => now()->addDays(2), 'collective_reveal_timezone' => config('app.timezone')]);
        $group->participants()->forceCreate(['name' => 'Ana', 'participation_status' => 'confirmed']);

        $this->post(route('draw.store', $group))
            ->assertSessionHas('error')
            ->assertSessionMissing('completed_draw_group_id');
        $this->postJson(route('draw.store', $group))->assertUnprocessable()->assertJsonValidationErrors('draw');

        $group->participants()->forceCreate(['name' => 'João', 'participation_status' => 'confirmed']);
        $resultUrl = route('draw.show', $group);
        $editUrl = route('groups.edit', $group);

        $this->get($editUrl)->assertOk()->assertSee('Sortear Amigo Secreto')->assertSee('Confirmar e sortear');

        $this->postJson(route('draw.store', $group))->assertOk()
            ->assertJsonPath('result_url', route('draw.show', $group, absolute: false));
        $this->assertDatabaseCount('assignments', 2);

        $this->get($resultUrl)->assertOk()->assertSee('Sorteio realizado!');
        $this->get($resultUrl)->assertOk()->assertDontSee('Sorteio realizado!');
        $this->get($editUrl)->assertOk()
            ->assertDontSee('Sortear Amigo Secreto')
            ->assertSee('Ver Resultado do Sorteio');
    }
}
