<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EditUserTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->user = User::factory()->create(['name' => 'Maria Antônia', 'email' => 'maria@example.com']);

        $this->actingAs($this->admin);
    }

    public function test_drawer_opens_with_the_user_data_and_without_the_password(): void
    {
        $this->get("/users/{$this->user->id}/edit")
            ->assertOk()
            ->assertSee('value="Maria Antônia"', false)
            ->assertSee('value="maria@example.com"', false)
            ->assertSee('Salvar alterações')
            ->assertDontSee($this->user->password);
    }

    public function test_blank_password_keeps_the_current_one(): void
    {
        $this->put("/users/{$this->user->id}", ['name' => 'Maria da Silva', 'email' => 'silva@example.com', 'password' => ''])
            ->assertRedirect('/users')
            ->assertSessionHas('success', 'Usuário atualizado.');

        $this->user->refresh();

        $this->assertSame('Maria da Silva', $this->user->name);
        $this->assertSame('silva@example.com', $this->user->email);
        $this->assertTrue(Hash::check('password', $this->user->password));
        $this->assertFalse($this->user->must_change_password);
    }

    public function test_new_password_set_by_someone_else_is_provisional(): void
    {
        $this->put("/users/{$this->user->id}", $this->dataOf($this->user, 'provisoria1'));

        $this->user->refresh();

        $this->assertTrue(Hash::check('provisoria1', $this->user->password));
        $this->assertTrue($this->user->must_change_password);
    }

    public function test_new_password_ends_the_open_sessions_of_that_user(): void
    {
        $this->logInThroughTheForm($this->user);
        $this->get('/trips')->assertOk();

        // Outra pessoa troca a senha enquanto a sessão continua aberta.
        User::find($this->user->id)->update(['password' => 'provisoria1', 'must_change_password' => true]);
        $this->forgetLoadedUser();

        $this->get('/first-access')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_own_password_is_changed_without_leaving_the_system(): void
    {
        $this->logInThroughTheForm($this->admin);
        $this->get('/users')->assertOk();

        $this->put("/users/{$this->admin->id}", [...$this->dataOf($this->admin, 'minha-senha-2'), 'current_password' => 'password'])->assertRedirect('/users');
        $this->forgetLoadedUser();

        $this->get('/users')->assertOk();
        $this->assertFalse($this->admin->fresh()->must_change_password);
        $this->assertTrue(Hash::check('minha-senha-2', $this->admin->fresh()->password));
    }

    #[TestWith(['email', 'novo@example.com'])]
    #[TestWith(['password', 'minha-senha-2'])]
    public function test_changing_the_own_email_or_password_needs_the_current_password(string $field, string $value): void
    {
        $data = [...$this->dataOf($this->admin), $field => $value];
        $before = $this->admin->fresh()->only('email', 'password');

        $this->put("/users/{$this->admin->id}", $data)
            ->assertSessionHasErrors(['current_password' => 'Para mudar o e-mail ou a senha, informe a senha atual.']);
        $this->put("/users/{$this->admin->id}", [...$data, 'current_password' => 'errada'])
            ->assertSessionHasErrors(['current_password' => 'A senha atual está incorreta.']);

        $this->assertSame($before, $this->admin->fresh()->only('email', 'password'));

        $this->put("/users/{$this->admin->id}", [...$data, 'current_password' => 'password'])->assertSessionHasNoErrors();

        $this->assertNotSame($before, $this->admin->fresh()->only('email', 'password'));
    }

    public function test_changing_only_the_own_name_does_not_need_the_password(): void
    {
        $this->put("/users/{$this->admin->id}", [...$this->dataOf($this->admin), 'name' => 'Rita Souza', 'email' => strtoupper($this->admin->email)])
            ->assertSessionHasNoErrors();

        $this->assertSame('Rita Souza', $this->admin->fresh()->name);
    }

    public function test_drawer_asks_for_the_current_password_only_on_the_own_account(): void
    {
        $this->get("/users/{$this->admin->id}/edit")->assertSeeInOrder(['Nova senha:', 'Senha atual:']);
        $this->get("/users/{$this->user->id}/edit")->assertSee('Senha provisória:')->assertDontSee('Senha atual:');
        $this->get('/users/create')->assertDontSee('Senha atual:');
    }

    public function test_wrong_current_passwords_count_together_with_the_login(): void
    {
        $data = [...$this->dataOf($this->admin, 'minha-senha-2'), 'current_password' => 'errada'];

        foreach (range(1, 5) as $attempt) {
            $this->put("/users/{$this->admin->id}", $data)->assertSessionHasErrors(['current_password' => 'A senha atual está incorreta.']);
        }

        $this->put("/users/{$this->admin->id}", [...$data, 'current_password' => 'password'])->assertSessionHasErrors('current_password');
        $this->assertStringContainsString('Muitas tentativas de acesso.', session('errors')->first('current_password'));
        $this->post('/api/login', ['email' => $this->admin->email, 'password' => 'password'])->assertTooManyRequests();

        $this->travel(61)->seconds();

        $this->put("/users/{$this->admin->id}", [...$data, 'current_password' => 'password'])->assertSessionHasNoErrors();
    }

    public function test_right_current_password_forgets_the_mistakes(): void
    {
        foreach (['password' => 'minha-senha-2', 'minha-senha-2' => 'minha-senha-3'] as $current => $new) {
            $data = $this->dataOf($this->admin, $new);

            foreach (range(1, 4) as $attempt) {
                $this->put("/users/{$this->admin->id}", [...$data, 'current_password' => 'errada'])
                    ->assertSessionHasErrors(['current_password' => 'A senha atual está incorreta.']);
            }

            $this->put("/users/{$this->admin->id}", [...$data, 'current_password' => $current])->assertSessionHasNoErrors();
        }
    }

    public function test_user_can_keep_the_same_email_but_not_take_another_one(): void
    {
        $this->put("/users/{$this->user->id}", $this->dataOf($this->user))->assertSessionHasNoErrors();

        $this->put("/users/{$this->user->id}", ['name' => 'Maria', 'email' => $this->admin->email])
            ->assertSessionHasErrors('email');
    }

    public function test_saving_returns_to_the_same_search_and_page(): void
    {
        $this->put("/users/{$this->user->id}?search=maria&page=2", $this->dataOf($this->user))
            ->assertRedirect('/users?search=maria&page=2');
    }

    public function test_unknown_user_is_not_found(): void
    {
        $this->get('/users/999999/edit')->assertNotFound();
    }

    /**
     * O actingAs não grava o login na sessão, e estes testes dependem dela.
     */
    private function logInThroughTheForm(User $user): void
    {
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->forgetLoadedUser();
    }

    /**
     * Faz a próxima requisição carregar o usuário de novo a partir da sessão, como no navegador.
     */
    private function forgetLoadedUser(): void
    {
        $this->app['auth']->forgetGuards();
    }

    /**
     * @return array<string, string>
     */
    private function dataOf(User $user, string $password = ''): array
    {
        return ['name' => $user->name, 'email' => $user->email, 'password' => $password];
    }
}
