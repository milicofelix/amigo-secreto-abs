<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->organizer()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard.home', absolute: false))
            ->assertCookie(Auth::guard('web')->getRecallerName());
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->organizer()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_a_new_organizer_can_open_the_dashboard_and_group_list_after_login(): void
    {
        $user = User::factory()->organizer()->create();

        $this->followingRedirects()->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->assertSee('Nenhum grupo em '.now()->year.'.');

        $this->get(route('groups.index', ['year' => now()->year - 1]))
            ->assertOk()->assertSee('Nenhum grupo criado por esta conta em '.(now()->year - 1).'.');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->organizer()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
