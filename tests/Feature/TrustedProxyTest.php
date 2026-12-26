<?php

namespace Tests\Feature;

use App\Models\Activity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    use RefreshDatabase;

    private const FORWARDED = ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.7'];

    public function test_trusted_proxy_gives_the_https_and_the_ip_of_the_visitor(): void
    {
        config(['trustedproxy.proxies' => '*']);

        $this->get('/', self::FORWARDED)->assertRedirect(str_replace('http://', 'https://', url('/login')));

        $this->assertSame('203.0.113.7', $this->ipOfARefusedLogin());
    }

    public function test_without_a_trusted_proxy_nobody_chooses_the_own_ip(): void
    {
        $this->assertSame('127.0.0.1', $this->ipOfARefusedLogin());
    }

    private function ipOfARefusedLogin(): string
    {
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'errada123'], self::FORWARDED);

        return Activity::sole()->ip_address;
    }
}
