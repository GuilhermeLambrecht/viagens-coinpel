<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_a_token_that_opens_the_trips(): void
    {
        $user = User::factory()->create();

        $token = $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'expires_at'])
            ->json('token');

        $this->withToken($token)->get('/api/trips')->assertOk();
    }

    public function test_token_lasts_24_hours(): void
    {
        $this->travelTo('2026-12-23 09:00');

        $user = User::factory()->create();

        $token = $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertJsonPath('expires_at', '2026-12-24T09:00:00-03:00')
            ->json('token');

        $this->travelTo('2026-12-24 09:01');

        $this->withToken($token)->get('/api/trips')->assertUnauthorized();
    }

    public function test_login_deletes_only_the_expired_tokens_of_the_same_user(): void
    {
        [$user, $other] = User::factory()->count(2)->create();

        foreach ([[$user, now()->subMinute()], [$user, now()->addHour()], [$other, now()->subMinute()]] as [$owner, $expiresAt]) {
            $owner->createToken('api', expiresAt: $expiresAt);
        }

        $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk();

        $this->assertSame(2, $user->tokens()->count());
        $this->assertSame(0, $user->tokens()->where('expires_at', '<=', now())->count());
        $this->assertSame(1, $other->tokens()->count());
    }

    public function test_login_does_not_open_a_session_on_the_site(): void
    {
        $user = User::factory()->create();

        $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk();

        $this->assertGuest('web');
    }

    public function test_only_the_hash_of_the_token_is_saved(): void
    {
        $user = User::factory()->create();

        $token = $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])->json('token');

        $this->assertDatabaseHas('personal_access_tokens', ['token' => hash('sha256', explode('|', $token)[1])]);
    }

    #[TestWith(['maria@example.com', 'errada'])]
    #[TestWith(['ninguem@example.com', 'password'])]
    public function test_wrong_email_or_password_gets_the_same_message(string $email, string $password): void
    {
        User::factory()->create(['email' => 'maria@example.com']);

        $this->post('/api/login', ['email' => $email, 'password' => $password])
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'E-mail ou senha incorretos.',
                'errors' => ['email' => ['E-mail ou senha incorretos.']],
            ]);
    }

    public function test_email_and_password_are_required(): void
    {
        $this->post('/api/login')
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'O campo e-mail é obrigatório. (e mais 1 erro)',
                'errors' => [
                    'email' => ['O campo e-mail é obrigatório.'],
                    'password' => ['O campo senha é obrigatório.'],
                ],
            ]);
    }

    public function test_wrong_attempts_on_the_site_and_on_the_api_count_together(): void
    {
        $user = User::factory()->create();

        foreach (['/login', '/login', '/login', '/api/login', '/api/login'] as $path) {
            $this->post($path, ['email' => $user->email, 'password' => 'errada']);
        }

        $response = $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();

        $this->assertStringContainsString('Muitas tentativas de acesso.', $response->json('message'));
    }

    public function test_the_limit_of_the_ip_address_also_applies_to_the_api(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 20) as $attempt) {
            $this->post($attempt % 2 ? '/login' : '/api/login', ['email' => "pessoa{$attempt}@example.com", 'password' => 'errada']);
        }

        $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
    }

    public function test_blocked_user_does_not_get_a_token(): void
    {
        $user = User::factory()->blocked()->create();

        $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Este usuário está bloqueado. Fale com um administrador.');

        $this->post('/api/login', ['email' => $user->email, 'password' => 'errada'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'E-mail ou senha incorretos.');

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_provisional_password_does_not_get_a_token(): void
    {
        $user = User::factory()->withProvisionalPassword()->create();

        $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Entre no site e troque a senha provisória antes de usar a API.');

        $this->assertDatabaseEmpty('personal_access_tokens');
    }
}
