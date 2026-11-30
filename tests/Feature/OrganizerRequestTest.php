<?php

namespace Tests\Feature;

use App\Models\OrganizerRequest;
use App\Models\User;
use App\Services\OrganizerEnrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrganizerRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_requires_confirmation_and_super_admin_approval_before_activation(): void
    {
        $email = 'novo@example.test';
        $this->get(route('login'))->assertOk()
            ->assertSee('Cadastre-se')
            ->assertSee('href="'.route('organizer-request.create', absolute: false).'"', false);
        $this->get(route('organizer-request.create'))->assertOk();
        $this->post(route('organizer-request.store'), ['name' => 'Novo Organizador', 'email' => strtoupper($email)])->assertRedirect();
        $this->post(route('organizer-request.store'), ['name' => 'Outro nome', 'email' => $email])->assertRedirect();
        $application = OrganizerRequest::sole();
        $this->assertSame($email, $application->email);
        $this->assertDatabaseMissing('users', ['email' => $email]);
        $this->get(route('groups.index'))->assertRedirect(route('login'));

        $admin = User::factory()->organizer()->create(['is_super_admin' => true]);
        $decision = route('super-admin.organizer-requests.decide', $application);
        $this->actingAs($admin)->postJson($decision, ['decision' => 'approve'])->assertUnprocessable();
        $this->actingAs(User::factory()->organizer()->create())->postJson($decision, ['decision' => 'approve'])->assertForbidden();
        $this->get(route('super-admin.organizer-requests.index'))->assertForbidden();
        Auth::logout();

        $confirmation = $this->emailToken('Confirme seu e-mail de organizador');
        $confirm = $this->link($application, 'confirm');
        $this->get($confirm)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->post($confirm, ['token' => $confirmation])->assertRedirect(route('organizer-request.create'));
        $this->postJson($confirm, ['token' => $confirmation])->assertUnprocessable();
        $this->actingAs($admin)->get(route('super-admin.organizer-requests.index'))->assertOk()->assertSee($email);
        $this->post($decision, ['decision' => 'approve'])->assertSessionHas('status');
        $this->postJson($decision, ['decision' => 'reject'])->assertUnprocessable();
        $this->assertEquals($admin->id, $application->fresh()->decided_by);
        $this->assertDatabaseMissing('users', ['email' => $email]);
        Auth::logout();

        $activation = $this->emailToken('Ative sua conta de organizador');
        $activate = $this->link($application, 'activate');
        $this->post($activate, ['token' => $activation])->assertUnprocessable()->assertSee('Defina uma senha');
        $password = 'long-test-password';
        $this->post($activate, ['token' => $activation, 'password' => $password, 'password_confirmation' => $password])
            ->assertRedirect(route('login'));
        $this->postJson($activate, ['token' => $activation])->assertUnprocessable();
        $user = User::whereEmail($email)->sole();
        $this->assertTrue($user->is_organizer);
        $this->assertFalse($user->is_super_admin);
        $this->post(route('login'), ['email' => $email, 'password' => $password])->assertRedirect();
        $this->post(route('groups.store'), ['name' => 'Primeiro grupo'])->assertRedirect();
        $this->assertDatabaseHas('groups', ['name' => 'Primeiro grupo', 'user_id' => $user->id]);
    }

    public function test_resend_replaces_expired_activation_and_preserves_an_existing_password(): void
    {
        $account = User::factory()->create();
        $password = $account->password;
        $application = OrganizerRequest::create(['name' => 'Conta existente', 'email' => $account->email, 'status' => OrganizerRequest::REVIEW]);
        $application->forceFill(['verified_at' => now()])->save();
        $admin = User::factory()->organizer()->create(['is_super_admin' => true]);
        $this->actingAs($admin)->post(route('super-admin.organizer-requests.decide', $application), ['decision' => 'approve']);
        $previous = $this->emailToken('Ative sua conta de organizador');
        $this->travel(49)->hours();
        $this->postJson($this->link($application, 'activate'), ['token' => $previous])->assertUnprocessable();
        $this->post(route('super-admin.organizer-requests.resend', $application))->assertSessionHas('status');
        $replacement = $this->emailToken('Ative sua conta de organizador');
        $this->assertNotSame($previous, $replacement);
        $this->post($this->link($application, 'activate'), ['token' => $replacement, 'password' => 'ignored'])
            ->assertRedirect(route('login'));
        $this->assertTrue($account->fresh()->is_organizer);
        $this->assertSame($password, $account->fresh()->password);
    }

    public function test_failed_mail_is_rescheduled_and_refusal_never_enables_an_account(): void
    {
        $admin = User::factory()->organizer()->create(['is_super_admin' => true]);
        $application = OrganizerRequest::create(['name' => 'Solicitante', 'email' => 'recusa@example.test', 'status' => OrganizerRequest::REVIEW]);
        $application->forceFill(['verified_at' => now()])->save();
        $mailer = Mail::getFacadeRoot();
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Falha simulada'));
        app(OrganizerEnrollment::class)->decide($application->id, $admin, false);
        $application->refresh();
        $this->assertSame('reject', $application->pending_notice);
        $this->assertSame(1, $application->notice_attempts);
        $this->assertNotNull($application->notice_due_at);
        Mail::swap($mailer);
        $this->travel(2)->minutes();
        $this->artisan('amigo-secreto:solicitacoes-organizador', ['action' => 'avisos'])->assertSuccessful();
        $this->assertNull($application->fresh()->pending_notice);
        $this->assertSame(OrganizerRequest::REJECTED, $application->fresh()->status);
        $this->assertDatabaseMissing('users', ['email' => $application->email]);
    }

    public function test_database_email_worker_processes_confirmation_and_expired_link_can_be_reissued(): void
    {
        config(['queue.default' => 'database']);
        $request = ['name' => 'Solicitante', 'email' => 'fila@example.test'];
        $this->post(route('organizer-request.store'), $request)->assertRedirect();
        $this->assertDatabaseHas('jobs', ['queue' => 'emails']);
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'emails', '--once' => true])->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        $initial = $this->emailToken('Confirme seu e-mail de organizador');
        $application = OrganizerRequest::sole();
        $this->travel(25)->hours();
        $this->postJson($this->link($application, 'confirm'), ['token' => $initial])->assertUnprocessable();

        $this->post(route('organizer-request.store'), $request)->assertRedirect();
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'emails', '--once' => true])->assertSuccessful();
        $replacement = $this->emailToken('Confirme seu e-mail de organizador');
        $this->assertNotSame($initial, $replacement);
        $this->post($this->link($application, 'confirm'), ['token' => $replacement])->assertRedirect();
        $this->assertSame(OrganizerRequest::REVIEW, $application->fresh()->status);

        $this->travel(181)->days();
        $this->artisan('amigo-secreto:solicitacoes-organizador', ['action' => 'limpar'])->assertSuccessful();
        $this->assertModelMissing($application);
    }

    private function link(OrganizerRequest $application, string $stage): string
    {
        return route('organizer-request.link', ['stage' => $stage, 'id' => $application->id]);
    }

    private function emailToken(string $subject): string
    {
        $message = Mail::mailer()->getSymfonyTransport()->messages()->map(fn ($message) => $message->getOriginalMessage())
            ->last(fn ($message) => $message->getSubject() === $subject);
        $this->assertNotNull($message);
        $this->assertSame(1, preg_match('/#token=([a-f0-9]{64})/', $message->getTextBody(), $matches));

        return $matches[1];
    }
}
