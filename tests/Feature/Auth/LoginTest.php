<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['/'])]
    #[TestWith(['/trips'])]
    #[TestWith(['/vehicles'])]
    #[TestWith(['/drivers'])]
    #[TestWith(['/statistics'])]
    #[TestWith(['/users'])]
    #[TestWith(['/activities'])]
    #[TestWith(['/first-access'])]
    public function test_visitors_are_sent_to_the_login_page(string $path): void
    {
        $this->get($path)->assertRedirect('/login');
    }

    public function test_login_page_is_displayed(): void
    {
        $this->get('/login')->assertOk()->assertSeeInOrder(['Faça login:', 'E-mail', 'Senha', 'Entrar']);
    }

    public function test_user_can_log_in(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/trips');

        $this->assertAuthenticatedAs($user);
    }

    public function test_logging_in_starts_a_new_session(): void
    {
        $user = User::factory()->create();

        $this->get('/login');
        $visitorSession = session()->getId();
        $this->withCookie(config('session.cookie'), $visitorSession);

        $this->post('/login', ['email' => $user->email, 'password' => 'errada']);
        $this->assertSame($visitorSession, session()->getId());

        // Quem conhecia a sessão de antes não pode entrar junto com a pessoa.
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($visitorSession, session()->getId());
    }

    public function test_user_returns_to_the_requested_page_after_logging_in(): void
    {
        $user = User::factory()->create();

        $this->get('/vehicles');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/vehicles');
    }

    public function test_email_is_not_case_sensitive(): void
    {
        $user = User::factory()->create(['email' => 'Maria@Example.com']);

        $this->assertSame('maria@example.com', $user->email);

        $this->post('/login', ['email' => 'MARIA@example.com', 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'errada'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        $this->assertGuest();
    }

    public function test_unknown_email_gets_the_same_message_as_a_wrong_password(): void
    {
        $this->post('/login', ['email' => 'ninguem@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
    }

    public function test_email_and_password_are_required(): void
    {
        $this->post('/login')->assertSessionHasErrors([
            'email' => 'O campo e-mail é obrigatório.',
            'password' => 'O campo senha é obrigatório.',
        ]);
    }

    public function test_access_is_blocked_for_a_minute_after_five_wrong_attempts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'errada']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Muitas tentativas de acesso.', session('errors')->first('email'));
        $this->assertGuest();

        $this->travel(61)->seconds();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_mistakes_from_another_ip_address_do_not_block_the_email(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->post('/login', ['email' => $user->email, 'password' => 'errada']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_many_wrong_attempts_block_the_ip_address_even_with_different_emails(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 20) as $attempt) {
            $this->post('/login', ['email' => "pessoa{$attempt}@example.com", 'password' => 'errada'])
                ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Muitas tentativas de acesso.', session('errors')->first('email'));
        $this->assertGuest();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        $this->travel(61)->seconds();

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_logging_in_forgets_the_mistakes_of_the_email_but_not_of_the_ip_address(): void
    {
        $user = User::factory()->create();

        // Quatro erros e um acerto, cinco vezes: o e-mail nunca chega a cinco seguidos, mas o endereço chega a vinte.
        foreach (range(1, 5) as $round) {
            foreach (range(1, 4) as $attempt) {
                $this->post('/login', ['email' => $user->email, 'password' => 'errada'])
                    ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
            }

            $this->post('/login', ['email' => $user->email, 'password' => 'password']);
            $this->assertSame($round < 5, auth()->check());

            $this->post('/logout');
        }
    }

    public function test_very_long_email_gets_a_normal_message(): void
    {
        // Fora dos testes, as tentativas ficam no banco, e a chave precisa caber na coluna.
        config(['cache.default' => 'database']);

        $this->post('/login', ['email' => $this->emailWithLength(240), 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        $this->post('/login', ['email' => $this->emailWithLength(256), 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'O campo e-mail não deve ser maior que 255 caracteres.']);
    }

    #[TestWith(['/trips'])]
    #[TestWith(['/clients'])]
    #[TestWith(['/users'])]
    public function test_browser_does_not_keep_the_pages_after_logging_out(string $path): void
    {
        $this->actingAs(User::factory()->create())->get($path)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_logged_in_user_does_not_see_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/');
    }

    public function test_header_shows_the_name_of_the_logged_in_user(): void
    {
        $user = User::factory()->create(['name' => 'Maria Antônia']);

        $this->actingAs($user)->get('/trips')->assertSee('Maria Antônia')->assertSee('Sair');
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())->withSession(['visto' => 'por quem saiu'])->get('/trips');
        $token = session()->token();

        $this->post('/logout')->assertRedirect('/login')->assertSessionMissing('visto');

        $this->assertGuest();
        $this->assertNotSame($token, session()->token());
        $this->get('/trips')->assertRedirect('/login');
    }

    private function emailWithLength(int $length): string
    {
        $domain = implode('.', [str_repeat('b', 60), str_repeat('c', 60), str_repeat('d', 60), 'com']);

        return str_pad('', $length - strlen("@{$domain}"), 'a')."@{$domain}";
    }
}
