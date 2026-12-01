<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AmigoSecretoVisitorCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_counts_distinct_ips_in_the_last_24_hours(): void
    {
        $this->freezeSecond();
        DB::table('visitors')->insert([
            ['ip' => '192.0.2.1', 'visited_at' => now()->subHours(25)],
            ['ip' => '192.0.2.2', 'visited_at' => now()->subHours(2)],
            ['ip' => '192.0.2.2', 'visited_at' => now()->subHour()],
            ['ip' => '192.0.2.3', 'visited_at' => now()->addHour()],
        ]);

        $browser = ['REMOTE_ADDR' => '192.0.2.4', 'HTTP_USER_AGENT' => 'Mozilla/5.0'];
        $this->call('GET', '/', server: $browser)->assertOk()
            ->assertSee('Acessos únicos por IP nas últimas 24h: <strong>2</strong>', false);

        $this->travel(24)->hours();
        $this->call('GET', '/login', server: $browser)->assertOk()
            ->assertSee('Acessos únicos por IP nas últimas 24h: <strong>2</strong>', false);
        $this->assertDatabaseCount('visitors', 5);
        $this->assertDatabaseHas('visitors', ['ip' => '192.0.2.4', 'visited_at' => now()->toDateTimeString()]);

        $this->travel(5)->hours();
        $this->call('GET', '/', server: ['HTTP_USER_AGENT' => 'ExampleBot'])->assertOk()
            ->assertSee('Acessos únicos por IP nas últimas 24h: <strong>1</strong>', false);
    }

    public function test_technical_requests_and_private_routes_are_not_counted(): void
    {
        $browser = ['HTTP_USER_AGENT' => 'Mozilla/5.0'];
        $this->call('GET', '/', server: ['HTTP_USER_AGENT' => 'ExampleCrawler'])->assertOk();
        $this->call('GET', '/login', server: $browser + ['HTTP_SEC_PURPOSE' => 'prefetch;prerender'])->assertOk();
        $this->call('HEAD', '/', server: $browser)->assertOk();
        $this->call('GET', '/groups', server: $browser)->assertRedirect(route('login'));
        $this->call('GET', '/nao-existe', server: $browser)->assertNotFound();

        $this->assertDatabaseCount('visitors', 0);
    }
}
