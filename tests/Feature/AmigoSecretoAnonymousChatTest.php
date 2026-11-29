<?php

namespace Tests\Feature;

use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Models\AmigoSecreto\ParticipantIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AmigoSecretoAnonymousChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_reciprocal_pairs_have_distinct_private_conversations_and_retries_keep_one_message(): void
    {
        config(['features.chat_enabled' => true, 'features.chat_group_id' => null, 'features.chat_push' => false]);
        $group = Group::create(['name' => 'Grupo fictício', 'event_date' => now()->addMonth()->toDateString()]);
        $draw = $group->draws()->create([
            'drawn_at' => now(), 'status' => 'completed', 'collective_reveal_at' => now()->addDay(),
            'collective_reveal_timezone' => config('app.timezone'),
        ]);
        $giver = $this->participant($group, 'Pessoa que presenteia', 'giver@example.test');
        $receiver = $this->participant($group, 'Pessoa presenteada', 'receiver@example.test');
        $outsider = $this->participant($group, 'Pessoa fora do par', 'other@example.test');
        $pair = $draw->assignments()->create(['giver_id' => $giver->id, 'receiver_id' => $receiver->id]);
        $inverse = $draw->assignments()->create(['giver_id' => $receiver->id, 'receiver_id' => $giver->id]);

        $this->enterAs($giver)->get(route('pwa.participant'))->assertOk()->assertSee('Chat anônimo');
        $chat = $pair->conversation()->firstOrFail();
        $this->assertNotSame($chat->public_id, $inverse->conversation()->firstOrFail()->public_id);
        $url = route('pwa.chat.messages', $chat->public_id);
        $payload = ['body' => '<strong>Presente fictício</strong>', 'request_id' => (string) Str::uuid()];
        $this->postJson($url, $payload)->assertNoContent();
        $this->postJson($url, $payload)->assertNoContent();
        $this->assertSame(1, $chat->messages()->count());
        $this->assertStringNotContainsString($payload['body'], DB::table('draw_messages')->value('body'));

        $this->enterAs($outsider)->getJson($url)->assertNotFound();
        $this->enterAs($receiver)->get(route('pwa.chat.show', $chat->public_id))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Quem me tirou')->assertDontSee($giver->name)->assertDontSee($payload['body'], false);
        $this->getJson($url)->assertOk()->assertJsonPath('messages.0.body', $payload['body'])->assertJsonPath('messages.0.mine', false);
        $this->assertSame(1, $chat->fresh()->unread('receiver')->count());
        $this->postJson(route('pwa.chat.read', $chat->public_id), ['through' => 1])->assertNoContent();
        $this->assertSame(0, $chat->fresh()->unread('receiver')->count());

        $draw->update(['cancelled_at' => now()]);
        $this->getJson($url)->assertStatus(410)->assertHeader('Cache-Control', 'no-store, private');
    }

    private function participant(Group $group, string $name, string $email): Participant
    {
        $identity = ParticipantIdentity::create([
            'email' => $email, 'email_hash' => Participant::emailLookupHash($email), 'verified_at' => now(),
        ]);

        return $group->participants()->forceCreate(['name' => $name, 'identity_id' => $identity->id, 'participation_status' => 'confirmed']);
    }

    private function enterAs(Participant $participant): self
    {
        return $this->withSession(['participant_identity' => [
            'id' => $participant->identity_id,
            'version' => $participant->identity()->firstOrFail()->session_version,
            'expires' => now()->addHour()->timestamp,
            'member' => $participant->id,
        ]]);
    }
}
